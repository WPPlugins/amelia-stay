<?php

/**
 * Finance → Transactions REST endpoints.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Rest\Finance;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Payment\DTO\AdjustBalanceRequest;
use AmeliaStay\Application\Payment\DTO\MarkReceivedRequest;
use AmeliaStay\Application\Payment\DTO\RecordRefundRequest;
use AmeliaStay\Application\Payment\DTO\VoidPaymentRequest;
use AmeliaStay\Application\Payment\Service\AdjustBalanceService;
use AmeliaStay\Application\Payment\Service\BankTransferService;
use AmeliaStay\Application\Payment\Service\RecordRefundService;
use AmeliaStay\Application\Payment\Service\VoidPaymentService;
use AmeliaStay\Domain\Payment\ReadModel\TransactionCriteria;
use AmeliaStay\Domain\Payment\ValueObject\ManualEntry;
use AmeliaStay\Infrastructure\Persistence\Payment\TransactionActionLock;
use AmeliaStay\Infrastructure\Persistence\Payment\TransactionDetailReader;
use AmeliaStay\Infrastructure\Persistence\Payment\TransactionReader;
use AmeliaStay\Infrastructure\WP\Access\Capabilities;
use AmeliaStay\Infrastructure\WP\Rest\Payment\PaymentRefundAdminHandler;
use AmeliaStay\Infrastructure\WP\Rest\AbstractController;
use AmeliaStay\Infrastructure\WP\Rest\RouteDefinition;
use DateTimeImmutable;
use DateTimeZone;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;
/**
 * Handles:
 *  GET  /admin/transactions                       — paged list.
 *  GET  /admin/transactions/summary               — collected, refunded, pending.
 *  GET  /admin/transactions/{id}                  — detail with allowed actions.
 *  POST /admin/transactions/{id}/mark-received    — pending bank transfer → completed.
 *  POST /admin/transactions/{id}/refund           — full refund of a gateway payment.
 *  POST /admin/transactions/{id}/record-refund    — refund of a manual payment paid out by staff.
 *  POST /admin/transactions/{id}/adjust-balance   — write off part of what the booking owes (AMST-159).
 *  POST /admin/transactions/{id}/void             — void a manual entry with a reason.
 *
 * Both refund routes accept adjust_balance + adjustment_reason to settle the
 * balance a refund on a finished stay reopens, in the same request; a gateway
 * refund left pending parks the adjustment until reconciliation confirms it.
 *
 * Every route is property-scoped and requires the finance capability. Actions
 * check the record's allowed actions first and replay a repeated request_id.
 */
