<?php

/**
 * Auto-assignment read-model persistence contract.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Booking\Repository;

defined( 'ABSPATH' ) || exit;

/**
 * Supplies property-scoped bulk data for the auto-assignment planner.
 */
interface BookingAutoAssignmentReadRepositoryInterface
{
    /**
     * Eligible unassigned bookings in deterministic planning order.
     *
     * @param int        $property_id Property scope.
     * @param int[]|null $booking_ids Selected bookings, or null for all.
     * @param int        $limit       Maximum rows to return.
     *
     * @return array<int,array<string,mixed>>
     */
    public function find_candidate_bookings(int $property_id, ?array $booking_ids, int $limit): array;
    /**
     * Active rooms for accommodation types required by the preview.
     *
     * @param int   $property_id Property scope.
     * @param int[] $accommodation_type_ids Accommodation type identifiers.
     *
     * @return array<int,array<string,mixed>>
     */
    public function find_rooms(int $property_id, array $accommodation_type_ids): array;
    /**
     * Existing assigned stays overlapping the preview horizon.
     *
     * @param int    $property_id Property scope.
     * @param int[]  $accommodation_ids Room identifiers.
     * @param string $from Inclusive range start in Y-m-d format.
     * @param string $to   Exclusive range end in Y-m-d format.
     *
     * @return array<int,array<string,mixed>>
     */
    public function find_assigned_stays(int $property_id, array $accommodation_ids, string $from, string $to): array;
    /**
     * Count live assigned stays ending after property-local today, including zeroes.
     *
     * @param int    $property_id Property scope.
     * @param int[]  $accommodation_ids Room identifiers.
     * @param string $today Property-local date in Y-m-d format.
     * @return array<int,int>
     */
    public function count_upcoming_stays(int $property_id, array $accommodation_ids, string $today): array;
    /**
     * OOO and OOS periods overlapping the preview horizon.
     *
     * @param int    $property_id Property scope.
     * @param int[]  $accommodation_ids Room identifiers.
     * @param string $from Inclusive range start in Y-m-d format.
     * @param string $to   Exclusive range end in Y-m-d format.
     *
     * @return array<int,array<string,mixed>>
     */
    public function find_service_periods(int $property_id, array $accommodation_ids, string $from, string $to): array;
    /**
     * Fixed blocks overlapping the preview range, including pending removal.
     *
     * @param int    $property_id Property scope.
     * @param int[]  $accommodation_ids Physical rooms.
     * @param string $from Inclusive first date.
     * @param string $to Exclusive last date.
     * @return array<int,array<string,mixed>>
     */
    public function find_external_blocks(int $property_id, array $accommodation_ids, string $from, string $to): array;
}
