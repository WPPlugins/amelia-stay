<?php

/**
 * Confirms the final outcome of pending gateway refunds.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Payment\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Payment\DTO\PaymentGatewayDescriptor;
use AmeliaStay\Domain\Exception\PaymentException;
use AmeliaStay\Domain\Payment\Entity\Payment;
use AmeliaStay\Domain\Payment\Port\PaymentGatewayInterface;
use AmeliaStay\Domain\Payment\Repository\PaymentRepositoryInterface;
use AmeliaStay\Domain\Payment\ValueObject\PaymentKind;
use AmeliaStay\Domain\Payment\ValueObject\PaymentStatus;
use AmeliaStay\Domain\Shared\Port\TransactionManagerInterface;
/**
 * A pending refund counts nowhere until the gateway confirms it. Until refund
 * webhooks exist, this service asks the gateway and records the final outcome:
 * completed refunds start counting, failed or canceled ones release the money
 * back to the payment's refundable balance.
 */
final class RefundReconciliationService
{
    /**
     * @var PaymentRepositoryInterface
     */
    private PaymentRepositoryInterface $payments;
    /**
     * @var BookingPaymentAuditService
     */
    private \AmeliaStay\Application\Payment\Service\BookingPaymentAuditService $audit;
    /**
     * @var TransactionManagerInterface
     */
    private TransactionManagerInterface $transactions;
    /**
     * @var AdjustBalanceService|null
     */
    private ?\AmeliaStay\Application\Payment\Service\AdjustBalanceService $adjustments = null;
    /**
     * Registered gateway contributions, shared with the rest of the payment lifecycle.
     *
     * @var PaymentGatewayRegistry
     */
    private \AmeliaStay\Application\Payment\Service\PaymentGatewayRegistry $gateways;
    /**
     * Constructor.
     *
     * @param PaymentGatewayRegistry|array<int|string, PaymentGatewayInterface> $gateways Gateway contributions; adapter arrays remain accepted for previous-minor callers.
     * @param PaymentRepositoryInterface                                        $payments     Payment ledger.
     * @param BookingPaymentAuditService                                        $audit        Booking payment audit writer.
     * @param TransactionManagerInterface                                       $transactions Database transaction boundary.
     * @param AdjustBalanceService|null                                         $adjustments  Records the balance adjustment a refund was waiting with (AMST-159).
     */
    public function __construct($gateways, PaymentRepositoryInterface $payments, \AmeliaStay\Application\Payment\Service\BookingPaymentAuditService $audit, TransactionManagerInterface $transactions, ?\AmeliaStay\Application\Payment\Service\AdjustBalanceService $adjustments = null)
    {
        $this->payments = $payments;
        $this->audit = $audit;
        $this->transactions = $transactions;
        $this->adjustments = $adjustments;
        $this->gateways = $gateways instanceof \AmeliaStay\Application\Payment\Service\PaymentGatewayRegistry ? $gateways : self::legacy_registry($gateways);
    }
    /**
     * Ask the gateway for a pending refund's outcome and record it.
     *
     * @param Payment $refund      Pending refund record.
     * @param string  $credentials Encrypted gateway credentials for the refund's property.
     *
     * @return PaymentStatus Refund status after reconciliation.
     *
     * @throws PaymentException When a registered poller lacks property credentials or a refund ID, or cannot be reached.
     */
    public function reconcile(Payment $refund, string $credentials): PaymentStatus
    {
        if (PaymentKind::Refund() !== $refund->kind || PaymentStatus::Pending() !== $refund->status) {
            return $refund->status;
        }
        $gateway = ($nullsafeVariable1 = $this->gateways->get($refund->gateway)) ? $nullsafeVariable1->refund_reconciler() : null;
        if (null === $gateway) {
            return $refund->status;
        }
        if ('' === $credentials || null === $refund->gateway_refund_id) {
            throw new PaymentException(\esc_html__('The refund gateway is not configured for this property.', 'amelia-stay'), 'ameliastay_payment_gateway_not_configured', 422);
        }
        $gateway->set_credentials($credentials);
        $outcome = $gateway->refund_status($refund->gateway_refund_id);
        if (PaymentStatus::Pending() === $outcome) {
            return PaymentStatus::Pending();
        }
        $this->record_outcome($refund, PaymentStatus::Refunded() === $outcome);
        return $refund->status;
    }
    /**
     * Whether a registered gateway has contributed pending-refund polling.
     *
     * @param string $gateway_id Persisted gateway identity.
     */
    public function has_reconciler(string $gateway_id): bool
    {
        return null !== (($nullsafeVariable2 = $this->gateways->get($gateway_id)) ? $nullsafeVariable2->refund_reconciler_factory : null);
    }
    /**
     * Preserve previous-minor construction without keeping a second adapter map.
     *
     * @param array<int|string, PaymentGatewayInterface> $gateways Legacy adapters.
     */
    private static function legacy_registry(array $gateways): \AmeliaStay\Application\Payment\Service\PaymentGatewayRegistry
    {
        $by_name = array();
        foreach ($gateways as $gateway) {
            $by_name[$gateway->get_gateway_name()] = $gateway;
        }
        $registry = new \AmeliaStay\Application\Payment\Service\PaymentGatewayRegistry();
        foreach ($by_name as $gateway) {
            $descriptor = new PaymentGatewayDescriptor($gateway, $gateway->get_gateway_name());
            $descriptor->refund_reconciler_factory = static fn(): PaymentGatewayInterface => $gateway;
            $registry->register($descriptor);
        }
        return $registry;
    }
    /**
     * Persist the final refund status, its audit event and any waiting balance adjustment atomically.
     *
     * @param Payment $refund    Pending refund record.
     * @param bool    $succeeded Whether the gateway completed the refund.
     *
     * @throws \Throwable Persistence failures, after rollback.
     */
    private function record_outcome(Payment $refund, bool $succeeded): void
    {
        $this->transactions->begin();
        try {
            // Same lock a refund request decides its balance adjustment under (AMST-159).
            ($nullsafeVariable3 = $this->adjustments) ? $nullsafeVariable3->lock_for_refund($refund) : null;
            if ($succeeded) {
                $refund->mark_succeeded();
            } else {
                $refund->mark_failed();
            }
            $this->payments->save($refund);
            $payment = $this->payments->find_by_id((int) $refund->parent_payment_id);
            if (null !== $payment) {
                $this->audit->append_refund($payment, $refund);
            }
            ($nullsafeVariable4 = $this->adjustments) ? $nullsafeVariable4->finish_refund_adjustment($refund, $succeeded) : null;
            $this->transactions->commit();
        } catch (\Throwable $exception) {
            $this->transactions->rollback();
            throw $exception;
        }
    }
}
