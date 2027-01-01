<?php

/**
 * Staff recording of refunds paid out outside the application.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Rest\Payment;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Payment\DTO\RecordRefundRequest;
use AmeliaStay\Application\Payment\Service\RecordRefundService;
use AmeliaStay\Domain\Payment\Entity\Payment;
use AmeliaStay\Domain\Payment\ValueObject\ManualEntry;
use AmeliaStay\Infrastructure\WP\Access\Capabilities;
use AmeliaStay\Infrastructure\WP\Rest\AbstractController;
use AmeliaStay\Infrastructure\WP\Rest\RouteDefinition;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;
/**
 * Booking-drawer entry point of AMST-184 (the Transactions page uses /admin/transactions/{id}/record-refund):
 *  GET  /admin/bookings/{id}/payments/refundable                    — manual payments with money left to return.
 *  POST /admin/bookings/{id}/payments/{payment_id}/record-refund    — record money already returned to the guest,
 *       optionally settling the balance it reopens on a finished stay (AMST-159).
 */
final class RecordRefundController extends AbstractController
{
    /**
     * @var RecordRefundService
     * @readonly
     */
    private RecordRefundService $refunds;
    /**
     * REST base.
     *
     * @var string
     */
    protected const REST_BASE = 'bookings';
    /**
     * Constructor.
     *
     * @param RecordRefundService $refunds Manual refund workflow.
     */
    public function __construct(RecordRefundService $refunds)
    {
        $this->refunds = $refunds;
        parent::__construct();
    }
    /**
     * {@inheritDoc}
     *
     * @param RouteDefinition $routes Route metadata and deferred callbacks.
     */
    public static function register_route_definitions(RouteDefinition $routes): void
    {
        $routes->register_admin_route('(?P<id>[\d]+)/payments/refundable', array('methods' => WP_REST_Server::READABLE, 'callback' => $routes->callback('refundable'), 'args' => array('id' => self::id_param_schema(), 'property_id' => self::property_id_param_schema(\true))), Capabilities::MANAGE_FINANCE);
        $routes->register_admin_route('(?P<id>[\d]+)/payments/(?P<payment_id>[\d]+)/record-refund', array('methods' => WP_REST_Server::CREATABLE, 'callback' => $routes->callback('record'), 'args' => array(
            'id' => self::id_param_schema(),
            'payment_id' => array('type' => 'integer', 'required' => \true, 'minimum' => 1),
            'property_id' => self::property_id_param_schema(\true),
            'amount_cents' => array('type' => 'integer', 'required' => \true, 'minimum' => 1, 'maximum' => 4294967295),
            'method' => array('type' => 'string', 'required' => \true, 'enum' => array('cash', 'external_terminal', 'bank_transfer')),
            'refunded_at' => array('type' => 'string', 'required' => \true, 'format' => 'date-time'),
            'reference' => array('type' => 'string', 'default' => '', 'maxLength' => 255, 'sanitize_callback' => 'sanitize_text_field'),
            'note' => array('type' => 'string', 'default' => '', 'maxLength' => 1000, 'sanitize_callback' => 'sanitize_textarea_field'),
            'request_id' => array('type' => 'string', 'required' => \true, 'format' => 'uuid'),
            // Settle the balance the refund reopens on a finished stay (AMST-159).
            'adjust_balance' => array('type' => 'boolean', 'default' => \false),
            'adjustment_reason' => array('type' => 'string', 'default' => '', 'maxLength' => 1000, 'sanitize_callback' => 'sanitize_textarea_field'),
        )), Capabilities::MANAGE_FINANCE);
    }
    /**
     * List manual payments of the booking that can still be refunded.
     *
     * @param WP_REST_Request $request Staff request.
     */
    public function refundable(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(fn(): array => array('items' => \array_map(static fn(Payment $payment): array => array('id' => (int) $payment->id, 'method' => $payment->method->value, 'amount_cents' => $payment->amount_cents, 'refundable_cents' => $payment->refundable_balance(), 'currency' => \strtoupper($payment->currency), 'received_at' => ($payment->entry->received_at ?? $payment->created_at)->format('Y-m-d\TH:i:s\Z')), $this->refunds->refundable_payments($this->get_property_id($request), (int) $request->get_param('id')))), 'rest:payment:refundable');
    }
    /**
     * Record one idempotent refund submission.
     *
     * @param WP_REST_Request $request Staff request.
     */
    public function record(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(function () use ($request): array {
            $reference = (string) $request->get_param('reference');
            $note = (string) $request->get_param('note');
            $refund = $this->refunds->record(new RecordRefundRequest($this->get_property_id($request), (int) $request->get_param('payment_id'), (int) $request->get_param('amount_cents'), (string) $request->get_param('method'), new ManualEntry('' !== $reference ? $reference : null, '' !== $note ? $note : null, (new \DateTimeImmutable((string) $request->get_param('refunded_at')))->setTimezone(new \DateTimeZone('UTC'))), (string) $request->get_param('request_id'), \get_current_user_id(), (int) $request->get_param('id'), \true === $request->get_param('adjust_balance') ? \trim((string) $request->get_param('adjustment_reason')) : null));
            return array('refund_id' => (int) $refund->id);
        }, 'rest:payment:record-refund');
    }
}
