<?php

/**
 * Core block read port.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Availability\Port;

defined( 'ABSPATH' ) || exit;

/**
 * Reads stored blocks (room or accommodation type scope) independently of calendar sync. Rows
 * carry the block itself; a decorator may add a `sync` array with connection metadata.
 */
interface ExternalBlockReaderInterface
{
    /**
     * Find room blocks overlapping a half-open date interval.
     *
     * @param int    $property_id Property scope.
     * @param int[]  $accommodation_ids Physical rooms.
     * @param string $from Inclusive start date.
     * @param string $to_exclusive Exclusive end date.
     * @return array<int,array<string,mixed>>
     */
    public function find_room_blocks_for_range(int $property_id, array $accommodation_ids, string $from, string $to_exclusive): array;
    /**
     * Find visible room and type blocks for the timeline.
     *
     * @param int    $property_id Property scope.
     * @param string $from Inclusive start date.
     * @param string $to_exclusive Exclusive end date.
     * @return array<int,array<string,mixed>>
     */
    public function timeline_rows(int $property_id, string $from, string $to_exclusive): array;
    /**
     * Read block ranges intersecting the inclusive inventory window.
     *
     * @param int    $property_id Property scope.
     * @param string $from First calendar day.
     * @param string $to Last calendar day.
     * @return array<int,array<string,mixed>>
     */
    public function inventory_rows(int $property_id, string $from, string $to): array;
    /**
     * Read per-night counts for a type using the database-specific range strategy.
     *
     * @param string[] $dates Calendar dates.
     * @param int      $property_id Property scope.
     * @param int      $accommodation_type_id Accommodation type.
     * @param int|null $accommodation_id Optional fixed room.
     * @return array<int,array<string,mixed>>
     */
    public function night_counts(array $dates, int $property_id, int $accommodation_type_id, ?int $accommodation_id): array;
    /**
     * Read room-block ranges for the auto-assignment preview.
     *
     * @param int    $property_id Property scope.
     * @param int[]  $accommodation_ids Physical rooms.
     * @param string $from First day inclusive.
     * @param string $to Exclusive end.
     * @return array<int,array<string,mixed>>
     */
    public function assignment_rows(int $property_id, array $accommodation_ids, string $from, string $to): array;
    /**
     * Read combined demand bounds for conflict checks, including blocks.
     *
     * @param int $property_id Property scope.
     * @return array<int,array{from:string,to:string}>
     */
    public function conflict_ranges(int $property_id): array;
}
