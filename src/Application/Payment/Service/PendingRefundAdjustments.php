<?php

/**
 * Balance adjustments waiting for a gateway refund to complete.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Payment\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Payment\DTO\RefundAdjustmentRequest;
use AmeliaStay\Domain\Booking\Entity\Booking;
use AmeliaStay\Domain\Booking\Repository\BookingAuditLogRepositoryInterface;
use AmeliaStay\Domain\Booking\ValueObject\ActorType;
use AmeliaStay\Domain\Booking\ValueObject\AuditEvent;
use AmeliaStay\Domain\Booking\ValueObject\BookingAuditLog;
use AmeliaStay\Domain\Exception\PaymentException;
use AmeliaStay\Domain\Payment\Entity\Payment;
use AmeliaStay\Domain\Payment\ValueObject\PaymentStatus;
/**
 * A gateway refund the gateway only accepted does not count yet, so the adjustment
 * staff asked for with it cannot be recorded either. It is parked on the booking
 * timeline instead and rebuilt from there when reconciliation learns the outcome
 * (AMST-159). The timeline is the only store: no schema, nothing to clean up.
 */
final class PendingRefundAdjustments
{
    /**
     * @var BookingAuditLogRepositoryInterface
     * @readonly
     */
    private BookingAuditLogRepositoryInterface $audit_logs;
    /**
     * Constructor.
     *
     * @param BookingAuditLogRepositoryInterface $audit_logs Booking timeline.
     */
    public function __construct(BookingAuditLogRepositoryInterface $audit_logs)
    {
        $this->audit_logs = $audit_logs;
    }
    /**
     * Hold back an adjustment whose gateway refund has not completed.
     *
     * Only a completed refund reopens the balance now. A pending one parks the
     * adjustment until reconciliation learns the outcome, and one already marked
     * failed moved no money, so its adjustment is dropped on the timeline.
     *
     * @param Booking                 $booking        Booking being refunded.
     * @param Payment|null            $refund         Refund row the gateway call wrote.
     * @param RefundAdjustmentRequest $request        Adjustment staff asked for.
     * @param int                     $balance_before Balance due before the refund.
     *
     * @return bool False when the refund completed and the adjustment can be recorded now.
     * @throws PaymentException When the gateway call left no refund row.
     */
    public function hold_unless_completed(Booking $booking, ?Payment $refund, RefundAdjustmentRequest $request, int $balance_before): bool
    {
        if (null === $refund) {
            throw new PaymentException('The refund has no ledger row to settle against.', 'ameliastay_refund_not_found', 409);
        }
        if (PaymentStatus::Succeeded() === $refund->status) {
            return \false;
        }
        if (PaymentStatus::Pending() === $refund->status) {
            $this->park($booking, $request, $balance_before);
        } else {
            $this->drop($refund, $request, 'refund_failed');
        }
        return \true;
    }
    /**
     * Park an adjustment until the gateway confirms its refund.
     *
     * @param Booking                 $booking        Booking being refunded.
     * @param RefundAdjustmentRequest $request        Adjustment to record once the refund completes.
     * @param int                     $balance_before Balance due before the refund.
     */
    public function park(Booking $booking, RefundAdjustmentRequest $request, int $balance_before): void
    {
        $this->audit_logs->append(new BookingAuditLog((int) $booking->id, $booking->property_id, AuditEvent::BOOKING_BALANCE_ADJUSTMENT_PENDING, ActorType::admin(), $request->actor_id > 0 ? $request->actor_id : null, array('amount_cents' => $request->amount_cents, 'currency' => \strtoupper($booking->financials->get_currency()), 'reason' => $request->reason, 'request_id' => $request->request_id, 'balance_due_before_cents' => $balance_before, 'refund_payment_id' => $request->refund_payment_id, 'payment_id' => $request->payment_id)));
    }
    /**
     * Note on the timeline that a parked adjustment will not be recorded.
     *
     * @param Payment                 $refund  Refund the adjustment waited for.
     * @param RefundAdjustmentRequest $pending The parked adjustment.
     * @param string                  $cause   refund_failed or no_balance_due.
     */
    public function drop(Payment $refund, RefundAdjustmentRequest $pending, string $cause): void
    {
        $this->audit_logs->append(new BookingAuditLog($refund->booking_id, $refund->property_id, AuditEvent::BOOKING_BALANCE_ADJUSTMENT_DROPPED, ActorType::system(), null, array('amount_cents' => $pending->amount_cents, 'currency' => \strtoupper($refund->currency), 'reason' => $pending->reason, 'request_id' => $pending->request_id, 'cause' => $cause, 'refund_payment_id' => $refund->id, 'payment_id' => $pending->payment_id)));
    }
    /**
     * The adjustment still parked for this refund, rebuilt from the timeline.
     *
     * Rows come oldest first: a later adjusted or dropped entry for the same refund
     * means the wait is over.
     *
     * @param Payment $refund Refund row.
     */
    public function find(Payment $refund): ?RefundAdjustmentRequest
    {
        $pending = null;
        foreach ($this->audit_logs->find_by_booking($refund->property_id, $refund->booking_id) as $row) {
            $payload = self::payload($row);
            if ((int) ($payload['refund_payment_id'] ?? 0) !== $refund->id) {
                continue;
            }
            $event = (string) ($row['event'] ?? '');
            if (AuditEvent::BOOKING_BALANCE_ADJUSTMENT_PENDING === $event) {
                $pending = self::request($refund, $row, $payload);
            } elseif (\in_array($event, array(AuditEvent::BOOKING_BALANCE_ADJUSTED, AuditEvent::BOOKING_BALANCE_ADJUSTMENT_DROPPED), \true)) {
                $pending = null;
            }
        }
        return $pending;
    }
    /**
     * Decoded payload of a timeline row.
     *
     * @param array<string,mixed> $row Timeline row.
     * @return array<string,mixed>
     */
    private static function payload(array $row): array
    {
        $payload = $row['payload'] ?? null;
        if (\is_string($payload)) {
            $payload = \json_decode($payload, \true);
        }
        return \is_array($payload) ? $payload : array();
    }
    /**
     * The parked adjustment as the request that would have recorded it.
     *
     * @param Payment             $refund  Refund row.
     * @param array<string,mixed> $row     Timeline row.
     * @param array<string,mixed> $payload Its payload.
     */
    private static function request(Payment $refund, array $row, array $payload): RefundAdjustmentRequest
    {
        return new RefundAdjustmentRequest($refund->property_id, $refund->booking_id, (int) ($payload['amount_cents'] ?? 0), (string) ($payload['reason'] ?? ''), (string) ($payload['request_id'] ?? ''), (int) ($row['actor_id'] ?? 0), (int) ($payload['payment_id'] ?? 0), $refund->id);
    }
}
