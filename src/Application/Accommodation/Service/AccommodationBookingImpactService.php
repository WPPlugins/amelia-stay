<?php

/**
 * Bookings that depend on a physical accommodation.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Accommodation\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Accommodation\Repository\AccommodationBookingCountRepositoryInterface;
use AmeliaStay\Domain\Availability\Port\ClockProviderInterface;
use AmeliaStay\Domain\Booking\Entity\Booking;
use AmeliaStay\Domain\Booking\Repository\BookingRepositoryInterface;
use AmeliaStay\Domain\Booking\ValueObject\BookingStatus;
use AmeliaStay\Domain\Property\Repository\PropertyRepositoryInterface;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
use DateTimeImmutable;
use DateTimeZone;
use Throwable;
/**
 * Reports in-house and upcoming bookings assigned to accommodations.
 */
final class AccommodationBookingImpactService
{
    /**
     * @var BookingRepositoryInterface
     */
    private BookingRepositoryInterface $bookings;
    /**
     * @var AccommodationBookingCountRepositoryInterface
     */
    private AccommodationBookingCountRepositoryInterface $counts;
    /**
     * @var PropertyRepositoryInterface
     */
    private PropertyRepositoryInterface $properties;
    /**
     * @var ClockProviderInterface
     */
    private ClockProviderInterface $clock;
    /**
     * Last date used as an open-ended stay boundary.
     */
    private const OPEN_END_DATE = '9999-12-31';
    /**
     * Constructor.
     *
     * @param BookingRepositoryInterface                   $bookings   Booking repository.
     * @param AccommodationBookingCountRepositoryInterface $counts     Assigned booking counts.
     * @param PropertyRepositoryInterface                  $properties Property repository.
     * @param ClockProviderInterface                       $clock      Clock.
     */
    public function __construct(BookingRepositoryInterface $bookings, AccommodationBookingCountRepositoryInterface $counts, PropertyRepositoryInterface $properties, ClockProviderInterface $clock)
    {
        $this->bookings = $bookings;
        $this->counts = $counts;
        $this->properties = $properties;
        $this->clock = $clock;
    }
    /**
     * Count bookings that still need each accommodation, keyed by accommodation id.
     *
     * @param int $property_id Property scope.
     *
     * @return array<int, int>
     */
    public function upcoming_counts(int $property_id): array
    {
        return $this->counts->count_assigned_after($property_id, $this->local_today($property_id));
    }
    /**
     * In-house and upcoming bookings assigned to one accommodation.
     *
     * A checked-in guest departing today is still in-house, so the lookup starts a day early
     * and keeps those stays; other bookings that end today no longer need the room.
     *
     * @param int $property_id      Property scope.
     * @param int $accommodation_id Accommodation id.
     *
     * @return Booking[]
     */
    public function upcoming_bookings(int $property_id, int $accommodation_id): array
    {
        $today = $this->local_today($property_id);
        $bookings = $this->bookings->find_assigned_overlaps($property_id, $accommodation_id, $today->modify('-1 day'), new DateTimeImmutable(self::OPEN_END_DATE, new DateTimeZone('UTC')));
        return \array_values(\array_filter($bookings, static fn(Booking $booking): bool => BookingStatus::CheckedIn() === $booking->status || $booking->stay->check_out->format('Y-m-d') > $today->format('Y-m-d')));
    }
    /**
     * Current hotel date for the property.
     *
     * @param int $property_id Property scope.
     */
    private function local_today(int $property_id): DateTimeImmutable
    {
        $property = $this->properties->find_by_id(new EntityId($property_id));
        $timezone = null === $property ? 'UTC' : (string) ($property->to_api_array()['timezone'] ?? 'UTC');
        try {
            $zone = new DateTimeZone($timezone);
        } catch (Throwable $exception) {
            $zone = new DateTimeZone('UTC');
        }
        $today = $this->clock->now()->setTimezone($zone)->format('Y-m-d');
        return new DateTimeImmutable($today, new DateTimeZone('UTC'));
    }
}
