<?php

/**
 * Mark confirmed booking as no-show and record the fee from the frozen policy.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Booking\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Booking\DTO\BookingSettlement;
use AmeliaStay\Application\Booking\DTO\NoShowResult;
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
/**
 * No-show flow for confirmed stays only.
 */
class BookingNoShowService
{
    /**
     * Booking persistence.
     *
     * @var BookingRepositoryInterface
     */
    private BookingRepositoryInterface $bookings;
    /**
     * Audit trail writer.
     *
     * @var BookingAuditLogRepositoryInterface
     */
    private BookingAuditLogRepositoryInterface $audit_logs;
    /**
     * Transactions, events, and HTML escaping for this workflow.
     *
     * @var BookingWorkflowPorts
     */
    private \AmeliaStay\Application\Booking\Service\BookingWorkflowPorts $workflow_ports;
    /**
     * Snapshot-based settlement math (0-day rule of the frozen policy, check-in date guard).
     *
     * @var BookingSettlementCalculator
     */
    private \AmeliaStay\Application\Booking\Service\BookingSettlementCalculator $settlements;
    /**
     * No-show fee obligation writer.
     *
     * @var BookingFeeRecorder
     */
    private \AmeliaStay\Application\Booking\Service\BookingFeeRecorder $fees;
    /**
     * Constructor.
     *
     * @param BookingRepositoryInterface         $bookings   Bookings.
     * @param BookingAuditLogRepositoryInterface $audit_logs Audit log.
     * @param BookingWorkflowPorts               $workflow_ports Transactions, hooks, escaping.
     * @param BookingSettlementCalculator        $settlements    Snapshot-based settlement math.
     * @param BookingFeeRecorder                 $fees           No-show fee obligation writer.
     */
    public function __construct(BookingRepositoryInterface $bookings, BookingAuditLogRepositoryInterface $audit_logs, \AmeliaStay\Application\Booking\Service\BookingWorkflowPorts $workflow_ports, \AmeliaStay\Application\Booking\Service\BookingSettlementCalculator $settlements, \AmeliaStay\Application\Booking\Service\BookingFeeRecorder $fees)
    {
        $this->bookings = $bookings;
        $this->audit_logs = $audit_logs;
        $this->workflow_ports = $workflow_ports;
        $this->settlements = $settlements;
        $this->fees = $fees;
    }
    /**
     * Mark a confirmed booking as no-show and record the settlement from the frozen policy.
     *
     * The fee is the frozen policy's rule that applies at 0 days before check-in.
     *
     * @param int                        $booking_id    Booking PK.
     * @param int                        $property_id   Property scope.
     * @param int                        $actor_user_id WP user id.
     * @param bool                       $waive_fee     Explicit admin fee waiver.
     * @param SettlementExpectation|null $expected      Amounts the admin last previewed; null skips the stale-amount guard.
     *
     * @return NoShowResult
     *
     * @throws BookingException On not found, scope, early date, snapshot, stale amounts (409) or persistence errors.
     * @throws FinanceException When the settlement calculation fails.
     */
    public function mark_no_show(int $booking_id, int $property_id, int $actor_user_id, bool $waive_fee = \false, ?SettlementExpectation $expected = null): NoShowResult
    {
        $this->workflow_ports->transactions->begin();
        $booking = null;
        $settlement = null;
        $fee = null;
        try {
            $booking = $this->load_booking_for_no_show($property_id, $booking_id);
            $settlement = $this->settlements->for_action($booking, SettlementAction::NoShow(), $waive_fee);
            ($nullsafeVariable1 = $expected) ? $nullsafeVariable1->assert_matches($settlement) : null;
            $stay_dates = array('check_in' => $booking->stay->check_in->format('Y-m-d'), 'check_out' => $booking->stay->check_out->format('Y-m-d'));
            $booking->mark_no_show();
            $this->bookings->save($booking);
            $this->append_no_show_audits($booking, $property_id, $actor_user_id, $settlement, $stay_dates);
            $fee = $this->fees->record($booking, $settlement, BookingObligationKind::NoShowFee(), $actor_user_id);
            $this->workflow_ports->transactions->commit();
        } catch (BookingException $e) {
            $this->workflow_ports->transactions->rollback();
            throw $e;
        } catch (FinanceException $e) {
            $this->workflow_ports->transactions->rollback();
            throw $e;
        } catch (\Throwable $e) {
            $this->workflow_ports->transactions->rollback();
            $this->workflow_ports->events->dispatch('ameliastay_booking_no_show_error', $e);
            $to_throw = new BookingException(\__('No-show update failed.', 'amelia-stay'), 'ameliastay_booking_no_show_failed', 500);
            throw $to_throw;
        }
        try {
            $this->workflow_ports->events->dispatch('ameliastay_booking_no_show', $booking, $settlement->result);
        } catch (\Throwable $e) {
            $this->workflow_ports->events->dispatch('ameliastay_booking_no_show_error', $e);
        }
        return new NoShowResult($booking, $settlement, $fee);
    }
    /**
     * Load and ownership-check a booking before no-show update.
     *
     * @param int $property_id Property scope.
     * @param int $booking_id  Booking id.
     *
     * @throws BookingException When booking is not found or out of scope.
     */
    private function load_booking_for_no_show(int $property_id, int $booking_id): Booking
    {
        $booking = $this->bookings->find_by_id_for_update($property_id, $booking_id);
        if (null === $booking) {
            $to_throw = new BookingException(\__('Booking not found.', 'amelia-stay'), 'ameliastay_booking_not_found', 404);
            throw $to_throw;
        }
        if ($booking->property_id === $property_id) {
            return $booking;
        }
        $to_throw = new BookingException(\__('Booking does not belong to this property.', 'amelia-stay'), 'ameliastay_forbidden', 403);
        throw $to_throw;
    }
    /**
     * Append no-show and no-show-charge audit rows.
     *
     * @param Booking                                 $booking       Booking aggregate.
     * @param int                                     $property_id   Property scope.
     * @param int                                     $actor_user_id Actor user id.
     * @param BookingSettlement                       $settlement    No-show settlement.
     * @param array{check_in:string,check_out:string} $stay_dates    Local stay dates.
     */
    private function append_no_show_audits(Booking $booking, int $property_id, int $actor_user_id, BookingSettlement $settlement, array $stay_dates): void
    {
        $actor_id = $actor_user_id > 0 ? $actor_user_id : null;
        $this->audit_logs->append(new BookingAuditLog((int) $booking->id, $property_id, AuditEvent::BOOKING_NO_SHOW, ActorType::admin(), $actor_id, array('check_in' => $stay_dates['check_in'], 'original_check_out' => $stay_dates['check_out'])));
        $this->audit_logs->append(new BookingAuditLog((int) $booking->id, $property_id, AuditEvent::BOOKING_NO_SHOW_CHARGE, ActorType::admin(), $actor_id, $settlement->to_array() + array('stay_date' => $stay_dates['check_in'])));
    }
}