final class TransactionController extends AbstractController
{
    /**
     * @var TransactionReader
     */
    private TransactionReader $reader;
    /**
     * @var TransactionDetailReader
     */
    private TransactionDetailReader $details;
    /**
     * @var TransactionScope
     */
    private \AmeliaStay\Infrastructure\WP\Rest\Finance\TransactionScope $scope;
    /**
     * @var BankTransferService
     */
    private BankTransferService $bank_transfers;
    /**
     * @var VoidPaymentService
     */
    private VoidPaymentService $voids;
    /**
     * @var PaymentRefundAdminHandler
     */
    private PaymentRefundAdminHandler $refunds;
    /**
     * @var TransactionActionLock
     */
    private TransactionActionLock $lock;
    /**
     * @var RecordRefundService
     */
    private RecordRefundService $manual_refunds;
    /**
     * @var AdjustBalanceService
     */
    private AdjustBalanceService $adjustments;
    /**
     * REST base.
     *
     * @var string
     */
    protected const REST_BASE = 'transactions';
    /**
     * How long a request id is remembered for replay (one day).
     */
    private const REPLAY_SECONDS = 86400;
    /**
     * Constructor.
     *
     * @param TransactionReader         $reader         List, summary.
     * @param TransactionDetailReader   $details        Detail.
     * @param TransactionScope          $scope          Property scope from the request.
     * @param BankTransferService       $bank_transfers Mark as received.
     * @param VoidPaymentService        $voids          Void.
     * @param PaymentRefundAdminHandler $refunds        Gateway refunds.
     * @param TransactionActionLock     $lock           One in-flight run per request id.
     * @param RecordRefundService       $manual_refunds Refunds paid out by staff.
     * @param AdjustBalanceService      $adjustments    Balance write-offs (AMST-159).
     */
    public function __construct(TransactionReader $reader, TransactionDetailReader $details, \AmeliaStay\Infrastructure\WP\Rest\Finance\TransactionScope $scope, BankTransferService $bank_transfers, VoidPaymentService $voids, PaymentRefundAdminHandler $refunds, TransactionActionLock $lock, RecordRefundService $manual_refunds, AdjustBalanceService $adjustments)
    {
        $this->reader = $reader;
        $this->details = $details;
        $this->scope = $scope;
        $this->bank_transfers = $bank_transfers;
        $this->voids = $voids;
        $this->refunds = $refunds;
        $this->lock = $lock;
        $this->manual_refunds = $manual_refunds;
        $this->adjustments = $adjustments;
        parent::__construct();
    }
    /**
     * {@inheritDoc}
     *
     * @param RouteDefinition $routes Route metadata and deferred callbacks.
     */
    public static function register_route_definitions(RouteDefinition $routes): void
    {
        $cap = Capabilities::MANAGE_FINANCE;
        $id = '(?P<id>[\d]+)';
        $routes->register_admin_route('', array('methods' => WP_REST_Server::READABLE, 'callback' => $routes->callback('list_transactions'), 'args' => \AmeliaStay\Infrastructure\WP\Rest\Finance\TransactionScope::list_args() + \AmeliaStay\Infrastructure\WP\Rest\Finance\TransactionScope::unverified_arg() + array('page' => array('type' => 'integer', 'default' => 1, 'minimum' => 1), 'per_page' => array('type' => 'integer', 'default' => 20, 'minimum' => 1, 'maximum' => 100))), $cap);
        $routes->register_admin_route('summary', array('methods' => WP_REST_Server::READABLE, 'callback' => $routes->callback('summary'), 'args' => \AmeliaStay\Infrastructure\WP\Rest\Finance\TransactionScope::list_args() + \AmeliaStay\Infrastructure\WP\Rest\Finance\TransactionScope::unverified_arg()), $cap);
        $routes->register_admin_route($id, array('methods' => WP_REST_Server::READABLE, 'callback' => $routes->callback('show'), 'args' => array('id' => self::id_param_schema(), 'property_id' => self::property_id_param_schema(\true))), $cap);
        self::register_action_routes($routes, $id, $cap);
    }
    /**
     * GET /admin/transactions
     *
     * @param WP_REST_Request $request Request.
     */
    public function list_transactions(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(fn() => $this->reader->page($this->scope->criteria($request), (int) $request->get_param('page'), (int) $request->get_param('per_page')), 'rest:transactions:list');
    }
    /**
     * GET /admin/transactions/summary
     *
     * @param WP_REST_Request $request Request.
     */
    public function summary(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(function () use ($request): array {
            $criteria = $this->scope->criteria($request);
            $currency = $this->scope->currency($criteria->property_id);
            return array('currency' => $currency) + $this->reader->summary($criteria, $currency) + array('has_bookings' => $this->reader->has_bookings($criteria->property_id), 'unverified_payments' => $this->reader->unverified_count($criteria));
        }, 'rest:transactions:summary');
    }
    /**
     * GET /admin/transactions/{id}
     *
     * @param WP_REST_Request $request Request.
     */
    public function show(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(fn() => $this->detail_or_error($request), 'rest:transactions:show');
    }
    /**
     * POST /admin/transactions/{id}/mark-received
     *
     * @param WP_REST_Request $request Request.
     */
    public function mark_received(WP_REST_Request $request): WP_REST_Response
    {
        return $this->run_action($request, 'mark_received', function (int $property_id, int $id) use ($request): void {
            $this->bank_transfers->mark_received(new MarkReceivedRequest($property_id, $id, (new DateTimeImmutable((string) $request->get_param('received_at')))->setTimezone(new DateTimeZone('UTC')), \trim((string) $request->get_param('reference')), \trim((string) $request->get_param('note')), \get_current_user_id(), null !== $request->get_param('amount_cents') ? (int) $request->get_param('amount_cents') : null));
        });
    }
    /**
     * POST /admin/transactions/{id}/refund
     *
     * @param WP_REST_Request $request Request.
     */
    public function refund(WP_REST_Request $request): WP_REST_Response
    {
        return $this->run_action($request, 'refund', function (int $property_id, int $id) use ($request): void {
            if (\true !== $request->get_param('adjust_balance')) {
                $this->refunds->refund_payment($property_id, $id);
                return;
            }
            $this->adjustments->refund_and_settle($property_id, $id, \trim((string) $request->get_param('adjustment_reason')), (string) $request->get_param('request_id'), \get_current_user_id(), fn(): array => $this->refunds->refund_payment($property_id, $id));
        });
    }
    /**
     * POST /admin/transactions/{id}/record-refund
     *
     * @param WP_REST_Request $request Request.
     */
    public function record_refund(WP_REST_Request $request): WP_REST_Response
    {
        return $this->run_action($request, 'record_refund', function (int $property_id, int $id) use ($request): void {
            $this->manual_refunds->record(new RecordRefundRequest($property_id, $id, (int) $request->get_param('amount_cents'), (string) $request->get_param('method'), self::manual_entry($request), (string) $request->get_param('request_id'), \get_current_user_id(), null, \true === $request->get_param('adjust_balance') ? \trim((string) $request->get_param('adjustment_reason')) : null));
        });
    }
    /**
     * POST /admin/transactions/{id}/adjust-balance
     *
     * @param WP_REST_Request $request Request.
     */
    public function adjust_balance(WP_REST_Request $request): WP_REST_Response
    {
        return $this->run_action($request, 'adjust_balance', function (int $property_id, int $id) use ($request): void {
            $detail = $this->details->detail($this->scope->criteria($request), $id);
            $this->adjustments->adjust(new AdjustBalanceRequest($property_id, (int) ($detail['booking']['id'] ?? 0), (int) $request->get_param('amount_cents'), \trim((string) $request->get_param('reason')), (string) $request->get_param('request_id'), \get_current_user_id(), $id));
        });
    }
    /**
     * Reference, note and refund time entered by staff; empty strings become null.
     *
     * @param WP_REST_Request $request Request.
     */
    private static function manual_entry(WP_REST_Request $request): ManualEntry
    {
        $reference = \trim((string) $request->get_param('reference'));
        $note = \trim((string) $request->get_param('note'));
        return new ManualEntry('' !== $reference ? $reference : null, '' !== $note ? $note : null, (new DateTimeImmutable((string) $request->get_param('refunded_at')))->setTimezone(new DateTimeZone('UTC')));
    }
    /**
     * POST /admin/transactions/{id}/void
     *
     * @param WP_REST_Request $request Request.
     */
    public function void(WP_REST_Request $request): WP_REST_Response
    {
        return $this->run_action($request, 'void', function (int $property_id, int $id) use ($request): void {
            $this->voids->void(new VoidPaymentRequest($property_id, $id, (string) $request->get_param('reason'), \get_current_user_id()));
        });
    }
    /**
     * Register the five state-changing routes.
     *
     * @param RouteDefinition $routes Route metadata and deferred callbacks.
     * @param string          $id  Id route pattern.
     * @param string          $cap Required capability.
     */
    private static function register_action_routes(RouteDefinition $routes, string $id, string $cap): void
    {
        $base = array('id' => self::id_param_schema(), 'property_id' => self::property_id_param_schema(\true), 'request_id' => array('type' => 'string', 'required' => \true, 'format' => 'uuid'));
        $actions = array('mark-received' => array('mark_received', self::mark_received_args()), 'refund' => array('refund', self::adjustment_args()), 'record-refund' => array('record_refund', self::record_refund_args() + self::adjustment_args()), 'adjust-balance' => array('adjust_balance', self::adjust_balance_args()), 'void' => array('void', array('reason' => self::reason_arg(\true))));
        foreach ($actions as $suffix => [$callback, $args]) {
            $routes->register_admin_route($id . '/' . $suffix, array('methods' => WP_REST_Server::CREATABLE, 'callback' => $routes->callback($callback), 'args' => $base + $args), $cap);
        }
    }
    /**
     * Reference and note staff may add to a manual entry.
     *
     * @return array<string, array<string, mixed>>
     */
    private static function entry_args(): array
    {
        return array('reference' => array('type' => 'string', 'default' => '', 'maxLength' => 255), 'note' => array('type' => 'string', 'default' => '', 'maxLength' => 1000));
    }
    /**
     * Positive amount in minor units.
     *
     * @param bool $required Whether the amount must be sent.
     * @return array<string, mixed>
     */
    private static function amount_arg(bool $required): array
    {
        return array('type' => 'integer', 'required' => $required, 'minimum' => 1, 'maximum' => 4294967295);
    }
    /**
     * Free-text reason, required or defaulting to empty.
     *
     * @param bool $required Whether the reason must be sent.
     * @return array<string, mixed>
     */
    private static function reason_arg(bool $required): array
    {
        return $required ? array('type' => 'string', 'required' => \true, 'minLength' => 1, 'maxLength' => 1000, 'sanitize_callback' => 'sanitize_textarea_field') : array('type' => 'string', 'default' => '', 'maxLength' => 1000, 'sanitize_callback' => 'sanitize_textarea_field');
    }
    /**
     * Mark as received: when it arrived, reference, note and the amount that arrived.
     *
     * @return array<string, array<string, mixed>>
     */
    private static function mark_received_args(): array
    {
        return array('received_at' => array('type' => 'string', 'required' => \true, 'format' => 'date-time')) + self::entry_args() + array('amount_cents' => self::amount_arg(\false));
    }
    /**
     * Record refund: amount, manual method, date, reference and note (AMST-184).
     *
     * @return array<string, array<string, mixed>>
     */
    private static function record_refund_args(): array
    {
        return array('amount_cents' => self::amount_arg(\true), 'method' => array('type' => 'string', 'required' => \true, 'enum' => array('cash', 'external_terminal', 'bank_transfer')), 'refunded_at' => array('type' => 'string', 'required' => \true, 'format' => 'date-time')) + self::entry_args();
    }
    /**
     * Settle the balance a refund on a finished stay reopens (AMST-159).
     *
     * @return array<string, array<string, mixed>>
     */
    private static function adjustment_args(): array
    {
        return array('adjust_balance' => array('type' => 'boolean', 'default' => \false), 'adjustment_reason' => self::reason_arg(\false));
    }
    /**
     * Standalone balance adjustment: amount and required reason (AMST-159).
     *
     * @return array<string, array<string, mixed>>
     */
    private static function adjust_balance_args(): array
    {
        return array('amount_cents' => self::amount_arg(\true), 'reason' => self::reason_arg(\true));
    }
    /**
     * Check the action is allowed, run it once per request id and return the updated detail.
     *
     * @param WP_REST_Request          $request Request.
     * @param string                   $action  Allowed-actions key.
     * @param callable(int, int): void $perform Action.
     */
    private function run_action(WP_REST_Request $request, string $action, callable $perform): WP_REST_Response
    {
        return $this->execute_with_error_handling(function () use ($request, $action, $perform) {
            $replay_key = 'ameliastay_tx_' . \md5(\get_current_user_id() . '|' . (string) $request->get_param('request_id'));
            if (\false !== \get_transient($replay_key)) {
                return $this->detail_or_error($request);
            }
            // One action at a time per record, whoever sends it and with whichever request id.
            $lock = TransactionActionLock::OPTION_PREFIX . (int) $request->get_param('id');
            $owner = $this->lock->claim($lock);
            if (null === $owner) {
                return $this->error('ameliastay_transaction_action_in_progress', \__('This transaction is already being updated. Try again in a moment.', 'amelia-stay'), 409);
            }
            try {
                return $this->perform_once($request, $action, $perform, $replay_key);
            } finally {
                $this->lock->release($lock, $owner);
            }
        }, 'rest:transactions:' . $action);
    }
    /**
     * Run an allowed action and remember its request id.
     *
     * @param WP_REST_Request          $request    Request.
     * @param string                   $action     Allowed-actions key.
     * @param callable(int, int): void $perform    Action.
     * @param string                   $replay_key Transient that marks the request id as done.
     * @return array<string,mixed>|WP_REST_Response
     */
    private function perform_once(WP_REST_Request $request, string $action, callable $perform, string $replay_key)
    {
        $detail = $this->detail_or_error($request);
        if (!\is_array($detail)) {
            return $detail;
        }
        if (\true !== $detail['allowed_actions'][$action]['available']) {
            return $this->error('ameliastay_transaction_action_unavailable', \__('This action is no longer available for this transaction.', 'amelia-stay'), 409, array(), array('reason' => $detail['allowed_actions'][$action]['unavailable_reason']));
        }
        $perform($this->get_property_id($request), (int) $request->get_param('id'));
        \set_transient($replay_key, (int) $request->get_param('id'), self::REPLAY_SECONDS);
        return $this->detail_or_error($request);
    }
    /**
     * Detail of the requested record, or a not-found error.
     *
     * @param WP_REST_Request $request Request.
     * @return array<string,mixed>|WP_REST_Response
     */
    private function detail_or_error(WP_REST_Request $request)
    {
        $detail = $this->details->detail($this->scope->criteria($request), (int) $request->get_param('id'));
        return $detail ?? $this->error('ameliastay_transaction_not_found', \__('Transaction not found.', 'amelia-stay'), 404);
    }
}
