<?php

/**
 * When a booking's balance may be adjusted.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Payment\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Booking\DTO\CalendarBookingPaymentSummary;
use AmeliaStay\Domain\Booking\Entity\Booking;
use AmeliaStay\Domain\Booking\ValueObject\BookingStatus;
use AmeliaStay\Domain\Property\Repository\PropertyRepositoryInterface;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
use DateTimeImmutable;
use DateTimeZone;
/**
 * A balance adjustment writes off what a guest owes on a stay that cannot be
 * repriced any more: a finished stay, or the fee of a cancelled or no-show booking.
 * Upcoming and in-house bookings are repriced by editing them instead (AMST-159).
 */
final class BookingBalanceAdjustmentPolicy
{
    /**
     * @var PropertyRepositoryInterface
     * @readonly
     */
    private PropertyRepositoryInterface $properties;
    /**
     * The booking is upcoming or in house: edit it instead of adjusting the balance.
     */
    public const REASON_BOOKING_STATUS = 'booking_status';
    /**
     * Nothing is owed, so there is nothing to adjust.
     */
    public const REASON_NO_BALANCE_DUE = 'no_balance_due';
    /**
     * Constructor.
     *
     * @param PropertyRepositoryInterface $properties Property timezone.
     */
    public function __construct(PropertyRepositoryInterface $properties)
    {
        $this->properties = $properties;
    }
    /**
     * Whether the stay is over: checked out, or the departure date has passed in the property's timezone.
     *
     * @param Booking $booking Booking aggregate.
     */
    public function stay_finished(Booking $booking): bool
    {
        if (BookingStatus::CheckedOut() === $booking->status) {
            return \true;
        }
        if (!\in_array($booking->status, array(BookingStatus::Confirmed(), BookingStatus::CheckedIn()), \true)) {
            return \false;
        }
        return $this->property_today($booking) >= $booking->stay->check_out->format('Y-m-d');
    }
    /**
     * Whether the booking's obligation is final, so a write-off is the only way to lower it.
     *
     * @param Booking $booking Booking aggregate.
     */
    public function accepts_adjustment(Booking $booking): bool
    {
        return \in_array($booking->status, array(BookingStatus::Cancelled(), BookingStatus::NoShow()), \true) || $this->stay_finished($booking);
    }
    /**
     * Why the balance cannot be adjusted right now, or null when it can.
     *
     * @param Booking                       $booking Booking aggregate.
     * @param CalendarBookingPaymentSummary $summary Current payment summary.
     */
    public function unavailable_reason(Booking $booking, CalendarBookingPaymentSummary $summary): ?string
    {
        if (!$this->accepts_adjustment($booking)) {
            return self::REASON_BOOKING_STATUS;
        }
        return $summary->balance_due_cents > 0 ? null : self::REASON_NO_BALANCE_DUE;
    }
    /**
     * Today's calendar date in the property's timezone.
     *
     * @param Booking $booking Booking aggregate.
     */
    private function property_today(Booking $booking): string
    {
        $property = $this->properties->find_by_id(new EntityId($booking->property_id));
        $timezone = null !== $property ? (string) ($property->to_api_array()['timezone'] ?? 'UTC') : 'UTC';
        try {
            $zone = new DateTimeZone($timezone);
        } catch (\Exception $exception) {
            $zone = new DateTimeZone('UTC');
        }
        return (new DateTimeImmutable('now', $zone))->format('Y-m-d');
    }
}
