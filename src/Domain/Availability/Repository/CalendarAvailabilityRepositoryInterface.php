<?php

/**
 * Property-wide availability port for calendar statistics.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Availability\Repository;

defined( 'ABSPATH' ) || exit;

use DateTimeImmutable;
/**
 * Returns availability maps without per-accommodation-type query loops.
 */
interface CalendarAvailabilityRepositoryInterface
{
    /**
     * Active accommodation counts keyed by accommodation type.
     *
     * @param int $property_id Property id.
     *
     * @return array<int, int>
     */
    public function count_active_by_type(int $property_id): array;
    /**
     * Booked counts keyed by accommodation type and date, including type buffers.
     *
     * Calendar statistics count checked-out stays; sellability reads leave them out so the
     * result matches what the booking engine counts.
     *
     * @param int               $property_id         Property id.
     * @param DateTimeImmutable $from                First day, inclusive.
     * @param DateTimeImmutable $to                  Last day, inclusive.
     * @param bool              $include_checked_out Whether checked-out bookings consume their nights.
     *
     * @return array<int, array<string, int>>
     */
    public function count_booked_by_type_for_range(int $property_id, DateTimeImmutable $from, DateTimeImmutable $to, bool $include_checked_out = \true): array;
    /**
     * Active lock counts keyed by accommodation type and date.
     *
     * @param int               $property_id Property id.
     * @param DateTimeImmutable $from        First day, inclusive.
     * @param DateTimeImmutable $to          Last day, inclusive.
     * @param DateTimeImmutable $now         Current instant for lock expiry.
     *
     * @return array<int, array<string, int>>
     */
    public function count_locked_by_type_for_range(int $property_id, DateTimeImmutable $from, DateTimeImmutable $to, DateTimeImmutable $now): array;
    /**
     * Out-of-order counts keyed by accommodation type and date.
     *
     * @param int               $property_id Property id.
     * @param DateTimeImmutable $from        First day, inclusive.
     * @param DateTimeImmutable $to          Last day, inclusive.
     *
     * @return array<int, array<string, int>>
     */
    public function count_out_of_order_by_type_for_range(int $property_id, DateTimeImmutable $from, DateTimeImmutable $to): array;
    /**
     * Date block counts keyed by accommodation type and date (one unit per block per night).
     *
     * @param int               $property_id Property id.
     * @param DateTimeImmutable $from        First day, inclusive.
     * @param DateTimeImmutable $to          Last day, inclusive.
     *
     * @return array<int, array<string, int>>
     */
    public function count_external_blocks_by_type_for_range(int $property_id, DateTimeImmutable $from, DateTimeImmutable $to): array;
}
