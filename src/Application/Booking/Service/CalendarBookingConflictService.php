<?php

/**
 * Calendar booking conflict projection.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Booking\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Accommodation\Entity\AccommodationServicePeriod;
use AmeliaStay\Domain\Accommodation\Repository\AccommodationServicePeriodRepositoryInterface;
use AmeliaStay\Domain\Accommodation\ValueObject\ServicePeriodReason;
use AmeliaStay\Domain\Accommodation\ValueObject\ServiceStatus;
use AmeliaStay\Domain\Booking\Entity\Booking;
use AmeliaStay\Domain\Booking\Repository\BookingRepositoryInterface;
use AmeliaStay\Domain\Booking\ValueObject\BookingStatus;
use AmeliaStay\Domain\Guest\Repository\GuestRepositoryInterface;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
/**
 * Builds a property-scoped conflict read model for the booking drawer.
 */
final class CalendarBookingConflictService
{
    /**
     * @var BookingRepositoryInterface
     * @readonly
     */
    private BookingRepositoryInterface $bookings;
    /**
     * @var AccommodationServicePeriodRepositoryInterface
     * @readonly
     */
    private AccommodationServicePeriodRepositoryInterface $periods;
    /**
     * @var GuestRepositoryInterface
     * @readonly
     */
    private GuestRepositoryInterface $guests;
    /**
     * Constructor.
     *
     * @param BookingRepositoryInterface                    $bookings Booking reads.
     * @param AccommodationServicePeriodRepositoryInterface $periods OOO/OOS reads.
     * @param GuestRepositoryInterface                      $guests Guest identity reads.
     */
    public function __construct(BookingRepositoryInterface $bookings, AccommodationServicePeriodRepositoryInterface $periods, GuestRepositoryInterface $guests)
    {
        $this->bookings = $bookings;
        $this->periods = $periods;
        $this->guests = $guests;
    }
    /**
     * Return active conflicts affecting one assigned booking.
     *
     * @param Booking $booking Booking aggregate.
     *
     * @return array<int, array<string, mixed>>
     */
    public function for_booking(Booking $booking): array
    {
        $accommodation_id = $booking->calendar->accommodation_id;
        if (null === $accommodation_id) {
            return array();
        }
        $conflicts = $this->service_period_conflicts($booking, $accommodation_id);
        foreach ($this->bookings->find_assigned_overlaps($booking->property_id, $accommodation_id, $booking->stay->check_in, $booking->stay->check_out, $booking->id) as $overlapping) {
            $conflicts[] = $this->booking_conflict($booking, $overlapping, $accommodation_id);
        }
        return $conflicts;
    }
    /**
     * Project conflicting out-of-order periods.
     *
     * @param Booking $booking          Current booking.
     * @param int     $accommodation_id Assigned room identifier.
     *
     * @return array<int, array<string, mixed>>
     */
    private function service_period_conflicts(Booking $booking, int $accommodation_id): array
    {
        $conflicts = array();
        foreach ($this->periods->find_for_range($booking->property_id, $booking->stay->check_in, $booking->stay->check_out) as $period) {
            if (!$this->is_conflicting_period($period, $accommodation_id)) {
                continue;
            }
            $conflicts[] = $this->service_period_conflict($booking, $period, $accommodation_id);
        }
        return $conflicts;
    }
    /**
     * Determine whether a period blocks the booking's assigned room.
     *
     * @param AccommodationServicePeriod $period           Candidate period.
     * @param int                        $accommodation_id Assigned room identifier.
     */
    private function is_conflicting_period(AccommodationServicePeriod $period, int $accommodation_id): bool
    {
        return $period->accommodation_id === $accommodation_id && ServiceStatus::OutOfOrder() === $period->service_status;
    }
    /**
     * Project one booking-to-service-period collision.
     *
     * @param Booking                    $booking          Current booking.
     * @param AccommodationServicePeriod $period           Conflicting period.
     * @param int                        $accommodation_id Shared room identifier.
     *
     * @return array<string, mixed>
     */
    private function service_period_conflict(Booking $booking, AccommodationServicePeriod $period, int $accommodation_id): array
    {
        $resolution = $this->service_period_resolution($booking, $period);
        return array('kind' => 'service_period', 'accommodation_id' => $accommodation_id, 'overlap_start' => $this->later_date($period->start_date, $booking->stay->check_in), 'overlap_end' => $this->service_period_overlap_end($period, $booking), 'resolution' => $resolution, 'resolution_reason' => 'none' === $resolution ? 'current_booking_checked_in' : null, 'service_period' => $this->service_period_read_model($period));
    }
    /**
     * Choose the safe resolution exposed by the drawer.
     *
     * @param Booking                    $booking Current booking.
     * @param AccommodationServicePeriod $period  Conflicting period.
     */
    private function service_period_resolution(Booking $booking, AccommodationServicePeriod $period): string
    {
        if (BookingStatus::CheckedIn() === $booking->status) {
            return 'none';
        }
        return ServicePeriodReason::OwnerBlock() === $period->reason ? 'edit_booking' : 'change_to_out_of_service';
    }
    /**
     * Return the exclusive end of the actual overlap.
     *
     * @param AccommodationServicePeriod $period  Conflicting period.
     * @param Booking                    $booking Current booking.
     */
    private function service_period_overlap_end(AccommodationServicePeriod $period, Booking $booking): string
    {
        if (null === $period->end_date || $period->end_date > $booking->stay->check_out) {
            return $booking->stay->check_out->format('Y-m-d');
        }
        return $period->end_date->format('Y-m-d');
    }
    /**
     * Return the later of two inclusive dates as an ISO hotel date.
     *
     * @param \DateTimeImmutable $first  First date.
     * @param \DateTimeImmutable $second Second date.
     */
    private function later_date(\DateTimeImmutable $first, \DateTimeImmutable $second): string
    {
        return ($first > $second ? $first : $second)->format('Y-m-d');
    }
    /**
     * Serialize the service period counterpart.
     *
     * @param AccommodationServicePeriod $period Service period.
     *
     * @return array<string, mixed>
     */
    private function service_period_read_model(AccommodationServicePeriod $period): array
    {
        return array('id' => (int) $period->id, 'service_status' => $period->service_status->value, 'reason' => $period->reason->value, 'notes' => $period->notes, 'start_date' => $period->start_date->format('Y-m-d'), 'end_date' => null !== $period->end_date ? $period->end_date->format('Y-m-d') : null);
    }
    /**
     * Project one booking-to-booking collision.
     *
     * @param Booking $booking          Current booking.
     * @param Booking $overlapping      Overlapping booking.
     * @param int     $accommodation_id Shared room identifier.
     *
     * @return array<string, mixed>
     */
    private function booking_conflict(Booking $booking, Booking $overlapping, int $accommodation_id): array
    {
        $overlap_start = $overlapping->stay->check_in > $booking->stay->check_in ? $overlapping->stay->check_in : $booking->stay->check_in;
        $overlap_end = $overlapping->stay->check_out < $booking->stay->check_out ? $overlapping->stay->check_out : $booking->stay->check_out;
        $checked_in = BookingStatus::CheckedIn() === $booking->status || BookingStatus::CheckedIn() === $overlapping->status;
        $guest = $this->guests->find_by_id(new EntityId($overlapping->guest_id));
        return array('kind' => 'booking', 'accommodation_id' => $accommodation_id, 'overlap_start' => $overlap_start->format('Y-m-d'), 'overlap_end' => $overlap_end->format('Y-m-d'), 'resolution' => $checked_in ? 'none' : 'edit_booking', 'resolution_reason' => $checked_in ? 'overlapping_booking_checked_in' : null, 'booking' => array('id' => (int) $overlapping->id, 'booking_number' => $overlapping->booking_number, 'guest_name' => null !== $guest ? $guest->get_name()->get_full_name() : $overlapping->booking_number, 'status' => $overlapping->status->value, 'check_in' => $overlapping->stay->check_in->format('Y-m-d'), 'check_out' => $overlapping->stay->check_out->format('Y-m-d')));
    }
}
