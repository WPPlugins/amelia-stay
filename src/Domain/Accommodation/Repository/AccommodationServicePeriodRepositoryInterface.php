<?php

/**
 * Accommodation service-period persistence contract.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Accommodation\Repository;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Accommodation\Entity\AccommodationServicePeriod;
use AmeliaStay\Domain\Accommodation\Exception\AccommodationNotLockableException;
use AmeliaStay\Domain\Accommodation\ValueObject\ServiceStatus;
use DateTimeImmutable;
/**
 * Property-scoped OOO/OOS persistence and conflict reads.
 */
interface AccommodationServicePeriodRepositoryInterface
{
    /**
     * Find one active period in a property.
     *
     * @param int $property_id Property scope.
     * @param int $id          Period id.
     */
    public function find_by_id(int $property_id, int $id): ?AccommodationServicePeriod;
    /**
     * Find periods overlapping an exclusive date range.
     *
     * @param int               $property_id Property scope.
     * @param DateTimeImmutable $from        Inclusive start.
     * @param DateTimeImmutable $to          Exclusive end.
     *
     * @return AccommodationServicePeriod[]
     */
    public function find_for_range(int $property_id, DateTimeImmutable $from, DateTimeImmutable $to): array;
    /**
     * Find each period intersecting any half-open range once, ordered by start date and id.
     *
     * @param int                                         $property_id Property scope.
     * @param array<int, array{from: string, to: string}> $ranges Date ranges in Y-m-d format.
     *
     * @return AccommodationServicePeriod[]
     */
    public function find_for_ranges(int $property_id, array $ranges): array;
    /**
     * Insert or update a period.
     *
     * @param AccommodationServicePeriod $period Period to persist.
     */
    public function save(AccommodationServicePeriod $period): AccommodationServicePeriod;
    /**
     * Soft-delete a period.
     *
     * @param int $property_id Property scope.
     * @param int $id          Period id.
     */
    public function soft_delete(int $property_id, int $id): void;
    /**
     * Lock one active accommodation row for update.
     *
     * @param int $property_id      Property scope.
     * @param int $accommodation_id Physical room id.
     *
     * @throws AccommodationNotLockableException When no active room exists in the property scope.
     * @throws \RuntimeException When the lock failed (lock wait timeout, deadlock): "not lockable"
     *                           would let the caller go on without the lock it asked for.
     */
    public function lock_accommodation(int $property_id, int $accommodation_id): void;
    /**
     * Determine whether another period overlaps this period.
     *
     * @param AccommodationServicePeriod $period Candidate period.
     */
    public function has_overlapping_period(AccommodationServicePeriod $period): bool;
    /**
     * Assigned active bookings affected by this period.
     *
     * @param AccommodationServicePeriod $period Candidate OOO period.
     *
     * @return array<int, array<string, mixed>>
     */
    public function find_booking_conflicts(AccommodationServicePeriod $period): array;
    /**
     * Resolve assigned-booking conflicts for persisted periods in one query.
     *
     * @param AccommodationServicePeriod[] $periods Persisted periods.
     *
     * @return array<int, array<int, array<string, mixed>>> Conflicts keyed by period id.
     */
    public function find_booking_conflicts_for_periods(array $periods): array;
    /**
     * Whether an accommodation has a period of the given status overlapping the range.
     *
     * @param int               $property_id      Property scope.
     * @param int               $accommodation_id Physical room id.
     * @param ServiceStatus     $service_status   OOO/OOS status.
     * @param DateTimeImmutable $start            Inclusive start.
     * @param DateTimeImmutable $end              Exclusive end.
     */
    public function has_status_for_range(int $property_id, int $accommodation_id, ServiceStatus $service_status, DateTimeImmutable $start, DateTimeImmutable $end): bool;
}
