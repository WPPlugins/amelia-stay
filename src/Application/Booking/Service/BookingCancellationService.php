<?php

/**
 * Admin cancellation with snapshot-based settlement.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Booking\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Booking\DTO\BookingSettlement;
use AmeliaStay\Application\Booking\DTO\CancellationResult;
use AmeliaStay\Application\Booking\DTO\SettlementAction;
use AmeliaStay\Application\Booking\DTO\SettlementExpectation;
use AmeliaStay\Domain\Booking\Entity\Booking;
use AmeliaStay\Domain\Booking\Repository\BookingAuditLogRepositoryInterface;
use AmeliaStay\Domain\Booking\Repository\BookingRepositoryInterface;
use AmeliaStay\Domain\Booking\ValueObject\ActorType;
use AmeliaStay\Domain\Booking\ValueObject\AuditEvent;
use AmeliaStay\Domain\Booking\ValueObject\BookingAuditLog;
use AmeliaStay\Domain\Exception\BookingException;
use AmeliaStay\Domain\Exception\FinanceException;
use AmeliaStay\Domain\Payment\ValueObject\BookingObligationKind;
use AmeliaStay\Domain\Shared\Port\EventDispatcherInterface;
use AmeliaStay\Domain\Shared\Port\TransactionManagerInterface;
/**
 * Cancels bookings, records the settlement and the fee the guest owes in one transaction.
 */
class BookingCancellationService
{
    /**
     * @var BookingRepositoryInterface
     * @readonly
     */
    private BookingRepositoryInterface $bookings;
    /**
     * @var BookingAuditLogRepositoryInterface
     * @readonly
     */
    private BookingAuditLogRepositoryInterface $audit_logs;
    /**
     * @var TransactionManagerInterface
     * @readonly
     */
    private TransactionManagerInterface $transactions;
    /**
     * @var EventDispatcherInterface
     * @readonly
     */
    private EventDispatcherInterface $events;
    /**
     * @var BookingSettlementCalculator
     * @readonly
     */
    private \AmeliaStay\Application\Booking\Service\BookingSettlementCalculator $settlements;
    /**
     * @var BookingFeeRecorder
     * @readonly
     */
    private \AmeliaStay\Application\Booking\Service\BookingFeeRecorder $fees;
    /**
     * Constructor.
     *
     * @param BookingRepositoryInterface         $bookings     Bookings.
     * @param BookingAuditLogRepositoryInterface $audit_logs   Audit log.
     * @param TransactionManagerInterface        $transactions DB transactions.
     * @param EventDispatcherInterface           $events       Side-effect hooks.
     * @param BookingSettlementCalculator        $settlements  Snapshot-based settlement math.
     * @param BookingFeeRecorder                 $fees         Cancellation fee obligation writer.
     */
    public function __construct(BookingRepositoryInterface $bookings, BookingAuditLogRepositoryInterface $audit_logs, TransactionManagerInterface $transactions, EventDispatcherInterface $events, \AmeliaStay\Application\Booking\Service\BookingSettlementCalculator $settlements, \AmeliaStay\Application\Booking\Service\BookingFeeRecorder $fees)
    {
        $this->bookings = $bookings;
        $this->audit_logs = $audit_logs;
        $this->transactions = $transactions;
        $this->events = $events;
        $this->settlements = $settlements;
        $this->fees = $fees;
    }
    /**
     * Cancel a booking, calculate the settlement and record audit rows.
     *
     * @param int                        $booking_id    Booking PK.
     * @param int                        $property_id   Property scope.
     * @param string|null                $reason        Optional reason.
     * @param bool                       $waive_fee     Explicit admin fee waiver.
     * @param int                        $actor_user_id WP user id.
     * @param SettlementExpectation|null $expected Amounts the admin last previewed; null skips the stale-amount guard.
     *
     * @return CancellationResult
     *
     * @throws BookingException On not found, scope, snapshot, stale amounts (409) or persistence errors.
     * @throws FinanceException When the settlement calculation fails.
     */
    public function cancel(int $booking_id, int $property_id, ?string $reason, bool $waive_fee, int $actor_user_id, ?SettlementExpectation $expected = null): CancellationResult
    {
        $this->transactions->begin();
        $booking = null;
        $settlement = null;
        $fee = null;
        try {
            $booking = $this->load_booking_for_cancellation($property_id, $booking_id);
            $settlement = $this->settlements->for_action($booking, SettlementAction::Cancel(), $waive_fee);
            ($nullsafeVariable1 = $expected) ? $nullsafeVariable1->assert_matches($settlement) : null;
            $booking->cancel($reason);
            $this->bookings->save($booking);
            $this->append_cancellation_audits($booking, $property_id, $actor_user_id, $reason, $settlement);
            $fee = $this->fees->record($booking, $settlement, BookingObligationKind::CancellationFee(), $actor_user_id);
            $this->transactions->commit();
        } catch (BookingException $e) {
            $this->transactions->rollback();
            throw $e;
        } catch (FinanceException $e) {
            $this->transactions->rollback();
            throw $e;
        } catch (\Throwable $e) {
            $this->transactions->rollback();
            $this->events->dispatch('ameliastay_booking_cancellation_error', $e);
            $exception = new BookingException(\__('Cancellation failed.', 'amelia-stay'), 'ameliastay_booking_cancellation_failed', 500, array(), $e);
            throw $exception;
        }
        try {
            $this->events->dispatch('ameliastay_booking_cancelled', $booking, $settlement->result);
        } catch (\Throwable $e) {
            $this->events->dispatch('ameliastay_booking_cancellation_error', $e);
        }
        return new CancellationResult($booking, $settlement, $fee);
    }
    /**
     * Load and ownership-check a booking before cancellation.
     *
     * @param int $property_id Property scope.
     * @param int $booking_id  Booking id.
     *
     * @throws BookingException When not found or out of scope.
     */
    private function load_booking_for_cancellation(int $property_id, int $booking_id): Booking
    {
        $booking = $this->bookings->find_by_id_for_update($property_id, $booking_id);
        if (null === $booking) {
            $exception = new BookingException(\__('Booking not found.', 'amelia-stay'), 'ameliastay_booking_not_found', 404);
            throw $exception;
        }
        return $booking;
    }
    /**
     * Append cancellation and settlement audit rows.
     *
     * @param Booking           $booking       Booking aggregate.
     * @param int               $property_id   Property scope.
     * @param int               $actor_user_id Actor user id.
     * @param string|null       $reason        Optional reason.
     * @param BookingSettlement $settlement    Settlement.
     */
    private function append_cancellation_audits(Booking $booking, int $property_id, int $actor_user_id, ?string $reason, BookingSettlement $settlement): void
    {
        $actor_id = $actor_user_id > 0 ? $actor_user_id : null;
        $this->audit_logs->append(new BookingAuditLog((int) $booking->id, $property_id, AuditEvent::BOOKING_CANCELLED, ActorType::admin(), $actor_id, array('reason' => null !== $reason ? $reason : '')));
        $this->audit_logs->append(new BookingAuditLog((int) $booking->id, $property_id, AuditEvent::BOOKING_REFUND_CALCULATED, ActorType::admin(), $actor_id, $settlement->to_array()));
    }
}
