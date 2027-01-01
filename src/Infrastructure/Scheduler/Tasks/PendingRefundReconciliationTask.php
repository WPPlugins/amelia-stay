<?php

/**
 * Confirms pending gateway refunds.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Scheduler\Tasks;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Payment\Service\RefundReconciliationService;
use AmeliaStay\Application\Payment\Service\PaymentGatewayRegistry;
use AmeliaStay\Domain\Payment\Repository\PaymentRepositoryInterface;
use AmeliaStay\Domain\Payment\ValueObject\PaymentKind;
use AmeliaStay\Infrastructure\Payment\PropertyGatewayCredentials;
use AmeliaStay\Infrastructure\Scheduler\AbstractScheduledTask;
use DateTimeImmutable;
use DateTimeZone;
use AmeliaStayVendor\Psr\Log\LoggerInterface;
use Throwable;
/**
 * Every five minutes, asks the gateway for the outcome of refunds it reported
 * as pending. Stands in for refund webhooks, which are not handled yet.
 */
final class PendingRefundReconciliationTask extends AbstractScheduledTask
{
    /**
     * @var PaymentRepositoryInterface
     */
    private PaymentRepositoryInterface $payments;
    /**
     * @var RefundReconciliationService
     */
    private RefundReconciliationService $reconciliation;
    /**
     * @var object
     */
    private object $wpdb;
    /**
     * @var LoggerInterface
     */
    private LoggerInterface $logger;
    /**
     * @var PaymentGatewayRegistry|null
     */
    private ?PaymentGatewayRegistry $gateways = null;
    public const HOOK = 'ameliastay_task_pending_refund_reconciliation';
    /**
     * Give the gateway a moment before the first check.
     */
    private const MIN_AGE_MINUTES = 2;
    /**
     * Constructor.
     *
     * @param PaymentRepositoryInterface  $payments       Payment ledger.
     * @param RefundReconciliationService $reconciliation Refund outcome writer.
     * @param object                      $wpdb           WordPress database, for property credentials.
     * @param LoggerInterface             $logger         Logger.
     * @param PaymentGatewayRegistry|null $gateways       Shared gateway contributions; null preserves previous-minor callers.
     */
    public function __construct(PaymentRepositoryInterface $payments, RefundReconciliationService $reconciliation, object $wpdb, LoggerInterface $logger, ?PaymentGatewayRegistry $gateways = null)
    {
        $this->payments = $payments;
        $this->reconciliation = $reconciliation;
        $this->wpdb = $wpdb;
        $this->logger = $logger;
        $this->gateways = $gateways;
    }
    /**
     * {@inheritDoc}
     */
    public function get_hook(): string
    {
        return self::HOOK;
    }
    /**
     * {@inheritDoc}
     */
    public function get_schedule(): string
    {
        return 'ameliastay_five_minutes';
    }
    /**
     * {@inheritDoc}
     */
    public function get_lock_ttl(): int
    {
        return 240;
    }
    /**
     * {@inheritDoc}
     */
    public function get_label(): string
    {
        return \__('Pending refund check', 'amelia-stay');
    }
    /**
     * {@inheritDoc}
     */
    public function get_description(): string
    {
        return \__('Asks the payment gateway whether pending refunds have completed or failed.', 'amelia-stay');
    }
    /**
     * {@inheritDoc}
     */
    public function run(): void
    {
        $threshold = new DateTimeImmutable(\sprintf('-%d minutes', self::MIN_AGE_MINUTES), new DateTimeZone('UTC'));
        $credentials = array();
        foreach ($this->payments->find_pending_older_than($threshold, PaymentKind::Refund()) as $refund) {
            if (!$this->reconciliation->has_reconciler($refund->gateway)) {
                continue;
            }
            try {
                $credentials[$refund->property_id] ??= PropertyGatewayCredentials::for_property($this->wpdb, $refund->property_id, $this->gateways);
                $this->reconciliation->reconcile($refund, (string) ($credentials[$refund->property_id][$refund->gateway] ?? ''));
            } catch (Throwable $e) {
                $this->record_item_failure($e);
                $this->logger->warning('PendingRefundReconciliationTask: refund could not be checked.', array('refund_payment_id' => $refund->id, 'booking_id' => $refund->booking_id, 'error' => $e->getMessage()));
            }
        }
    }
}
