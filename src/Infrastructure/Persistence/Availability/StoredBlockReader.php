<?php

/**
 * Stored block adapter.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Persistence\Availability;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\WP\Options\CalendarSyncStorage;
use AmeliaStay\Domain\Availability\Port\ExternalBlockReaderInterface;
use RuntimeException;
/**
 * Reads stored blocks for availability, assignment, conflicts and the calendar. Rows carry only
 * the block itself (identity, source, scope, dates, notes); calendar connection data is added by
 * the add-on that owns sync, which decorates this reader.
 *
 * Counts, calendar events and conflict ranges leave out the blocks of an inactive room, like
 * out-of-order periods: its type has already lost the room, so its blocks would close a second
 * unit. They stay on the room, which is why the reads for named rooms still return them.
 */
final class StoredBlockReader implements ExternalBlockReaderInterface
{
    /**
     * @var object
     */
    private object $wpdb;
    /**
     * Constructor.
     *
     * @param object $wpdb WordPress database connection.
     */
    public function __construct(object $wpdb)
    {
        $this->wpdb = $wpdb;
    }
    /**
     * Find room blocks overlapping a half-open stay.
     *
     * @param int    $property_id Property scope.
     * @param int[]  $accommodation_ids Room ids.
     * @param string $from Inclusive first date.
     * @param string $to_exclusive Exclusive last date.
     * @return array<int,array<string,mixed>>
     * @throws RuntimeException When validation or persistence fails.
     */
    public function find_room_blocks_for_range(int $property_id, array $accommodation_ids, string $from, string $to_exclusive): array
    {
        if (array() === $accommodation_ids) {
            return array();
        }
        $wpdb = $this->wpdb;
        $rows = $wpdb->get_results($wpdb->prepare('SELECT k.id, k.source, k.accommodation_type_id, k.accommodation_id, k.external_check_in, k.external_check_out FROM %i k WHERE k.property_id = %d AND k.external_check_in < %s AND k.external_check_out > %s AND k.accommodation_id IN (' . implode(', ', array_fill(0, count($accommodation_ids), '%d')) . ') ORDER BY k.accommodation_id, k.external_check_in, k.id', array_merge(array($wpdb->prefix . CalendarSyncStorage::BLOCKS_TABLE, $property_id, $to_exclusive, $from), $accommodation_ids)), \ARRAY_A);
        if (!is_array($rows) || '' !== (string) ($wpdb->last_error ?? '')) {
            throw new RuntimeException('Room block lookup failed.');
        }
        return $rows;
    }
    /**
     * Find visible room and type blocks for the timeline.
     *
     * @param int    $property_id Property scope.
     * @param string $from Inclusive start date.
     * @param string $to_exclusive Exclusive end date.
     * @return array<int,array<string,mixed>>
     */
    public function timeline_rows(int $property_id, string $from, string $to_exclusive): array
    {
        $wpdb = $this->wpdb;
        $rows = $wpdb->get_results($wpdb->prepare("SELECT k.id, k.source, k.accommodation_type_id, k.accommodation_id,\n\t\t\t\t\tk.external_check_in, k.external_check_out, k.notes, k.updated_at\n\t\t\t\tFROM %i k\n\t\t\t\tJOIN %i p ON p.id = k.property_id AND p.status != 'deleted'\n\t\t\t\tJOIN %i t ON t.id = k.accommodation_type_id AND t.property_id = k.property_id\n\t\t\t\t\tAND t.deleted_at IS NULL AND t.status = 'active'\n\t\t\t\tWHERE k.property_id = %d AND k.external_check_in < %s AND k.external_check_out > %s\n\t\t\t\t\tAND (k.accommodation_id IS NULL OR EXISTS (SELECT 1 FROM %i r WHERE r.id = k.accommodation_id AND r.property_id = k.property_id AND r.status = 'active'))\n\t\t\t\tORDER BY k.external_check_in, k.id", $wpdb->prefix . CalendarSyncStorage::BLOCKS_TABLE, $wpdb->prefix . 'amst_properties', $wpdb->prefix . 'amst_accommodation_types', $property_id, $to_exclusive, $from, $wpdb->prefix . 'amst_accommodations'), \ARRAY_A);
        return is_array($rows) ? $rows : array();
    }
    /**
     * Read block ranges intersecting the inclusive inventory window.
     *
     * @param int    $property_id Property scope.
     * @param string $from First calendar day.
     * @param string $to Last calendar day.
     * @return array<int,array<string,mixed>>
     */
    public function inventory_rows(int $property_id, string $from, string $to): array
    {
        $wpdb = $this->wpdb;
        $rows = $wpdb->get_results($wpdb->prepare("SELECT k.accommodation_type_id, k.external_check_in AS start_date, k.external_check_out AS end_date,\n\t\t\t\t\t0 AS buffer_nights_before, 0 AS buffer_nights_after\n\t\t\t\tFROM %i k WHERE k.property_id = %d AND k.external_check_in <= %s AND k.external_check_out > %s\n\t\t\t\t\tAND (k.accommodation_id IS NULL OR EXISTS (SELECT 1 FROM %i r WHERE r.id = k.accommodation_id AND r.property_id = k.property_id AND r.status = 'active'))", $wpdb->prefix . CalendarSyncStorage::BLOCKS_TABLE, $property_id, $to, $from, $wpdb->prefix . 'amst_accommodations'), \ARRAY_A);
        return \AmeliaStay\Infrastructure\Persistence\Availability\WpdbAvailabilityReadGuard::rows_or_fail($wpdb, $rows);
    }
    /**
     * Read per-night counts for a type using the database-specific range strategy.
     *
     * @param string[] $dates Calendar dates.
     * @param int      $property_id Property scope.
     * @param int      $accommodation_type_id Accommodation type.
     * @param int|null $accommodation_id Optional fixed room.
     * @return array<int,array<string,mixed>>
     */
    public function night_counts(array $dates, int $property_id, int $accommodation_type_id, ?int $accommodation_id): array
    {
        return (new \AmeliaStay\Infrastructure\Persistence\Availability\WpdbAvailabilityRangeQuery($this->wpdb))->query_external_block_range_rows($dates, $this->wpdb->prefix . CalendarSyncStorage::BLOCKS_TABLE, $property_id, $accommodation_type_id, $accommodation_id);
    }
    /**
     * Read room-block ranges for the auto-assignment preview.
     *
     * @param int    $property_id Property scope.
     * @param int[]  $accommodation_ids Physical rooms.
     * @param string $from First day inclusive.
     * @param string $to Exclusive end.
     * @return array<int,array<string,mixed>>
     * @throws RuntimeException When the database lookup fails.
     */
    public function assignment_rows(int $property_id, array $accommodation_ids, string $from, string $to): array
    {
        if (array() === $accommodation_ids) {
            return array();
        }
        $wpdb = $this->wpdb;
        $rows = $wpdb->get_results($wpdb->prepare('SELECT accommodation_id, external_check_in AS check_in, external_check_out AS check_out FROM %i WHERE property_id = %d AND external_check_in < %s AND external_check_out > %s AND accommodation_id IN (' . implode(', ', array_fill(0, count($accommodation_ids), '%d')) . ') ORDER BY accommodation_id, external_check_in, id', array_merge(array($wpdb->prefix . CalendarSyncStorage::BLOCKS_TABLE, $property_id, $to, $from), $accommodation_ids)), \ARRAY_A);
        if (!is_array($rows) || '' !== (string) ($wpdb->last_error ?? '')) {
            throw new RuntimeException('Assignment block lookup failed.');
        }
        return $rows;
    }
    /**
     * Read combined demand bounds for conflict checks, including blocks.
     *
     * @param int $property_id Property scope.
     * @return array<int,array{from:string,to:string}>
     */
    public function conflict_ranges(int $property_id): array
    {
        return (new \AmeliaStay\Infrastructure\Persistence\Calendar\CalendarConflictRangeQuery($this->wpdb))->run($property_id);
    }
}
