<?php

/**
 * Check-in / check-out transitions for admin.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Booking\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Payment\Service\CaptureInventoryGate;
use AmeliaStay\Domain\Availability\Port\ClockProviderInterface;
use AmeliaStay\Domain\Availability\Service\AvailabilityEngineInterface;
use AmeliaStay\Domain\Availability\ValueObject\AvailabilityQuery;
use AmeliaStay\Domain\Availability\ValueObject\AvailabilityQueryContext;
use AmeliaStay\Domain\Booking\Entity\Booking;
use AmeliaStay\Domain\Booking\Repository\BookingAuditLogRepositoryInterface;
use AmeliaStay\Domain\Booking\Repository\BookingRepositoryInterface;
use AmeliaStay\Domain\Booking\ValueObject\ActorType;
use AmeliaStay\Domain\Booking\ValueObject\AuditEvent;
use AmeliaStay\Domain\Booking\ValueObject\BookingAuditLog;
use AmeliaStay\Domain\Exception\BookingException;
use AmeliaStay\Domain\Shared\Port\EventDispatcherInterface;
use AmeliaStay\Domain\Shared\Port\TransactionManagerInterface;
use DateTimeImmutable;
use DateTimeZone;
/**
 * Lightweight status transitions with audit + hooks.
 */
class BookingStatusTransitionService
{
    /**
     * @var ConfirmationRoomAutoAssigner|null
     */
    private ?\AmeliaStay\Application\Booking\Service\ConfirmationRoomAutoAssigner $room_assigner = null;
    /**
     * @var CaptureInventoryGate|null
     */
    private ?CaptureInventoryGate $confirmation_gate = null;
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
     * Database transaction boundaries.
     *
     * @var TransactionManagerInterface
     */
    private TransactionManagerInterface $transactions;
    /**
     * Integration events (WordPress actions in production).
     *
     * @var EventDispatcherInterface
     */
    private EventDispatcherInterface $events;
    /**
     * Transactional inventory checks.
     *
     * @var AvailabilityEngineInterface
     */
    private AvailabilityEngineInterface $availability;
    /**
     * Current UTC instant.
     *
     * @var ClockProviderInterface
     */
    private ClockProviderInterface $clock;
    /**
     * Backend-owned action policy.
     *
     * @var BookingTransitionCapabilitiesService
     */
    private \AmeliaStay\Application\Booking\Service\BookingTransitionCapabilitiesService $transition_capabilities;
    /**
     * Constructor.
     *
     * @param BookingRepositoryInterface           $bookings     Bookings.
     * @param BookingAuditLogRepositoryInterface   $audit_logs   Audit log.
     * @param TransactionManagerInterface          $transactions DB transactions.
     * @param EventDispatcherInterface             $events       Side-effect hooks.
     * @param AvailabilityEngineInterface          $availability Transactional inventory checks.
     * @param ClockProviderInterface               $clock        Current UTC instant.
     * @param BookingTransitionCapabilitiesService $transition_capabilities Lifecycle action policy.
     * @param ConfirmationRoomAutoAssigner|null    $room_assigner Confirmation assignment.
     * @param CaptureInventoryGate|null            $confirmation_gate Type-lock-first confirmation guard.
     */
    public function __construct(BookingRepositoryInterface $bookings, BookingAuditLogRepositoryInterface $audit_logs, TransactionManagerInterface $transactions, EventDispatcherInterface $events, AvailabilityEngineInterface $availability, ClockProviderInterface $clock, \AmeliaStay\Application\Booking\Service\BookingTransitionCapabilitiesService $transition_capabilities, ?\AmeliaStay\Application\Booking\Service\ConfirmationRoomAutoAssigner $room_assigner = null, ?CaptureInventoryGate $confirmation_gate = null)
    {
        $this->room_assigner = $room_assigner;
        $this->confirmation_gate = $confirmation_gate;
        $this->bookings = $bookings;
        $this->audit_logs = $audit_logs;
        $this->transactions = $transactions;
        $this->events = $events;
        $this->availability = $availability;
        $this->clock = $clock;
        $this->transition_capabilities = $transition_capabilities;
    }
    /**
     * Confirm guest arrival (confirmed → checked_in).
     *
     * @param int  $booking_id    Booking PK.
     * @param int  $property_id   Property scope.
     * @param int  $actor_user_id WP user id.
     * @param bool $warnings_confirmed Whether staff accepted warning-only conditions.
     *
     * @return Booking
     */
    public function check_in(int $booking_id, int $property_id, int $actor_user_id, bool $warnings_confirmed = \false): Booking
    {
        // Hydration reads booking items, so even the row-locked read must follow the room lock.
        $candidate = $this->bookings->find_by_id($booking_id);
        return $this->run_transition($booking_id, $property_id, $actor_user_id, static function (Booking $b): void {
            $b->check_in();
        }, AuditEvent::BOOKING_CHECKED_IN, 'actual_checkin_time', 'ameliastay_booking_checked_in', function (Booking $booking) use ($warnings_confirmed): void {
            $this->transition_capabilities->assert_action_allowed($booking, \AmeliaStay\Application\Booking\Service\BookingTransitionCapabilitiesService::ACTION_CHECK_IN, $warnings_confirmed);
        }, $candidate);
    }
    /**
     * Confirm an active tentative hold.
     *
     * @param int $booking_id    Booking PK.
     * @param int $property_id   Property scope.
     * @param int $actor_user_id WP user id.
     *
     * @return Booking
     */
    public function confirm(int $booking_id, int $property_id, int $actor_user_id): Booking
    {
        // Hydration reads booking items, so even the row-locked read must follow the type lock.
        $candidate = null !== $this->confirmation_gate ? $this->bookings->find_by_id($booking_id) : null;
        return $this->run_transition($booking_id, $property_id, $actor_user_id, static function (Booking $booking): void {
            $booking->confirm();
        }, AuditEvent::BOOKING_CONFIRMED, 'confirmed_time', 'ameliastay_booking_confirmed', function (Booking $booking): void {
            $this->transition_capabilities->assert_action_allowed($booking, \AmeliaStay\Application\Booking\Service\BookingTransitionCapabilitiesService::ACTION_CONFIRM, \false);
            $this->assert_tentative_confirmation_is_available($booking);
        }, $candidate);
    }
    /**
     * Record departure (checked_in → checked_out).
     *
     * @param int  $booking_id    Booking PK.
     * @param int  $property_id   Property scope.
     * @param int  $actor_user_id WP user id.
     * @param bool $warnings_confirmed Whether staff accepted warning-only conditions.
     *
     * @return Booking
     */
    public function check_out(int $booking_id, int $property_id, int $actor_user_id, bool $warnings_confirmed = \false): Booking
    {
        return $this->run_transition($booking_id, $property_id, $actor_user_id, static function (Booking $b): void {
            $b->check_out();
        }, AuditEvent::BOOKING_CHECKED_OUT, 'actual_checkout_time', 'ameliastay_booking_checked_out', function (Booking $booking) use ($warnings_confirmed): void {
            $this->transition_capabilities->assert_action_allowed($booking, \AmeliaStay\Application\Booking\Service\BookingTransitionCapabilitiesService::ACTION_CHECK_OUT, $warnings_confirmed);
        });
    }
    /**
     * Run a guarded status change inside a DB transaction.
     *
     * @param int                          $booking_id       Booking PK.
     * @param int                          $property_id      Property scope.
     * @param int                          $actor_user_id    WP user id.
     * @param callable(Booking): void      $transition       Domain mutator.
     * @param string                       $audit_event      Audit event constant.
     * @param string                       $time_payload_key Payload key for ISO8601 timestamp.
     * @param string                       $hook             WordPress action name.
     * @param callable(Booking): void|null $guard       Optional pre-transition invariant.
     * @param Booking|null                 $candidate   Booking read before the transaction, to choose the type or room locked first.
     *
     * @return Booking
     *
     * @throws BookingException On validation or persistence errors.
     */
    private function run_transition(int $booking_id, int $property_id, int $actor_user_id, callable $transition, string $audit_event, string $time_payload_key, string $hook, ?callable $guard = null, ?Booking $candidate = null): Booking
    {
        $this->transactions->begin();
        $booking = null;
        try {
            $booking = $this->lock_transition_booking($booking_id, $property_id, $audit_event, $candidate);
            if (null !== $guard) {
                $guard($booking);
            }
            $transition($booking);
            $this->bookings->save($booking);
            $utc = new DateTimeZone('UTC');
            $now = (new DateTimeImmutable('now', $utc))->format('Y-m-d\TH:i:s\Z');
            $this->audit_logs->append(new BookingAuditLog((int) $booking->id, $property_id, $audit_event, ActorType::admin(), $actor_user_id > 0 ? $actor_user_id : null, array($time_payload_key => $now)));
            if (AuditEvent::BOOKING_CONFIRMED === $audit_event) {
                ($nullsafeVariable1 = $this->room_assigner) ? $nullsafeVariable1->assign_if_enabled($booking) : null;
            }
            $this->transactions->commit();
        } catch (BookingException $e) {
            $this->transactions->rollback();
            throw $e;
        } catch (\Throwable $e) {
            $this->transactions->rollback();
            $this->events->dispatch('ameliastay_booking_transition_error', $e);
            $to_throw = new BookingException(\__('Status transition failed.', 'amelia-stay'), 'ameliastay_booking_transition_failed', 500);
            throw $to_throw;
        }
        try {
            $this->events->dispatch($hook, $booking);
        } catch (\Throwable $e) {
            $this->events->dispatch('ameliastay_booking_transition_error', $e);
        }
        return $booking;
    }
    /**
     * Lock what a transition checks before hydration can establish a consistent snapshot.
     *
     * Confirmation locks the inventory of the booking's type and check-in locks its room, both
     * before the booking row, the order the other writers of that inventory use. Check-out keeps
     * the booking-row lock alone.
     *
     * @param int          $booking_id Booking identifier.
     * @param int          $property_id Property scope.
     * @param string       $audit_event Transition event.
     * @param Booking|null $candidate Booking read outside the transaction.
     * @return Booking
     * @throws BookingException When the booking does not exist in this property, or moved to another room before check-in locked it.
     * @throws \RuntimeException When the locked booking moved to another type, or its room is missing or inactive.
     */
    private function lock_transition_booking(int $booking_id, int $property_id, string $audit_event, ?Booking $candidate): Booking
    {
        $gate = AuditEvent::BOOKING_CONFIRMED === $audit_event ? $this->confirmation_gate : null;
        ($nullsafeVariable2 = $gate) ? $nullsafeVariable2->lock_for($candidate) : null;
        $room_locks = AuditEvent::BOOKING_CHECKED_IN === $audit_event ? $this->transition_capabilities->lock_check_in_room($property_id, $candidate) : null;
        $booking = $this->bookings->find_by_id_for_update($property_id, $booking_id);
        if (null === $booking) {
            throw new BookingException('Booking not found.', 'ameliastay_booking_not_found', 404);
        }
        if (null !== $gate && $gate->awaits_confirmation($booking) && !$gate->locked_type_of($candidate, $booking)) {
            throw new \RuntimeException('The accommodation type changed before confirmation could lock it.');
        }
        if (null !== $room_locks) {
            \AmeliaStay\Application\Booking\Service\CheckInRoomLock::assert_covers($room_locks, $booking);
        }
        return $booking;
    }
    /**
     * Reject expired tentative holds and atomically recheck their inventory.
     *
     * The current hold is excluded from booked counts because confirming it does
     * not consume an additional unit. Transactional availability locks the
     * accommodation-type inventory before the final nightly check.
     *
     * @param Booking $booking Locked booking aggregate.
     *
     * @throws BookingException When the hold expired or inventory was taken.
     */
    private function assert_tentative_confirmation_is_available(Booking $booking): void
    {
        if ('tentative' !== $booking->status->value()) {
            return;
        }
        $expires_at = $booking->calendar->hold_expires_at;
        if (null !== $expires_at && $expires_at <= $this->clock->now()) {
            throw new BookingException(\esc_html__('This hold has expired.', 'amelia-stay'), 'ameliastay_booking_hold_expired', 409);
        }
        $result = $this->availability->check_single(new AvailabilityQuery($booking->property_id, $booking->accommodation_type_id, (int) ($booking->rate_plan_id ?? 0), $booking->stay->check_in, $booking->stay->check_out, $booking->stay->adults, $booking->stay->children, new AvailabilityQueryContext(\true, (int) $booking->id, \true, \true)));
        if ($result->is_available()) {
            return;
        }
        throw new BookingException(\esc_html__('The requested stay is no longer available.', 'amelia-stay'), 'ameliastay_booking_unavailable', 409, array('reason' => \esc_html((string) $result->unavailable_reason())));
    }
}
