<?php

/**
 * Writes gateway refunds into the payment ledger.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Payment\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Payment\Entity\Payment;
use AmeliaStay\Domain\Payment\Repository\PaymentRepositoryInterface;
use AmeliaStay\Domain\Payment\ValueObject\PaymentSettlement;
use AmeliaStay\Domain\Payment\ValueObject\RefundResult;
use AmeliaStay\Domain\Shared\Port\TransactionManagerInterface;
/**
 * The refund row, the payment's settlement outcome and the audit record of one gateway refund.
 */
final class RefundLedger
{
    /**
     * @var PaymentRepositoryInterface
     */
    private PaymentRepositoryInterface $repo;
    /**
     * @var BookingPaymentAuditService
     */
    private \AmeliaStay\Application\Payment\Service\BookingPaymentAuditService $audit;
    /**
     * @var TransactionManagerInterface
     */
    private TransactionManagerInterface $transactions;
    /**
     * Constructor.
     *
     * @param PaymentRepositoryInterface  $repo         Persistence.
     * @param BookingPaymentAuditService  $audit        Booking payment audit writer.
     * @param TransactionManagerInterface $transactions Database transaction boundary.
     */
    public function __construct(PaymentRepositoryInterface $repo, \AmeliaStay\Application\Payment\Service\BookingPaymentAuditService $audit, TransactionManagerInterface $transactions)
    {
        $this->repo = $repo;
        $this->audit = $audit;
        $this->transactions = $transactions;
    }
    /**
     * Whether this gateway refund is already in the ledger (a concurrent request, a replay, a repeated hook).
     *
     * @param RefundResult $result Gateway refund.
     */
    public function already_recorded(RefundResult $result): bool
    {
        return '' !== $result->refund_id && null !== $this->repo->find_by_idempotency_key(Payment::REFUND_REFERENCE_PREFIX . $result->refund_id);
    }
    /**
     * Turn a gateway refund into a refund record and update the payment's settlement outcome.
     *
     * @param Payment      $payment           Payment entity.
     * @param RefundResult $result            Gateway refund result.
     * @param int          $retained_target   Target retained amount.
     * @param string       $settlement_reason Settlement reason key.
     * @param int|null     $actor_id          Admin who started the refund.
     */
    public function apply(Payment $payment, RefundResult $result, int $retained_target, string $settlement_reason, ?int $actor_id): Payment
    {
        $refund = $payment->refund_record($result, $actor_id);
        $payment->count_refund($refund);
        $retained = \min($retained_target, $payment->refundable_balance());
        $payment->settlement = new PaymentSettlement($retained, 0 === $retained ? 'refunded' : $settlement_reason);
        return $refund;
    }
    /**
     * Persist the refund row, the payment's settlement outcome and the audit record atomically.
     *
     * @param Payment $payment Refunded payment.
     * @param Payment $refund  New refund record.
     *
     * @throws \Throwable When payment or audit persistence fails.
     */
    public function persist(Payment $payment, Payment $refund): void
    {
        $this->transactions->begin();
        try {
            $this->repo->save($refund);
            $this->repo->save($payment);
            $this->audit->append_refund($payment, $refund);
            $this->transactions->commit();
        } catch (\Throwable $exception) {
            $this->transactions->rollback();
            throw $exception;
        }
    }
}
