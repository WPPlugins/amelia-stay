<?php

/**
 * Backend-owned booking lifecycle action capabilities.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Booking\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Accommodation\Repository\AccommodationRepositoryInterface;
use AmeliaStay\Domain\Accommodation\Repository\AccommodationServicePeriodRepositoryInterface;
use AmeliaStay\Domain\Accommodation\ValueObject\ServiceStatus;
use AmeliaStay\Domain\Availability\Port\ClockProviderInterface;
use AmeliaStay\Domain\Booking\Entity\Booking;
use AmeliaStay\Domain\Booking\ValueObject\BookingStatus;
use AmeliaStay\Domain\Exception\BookingException;
use AmeliaStay\Domain\Payment\Repository\PaymentRepositoryInterface;
use AmeliaStay\Domain\Property\Repository\PropertyRepositoryInterface;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
use DateTimeZone;
/**
 * Calculates and enforces the actions currently available for one booking.
 */
final class BookingTransitionCapabilitiesService
{
    /**
     * @var AccommodationRepositoryInterface
     */
    private AccommodationRepositoryInterface $accommodations;
    /**
     * @var AccommodationServicePeriodRepositoryInterface
     */
    private AccommodationServicePeriodRepositoryInterface $service_periods;
    /**
     * @var PaymentRepositoryInterface
     */
    private PaymentRepositoryInterface $payments;
    /**
     * @var PropertyRepositoryInterface
     */
    private PropertyRepositoryInterface $properties;
    /**
     * @var ClockProviderInterface
     */
    private ClockProviderInterface $clock;
    public const ACTION_CONFIRM = 'confirm';
    public const ACTION_CHECK_IN = 'check_in';
    public const ACTION_CHECK_OUT = 'check_out';
    public const ACTION_CANCEL = 'cancel';
    public const ACTION_NO_SHOW = 'no_show';
    /**
     * Constructor.
     *
     * @param AccommodationRepositoryInterface              $accommodations Physical rooms.
     * @param AccommodationServicePeriodRepositoryInterface $service_periods OOO/OOS periods.
     * @param PaymentRepositoryInterface                    $payments Payment totals.
     * @param PropertyRepositoryInterface                   $properties Property timezone.
     * @param ClockProviderInterface                        $clock Current UTC instant.
     */
    public function __construct(AccommodationRepositoryInterface $accommodations, AccommodationServicePeriodRepositoryInterface $service_periods, PaymentRepositoryInterface $payments, PropertyRepositoryInterface $properties, ClockProviderInterface $clock)
    {
        $this->accommodations = $accommodations;
        $this->service_periods = $service_periods;
        $this->payments = $payments;
        $this->properties = $properties;
        $this->clock = $clock;
    }
    /**
     * Return the typed lifecycle capability contract for a booking.
     *
     * @param Booking $booking Booking aggregate.
     *
     * @return array<string,array{
     *     available:bool,
     *     requires_confirmation:bool,
     *     unavailable_reason:?string,
     *     warnings:array<int,string>,
     *     available_from:?string,
     *     balance_due_cents:int
     * }>
     */
    public function for_booking(Booking $booking): array
    {
        return array(self::ACTION_CONFIRM => $this->confirm_capability($booking), self::ACTION_CHECK_IN => $this->check_in_capability($booking), self::ACTION_CHECK_OUT => $this->check_out_capability($booking), self::ACTION_CANCEL => $this->status_transition_capability($booking, BookingStatus::cancelled()), self::ACTION_NO_SHOW => $this->no_show_capability($booking));
    }
    /**
     * Determine whether staff can cancel the booking from its current status.
     *
     * @param Booking       $booking Booking aggregate.
     * @param BookingStatus $target Target lifecycle status.
     *
     * @return array{available:bool,requires_confirmation:bool,unavailable_reason:?string,warnings:array<int,string>,available_from:?string,balance_due_cents:int}
     */
    private function status_transition_capability(Booking $booking, BookingStatus $target): array
    {
        return $booking->status->can_transition_to($target) ? $this->available() : $this->unavailable('invalid_status');
    }
    /**
     * Determine whether a confirmed arrival can be marked as no-show.
     *
     * @param Booking $booking Booking aggregate.
     *
     * @return array{available:bool,requires_confirmation:bool,unavailable_reason:?string,warnings:array<int,string>,available_from:?string,balance_due_cents:int}
     */
    private function no_show_capability(Booking $booking): array
    {
        $capability = $this->status_transition_capability($booking, BookingStatus::no_show());
        if (!$capability['available']) {
            return $capability;
        }
        $check_in = $booking->stay->check_in->format('Y-m-d');
        if ($this->property_today($booking) < $check_in) {
            return $this->unavailable('no_show_before_arrival', $check_in);
        }
        return $this->available();
    }
    /**
     * Lock the room a check-in will use; call it right after `begin()`, before the booking is read.
     *
     * Check it with `CheckInRoomLock::assert_covers()` once the booking row is locked.
     *
     * @param int          $property_id Property scope.
     * @param Booking|null $candidate   Booking read before the transaction; null when it was not found.
     */
    public function lock_check_in_room(int $property_id, ?Booking $candidate): \AmeliaStay\Application\Booking\Service\RoomLocks
    {
        return \AmeliaStay\Application\Booking\Service\CheckInRoomLock::acquire($this->service_periods, $property_id, $candidate);
    }
    /**
     * Enforce the same capability used by the admin UI.
     *
     * A check-in's room must already be locked through `lock_check_in_room()`.
     *
     * @param Booking $booking Booking aggregate locked by the caller.
     * @param string  $action Action key.
     * @param bool    $warnings_confirmed Whether staff explicitly accepted warnings.
     *
     * @throws BookingException When the action is unavailable or confirmation is missing.
     */
    public function assert_action_allowed(Booking $booking, string $action, bool $warnings_confirmed): void
    {
        $capabilities = $this->for_booking($booking);
        $capability = $capabilities[$action] ?? $this->unavailable('invalid_status');
        if (!$capability['available']) {
            $exception = $this->unavailable_exception((string) $capability['unavailable_reason']);
            throw $exception;
        }
        if ($capability['requires_confirmation'] && !$warnings_confirmed) {
            $exception = $this->exception_with_data('Review and confirm the booking warnings before continuing.', 'ameliastay_booking_transition_confirmation_required', 409, array('warnings' => $capability['warnings'], 'balance_due_cents' => $capability['balance_due_cents']));
            throw $exception;
        }
    }
    /**
     * Determine whether an active tentative booking can be confirmed.
     *
     * @param Booking $booking Booking aggregate.
     *
     * @return array{available:bool,requires_confirmation:bool,unavailable_reason:?string,warnings:array<int,string>,available_from:?string,balance_due_cents:int}
     */
    private function confirm_capability(Booking $booking): array
    {
        if ('tentative' !== $booking->status->value()) {
            return $this->unavailable('invalid_status');
        }
        $expires_at = $booking->calendar->hold_expires_at;
        if (null !== $expires_at && $expires_at <= $this->clock->now()) {
            return $this->unavailable('hold_expired');
        }
        return $this->available();
    }
    /**
     * Determine whether the guest can be checked in.
     *
     * @param Booking $booking Booking aggregate.
     *
     * @return array{available:bool,requires_confirmation:bool,unavailable_reason:?string,warnings:array<int,string>,available_from:?string,balance_due_cents:int}
     */
    private function check_in_capability(Booking $booking): array
    {
        if ('confirmed' !== $booking->status->value()) {
            return $this->unavailable('invalid_status');
        }
        $date_unavailability = $this->check_in_date_unavailability($booking);
        if (null !== $date_unavailability) {
            return $date_unavailability;
        }
        $room_context = $this->check_in_room_context($booking);
        if (null !== $room_context['unavailable']) {
            return $room_context['unavailable'];
        }
        $accommodation_id = (int) $booking->calendar->accommodation_id;
        if ($this->has_service_status($booking, $accommodation_id, ServiceStatus::OutOfOrder())) {
            return $this->unavailable('room_out_of_order');
        }
        $balance_due = $this->balance_due_cents($booking);
        $warnings = $this->check_in_warnings($booking, $accommodation_id, $room_context['room'], $balance_due);
        return $this->available($warnings, $balance_due);
    }
    /**
     * Return date-based check-in unavailability, if any.
     *
     * @param Booking $booking Booking aggregate.
     *
     * @return array{available:bool,requires_confirmation:bool,unavailable_reason:?string,warnings:array<int,string>,available_from:?string,balance_due_cents:int}|null
     */
    private function check_in_date_unavailability(Booking $booking): ?array
    {
        $today = $this->property_today($booking);
        $check_in = $booking->stay->check_in->format('Y-m-d');
        $check_out = $booking->stay->check_out->format('Y-m-d');
        if ($today < $check_in) {
            return $this->unavailable('before_arrival', $check_in);
        }
        if ($today >= $check_out) {
            return $this->unavailable('stay_ended');
        }
        return null;
    }
    /**
     * Resolve and validate the assigned room used for check-in.
     *
     * @param Booking $booking Booking aggregate.
     *
     * @return array{
     *     room:array<string,mixed>,
     *     unavailable:array{available:bool,requires_confirmation:bool,unavailable_reason:?string,warnings:array<int,string>,available_from:?string,balance_due_cents:int}|null
     * }
     */
    private function check_in_room_context(Booking $booking): array
    {
        $accommodation_id = $booking->calendar->accommodation_id;
        if (null === $accommodation_id) {
            return array('room' => array(), 'unavailable' => $this->unavailable('unassigned_room'));
        }
        $accommodation = $this->accommodations->find_by_id(new EntityId($accommodation_id));
        $room = null !== $accommodation ? $accommodation->to_api_array() : array();
        if (!$this->room_matches_booking($booking, $room)) {
            return array('room' => array(), 'unavailable' => $this->unavailable('invalid_room'));
        }
        return array('room' => $room, 'unavailable' => null);
    }
    /**
     * Check that a serialized room belongs to the booking inventory.
     *
     * @param Booking             $booking Booking aggregate.
     * @param array<string,mixed> $room Serialized room.
     */
    private function room_matches_booking(Booking $booking, array $room): bool
    {
        return array() !== $room && (int) ($room['property_id'] ?? 0) === $booking->property_id && (int) ($room['accommodation_type_id'] ?? 0) === $booking->accommodation_type_id;
    }
    /**
     * Build the staff-facing warnings for an otherwise valid check-in.
     *
     * @param Booking             $booking Booking aggregate.
     * @param int                 $accommodation_id Assigned room ID.
     * @param array<string,mixed> $room Serialized room.
     * @param int                 $balance_due Outstanding booking balance.
     *
     * @return string[]
     */
    private function check_in_warnings(Booking $booking, int $accommodation_id, array $room, int $balance_due): array
    {
        $warnings = array();
        if ('dirty' === (string) ($room['housekeeping_status'] ?? '')) {
            $warnings[] = 'room_dirty';
        }
        if ($this->has_service_status($booking, $accommodation_id, ServiceStatus::OutOfService())) {
            $warnings[] = 'room_out_of_service';
        }
        if ($balance_due > 0) {
            $warnings[] = 'outstanding_balance';
        }
        return $warnings;
    }
    /**
     * Check whether the assigned room has a service condition during the stay.
     *
     * @param Booking       $booking Booking aggregate.
     * @param int           $accommodation_id Assigned room ID.
     * @param ServiceStatus $status Service status.
     */
    private function has_service_status(Booking $booking, int $accommodation_id, ServiceStatus $status): bool
    {
        return $this->service_periods->has_status_for_range($booking->property_id, $accommodation_id, $status, $booking->stay->check_in, $booking->stay->check_out);
    }
    /**
     * Determine whether the guest can be checked out.
     *
     * @param Booking $booking Booking aggregate.
     *
     * @return array{available:bool,requires_confirmation:bool,unavailable_reason:?string,warnings:array<int,string>,available_from:?string,balance_due_cents:int}
     */
    private function check_out_capability(Booking $booking): array
    {
        if ('checked_in' !== $booking->status->value()) {
            return $this->unavailable('invalid_status');
        }
        $warnings = array();
        if ($this->property_today($booking) < $booking->stay->check_out->format('Y-m-d')) {
            $warnings[] = 'early_checkout';
        }
        $balance_due = $this->balance_due_cents($booking);
        if ($balance_due > 0) {
            $warnings[] = 'outstanding_balance';
        }
        return $this->available($warnings, $balance_due);
    }
    /**
     * Build an available action response.
     *
     * @param string[] $warnings Warning codes.
     * @param int      $balance_due_cents Current outstanding balance.
     *
     * @return array{available:bool,requires_confirmation:bool,unavailable_reason:?string,warnings:array<int,string>,available_from:?string,balance_due_cents:int}
     */
    private function available(array $warnings = array(), int $balance_due_cents = 0): array
    {
        return array('available' => \true, 'requires_confirmation' => array() !== $warnings, 'unavailable_reason' => null, 'warnings' => $warnings, 'available_from' => null, 'balance_due_cents' => $balance_due_cents);
    }
    /**
     * Build an unavailable action response.
     *
     * @param string      $reason Unavailable reason code.
     * @param string|null $available_from First date on which the action may be available.
     *
     * @return array{available:bool,requires_confirmation:bool,unavailable_reason:?string,warnings:array<int,string>,available_from:?string,balance_due_cents:int}
     */
    private function unavailable(string $reason, ?string $available_from = null): array
    {
        return array('available' => \false, 'requires_confirmation' => \false, 'unavailable_reason' => $reason, 'warnings' => array(), 'available_from' => $available_from, 'balance_due_cents' => 0);
    }
    /**
     * Resolve the current hotel date.
     *
     * @param Booking $booking Booking aggregate.
     */
    private function property_today(Booking $booking): string
    {
        $property = $this->properties->find_by_id(new EntityId($booking->property_id));
        $timezone = null !== $property ? (string) ($property->to_api_array()['timezone'] ?? 'UTC') : 'UTC';
        try {
            $zone = new DateTimeZone($timezone);
        } catch (\Throwable $exception) {
            $zone = new DateTimeZone('UTC');
        }
        return $this->clock->now()->setTimezone($zone)->format('Y-m-d');
    }
    /**
     * Calculate the current net outstanding amount.
     *
     * @param Booking $booking Booking aggregate.
     */
    private function balance_due_cents(Booking $booking): int
    {
        $summary = $this->payments->summarize_for_booking($booking->property_id, (int) $booking->id);
        $net = \max(0, $summary->paid_amount_cents - $summary->refunded_amount_cents);
        return \max(0, $booking->financials->get_total_amount_cents() - $net);
    }
    /**
     * Map a capability reason to a stable REST error.
     *
     * @param string $reason Unavailable reason code.
     */
    private function unavailable_exception(string $reason): BookingException
    {
        switch ($reason) {
            case 'hold_expired':
                return new BookingException('This hold has expired.', 'ameliastay_booking_hold_expired', 409);
            case 'before_arrival':
                return new BookingException('Check-in is not available before the arrival date.', 'ameliastay_booking_check_in_too_early', 409);
            case 'no_show_before_arrival':
                return new BookingException('A booking cannot be marked as a no-show before the arrival date.', 'ameliastay_booking_no_show_too_early', 409);
            case 'stay_ended':
                return new BookingException('This stay has already reached its departure date.', 'ameliastay_booking_stay_ended', 409);
            case 'unassigned_room':
                return new BookingException('Assign a room before check-in.', 'ameliastay_booking_room_required', 409);
            case 'invalid_room':
                return new BookingException('The assigned room is no longer valid.', 'ameliastay_booking_invalid_accommodation', 409);
            case 'room_out_of_order':
                return new BookingException('The assigned room is out of order.', 'ameliastay_booking_accommodation_out_of_order', 409);
            default:
                return new BookingException('This action is not available for the booking status.', 'ameliastay_booking_invalid_transition', 422);
        }
    }
    /**
     * Build an application exception carrying structured boundary context.
     *
     * @param string              $message Message key text.
     * @param string              $code    Machine-readable code.
     * @param int                 $status  HTTP status.
     * @param array<string,mixed> $data    Structured context.
     */
    private function exception_with_data(string $message, string $code, int $status, array $data): BookingException
    {
        return new BookingException($message, $code, $status, $data);
    }
}
