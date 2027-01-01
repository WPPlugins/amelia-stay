<?php

/**
 * Records cancellation and no-show fees as booking obligations.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Booking\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Booking\DTO\BookingSettlement;
use AmeliaStay\Domain\Booking\Entity\Booking;
use AmeliaStay\Domain\Booking\Repository\BookingAuditLogRepositoryInterface;
use AmeliaStay\Domain\Booking\ValueObject\ActorType;
use AmeliaStay\Domain\Booking\ValueObject\AuditEvent;
use AmeliaStay\Domain\Booking\ValueObject\BookingAuditLog;
use AmeliaStay\Domain\Payment\Entity\BookingObligation;
use AmeliaStay\Domain\Payment\Repository\BookingObligationRepositoryInterface;
use AmeliaStay\Domain\Payment\ValueObject\BookingObligationKind;
/**
 * Writes the fee obligation and its audit row inside the caller's transaction.
 *
 * It never begins, commits or rolls back: a rollback always undoes the whole
 * cancellation or no-show, so the status change and the fee land together or not at all.
 */
final class BookingFeeRecorder
{
    /**
     * @var BookingObligationRepositoryInterface
     * @readonly
     */
    private BookingObligationRepositoryInterface $obligations;
    /**
     * @var BookingAuditLogRepositoryInterface
     * @readonly
     */
    private BookingAuditLogRepositoryInterface $audit_logs;
    /**
     * Constructor.
     *
     * @param BookingObligationRepositoryInterface $obligations Obligation ledger.
     * @param BookingAuditLogRepositoryInterface   $audit_logs  Audit trail.
     */
    public function __construct(BookingObligationRepositoryInterface $obligations, BookingAuditLogRepositoryInterface $audit_logs)
    {
        $this->obligations = $obligations;
        $this->audit_logs = $audit_logs;
    }
    /**
     * Record the full penalty as a fee; nothing when the penalty is zero or waived.
     *
     * @param Booking               $booking       Booking being cancelled or marked no-show.
     * @param BookingSettlement     $settlement    Settlement from the frozen policy.
     * @param BookingObligationKind $kind          Cancellation or no-show fee.
     * @param int                   $actor_user_id Admin user id; 0 for system actions.
     *
     * @return BookingObligation|null The stored fee, or null when nothing is owed.
     *
     * @throws \RuntimeException When the fee or its audit row cannot be stored.
     */
    public function record(Booking $booking, BookingSettlement $settlement, BookingObligationKind $kind, int $actor_user_id): ?BookingObligation
    {
        $penalty = $settlement->result->penalty_amount();
        if ($penalty->amount_cents() <= 0) {
            return null;
        }
        $actor_id = $actor_user_id > 0 ? $actor_user_id : null;
        $fee = $this->obligations->add(BookingObligation::fee($booking->property_id, (int) $booking->id, $booking->financials->get_currency(), $kind, $penalty, $settlement->to_array(), $actor_id));
        $this->audit_logs->append(new BookingAuditLog((int) $booking->id, $booking->property_id, AuditEvent::BOOKING_FEE_CHARGED, ActorType::admin(), $actor_id, array('obligation_id' => $fee->id, 'kind' => $fee->kind->value, 'amount_cents' => $fee->amount->amount_cents(), 'currency' => $fee->amount->currency()->value(), 'amount_due_cents' => $settlement->result->amount_due()->amount_cents(), 'retained_cents' => $settlement->result->retained_amount()->amount_cents(), 'matched_rule' => $fee->matched_rule(), 'reason' => $settlement->reason, 'explanation' => $settlement->result->explanation())));
        return $fee;
    }
}
