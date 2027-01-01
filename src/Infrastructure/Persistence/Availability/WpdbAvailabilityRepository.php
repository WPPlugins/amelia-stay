<?php

/**
 * $wpdb implementation of {@see \AmeliaStay\Domain\Availability\Repository\AvailabilityRepositoryInterface}.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\Persistence\Availability;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Availability\Port\ExternalBlockReaderInterface;
use AmeliaStay\Domain\Availability\Repository\AvailabilityRepositoryInterface;
use DateTimeImmutable;
use DateTimeZone;
/**
 * Inventory reads + optional row locking for booking transactions.
 */
final class WpdbAvailabilityRepository implements AvailabilityRepositoryInterface
{
    /**
     * Reads the stored blocks.
     *
     * @var ExternalBlockReaderInterface
     */
    private ExternalBlockReaderInterface $reader;
    /**
     * Cache TTL for active accommodation counts (seconds).
     */
    private const ROOM_COUNT_TTL = 300;
    /**
     * Transient key prefix.
     */
    private const TRANSIENT_PREFIX = 'ameliastay_accommodation_count_';
    /**
     * WordPress database abstraction.
     *
     * @var object
     */
    private object $wpdb;
    /**
     * Schema probes (optional columns / tables).
     *
     * @var WpdbAvailabilitySchemaHelper
     */
    private \AmeliaStay\Infrastructure\Persistence\Availability\WpdbAvailabilitySchemaHelper $schema;
    /**
     * Range-window booked/lock/block SQL (JSON_TABLE or per-day fallback counts).
     *
     * @var WpdbAvailabilityRangeQuery
     */
    private \AmeliaStay\Infrastructure\Persistence\Availability\WpdbAvailabilityRangeQuery $range_query;
    /**
     * Physical accommodations table name.
     *
     * @var string
     */
    private string $accommodations_table;
    /**
     * Bookings table name.
     *
     * @var string
     */
    private string $bookings_table;
    /**
     * Booking locks table name.
     *
     * @var string
     */
    private string $booking_locks_table;
    /**
     * Date-ranged room service periods.
     *
     * @var string
     */
    private string $service_periods_table;
    /**
     * Constructor.
     *
     * @param object $wpdb wpdb or test double.
     */
    public function __construct(object $wpdb)
    {
        $this->wpdb = $wpdb;
        $this->schema = new \AmeliaStay\Infrastructure\Persistence\Availability\WpdbAvailabilitySchemaHelper($wpdb);
        $this->range_query = new \AmeliaStay\Infrastructure\Persistence\Availability\WpdbAvailabilityRangeQuery($wpdb);
        $this->accommodations_table = $wpdb->prefix . 'amst_accommodations';
        $this->bookings_table = $wpdb->prefix . 'amst_bookings';
        $this->booking_locks_table = $wpdb->prefix . 'amst_booking_locks';
        $this->service_periods_table = $wpdb->prefix . 'amst_accommodation_service_periods';
        $this->reader = new \AmeliaStay\Infrastructure\Persistence\Availability\StoredBlockReader($wpdb);
    }
    /**
     * Invalidate cached active accommodation count for a property + accommodation type pair (call after accommodation mutations).
     *
     * @param int $property_id  Property id.
     * @param int $accommodation_type_id Accommodation type id.
     */
    public static function invalidate_active_accommodation_count_cache(int $property_id, int $accommodation_type_id): void
    {
        if ($property_id < 1 || $accommodation_type_id < 1) {
            return;
        }
        \delete_transient(self::TRANSIENT_PREFIX . $property_id . '_' . $accommodation_type_id);
    }
    /**
     * {@inheritDoc}
     *
     * @param int      $property_id  Property id.
     * @param int      $accommodation_type_id Accommodation type id.
     * @param int|null $accommodation_id Optional physical room scope.
     */
    public function count_active_accommodations(int $property_id, int $accommodation_type_id, ?int $accommodation_id = null): int
    {
        if ($property_id < 1 || $accommodation_type_id < 1) {
            return 0;
        }
        $key = self::TRANSIENT_PREFIX . $property_id . '_' . $accommodation_type_id;
        $cache = null === $accommodation_id ? \get_transient($key) : \false;
        if (\false !== $cache) {
            return (int) $cache;
        }
        $wpdb = $this->wpdb;
        $table = $this->accommodations_table;
        $count = (int) $wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM %i WHERE property_id = %d AND accommodation_type_id = %d AND status = %s AND (%d = 0 OR id = %d)', $table, $property_id, $accommodation_type_id, 'active', $accommodation_id ?? 0, $accommodation_id ?? 0));
        if (null === $accommodation_id) {
            \set_transient($key, (string) $count, self::ROOM_COUNT_TTL);
        }
        return $count;
    }
    /**
     * {@inheritDoc}
     *
     * @param int               $property_id          Property id.
     * @param int               $accommodation_type_id         Accommodation type id.
     * @param DateTimeImmutable $from                 First calendar day (inclusive).
     * @param DateTimeImmutable $to                   Last calendar day (inclusive).
     * @param int               $buffer_nights_before Nights blocked before arrival of existing bookings.
     * @param int               $buffer_nights_after  Nights blocked after departure of existing bookings.
     * @param int|null          $exclude_booking_id   Booking id to omit from counts (modify flow).
     * @param int|null          $accommodation_id Optional physical room scope.
     */
    public function count_booked_accommodations_for_range(int $property_id, int $accommodation_type_id, DateTimeImmutable $from, DateTimeImmutable $to, int $buffer_nights_before, int $buffer_nights_after, ?int $exclude_booking_id = null, ?int $accommodation_id = null): array
    {
        if ($property_id < 1 || $accommodation_type_id < 1) {
            return array();
        }
        $out = \AmeliaStay\Infrastructure\Persistence\Availability\WpdbAvailabilityDateHelper::empty_date_map($from, $to);
        $table = $this->bookings_table;
        if (!$this->schema->column_exists($table, 'accommodation_type_id')) {
            return $out;
        }
        $dates = \AmeliaStay\Infrastructure\Persistence\Availability\WpdbAvailabilityDateHelper::enumerate_dates_ymd($from, $to);
        if (array() === $dates) {
            return $out;
        }
        $before = \max(0, $buffer_nights_before);
        $after = \max(0, $buffer_nights_after);
        $rows = $this->range_query->query_booked_range_rows($dates, $table, $property_id, $accommodation_type_id, $before, $after, $exclude_booking_id, $accommodation_id);
        return $this->fill_date_map($out, $rows);
    }
    /**
     * {@inheritDoc}
     *
     * @param int               $property_id  Property id.
     * @param int               $accommodation_type_id Accommodation type id.
     * @param DateTimeImmutable $from         First calendar day (inclusive).
     * @param DateTimeImmutable $to           Last calendar day (inclusive).
     * @param DateTimeImmutable $now          Current instant for lock expiry.
     */
    public function count_locked_accommodations_for_range(int $property_id, int $accommodation_type_id, DateTimeImmutable $from, DateTimeImmutable $to, DateTimeImmutable $now): array
    {
        if ($property_id < 1 || $accommodation_type_id < 1) {
            return array();
        }
        $out = \AmeliaStay\Infrastructure\Persistence\Availability\WpdbAvailabilityDateHelper::empty_date_map($from, $to);
        $table = $this->booking_locks_table;
        if (!$this->schema->table_exists($table)) {
            return $out;
        }
        $dates = \AmeliaStay\Infrastructure\Persistence\Availability\WpdbAvailabilityDateHelper::enumerate_dates_ymd($from, $to);
        if (array() === $dates) {
            return $out;
        }
        $now_s = $now->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
        $rows = $this->range_query->query_locked_range_rows($dates, $table, $property_id, $accommodation_type_id, $now_s);
        return $this->fill_date_map($out, $rows);
    }
    /**
     * Count distinct OOO rooms for each hotel night.
     *
     * @param int               $property_id          Property scope.
     * @param int               $accommodation_type_id Accommodation type id.
     * @param DateTimeImmutable $from                 First date, inclusive.
     * @param DateTimeImmutable $to                   Last date, inclusive.
     * @param int|null          $accommodation_id Optional physical room scope.
     *
     * @return array<string, int>
     */
    public function count_out_of_order_accommodations_for_range(int $property_id, int $accommodation_type_id, DateTimeImmutable $from, DateTimeImmutable $to, ?int $accommodation_id = null): array
    {
        return \AmeliaStay\Infrastructure\Persistence\Availability\WpdbOutOfOrderAvailabilityCounter::count($this->wpdb, $this->schema, $this->service_periods_table, $this->accommodations_table, $property_id, $accommodation_type_id, $from, $to, $accommodation_id);
    }
    /**
     * {@inheritDoc}
     *
     * @param int               $property_id           Property id.
     * @param int               $accommodation_type_id Accommodation type id.
     * @param DateTimeImmutable $from                  First calendar day (inclusive).
     * @param DateTimeImmutable $to                    Last calendar day (inclusive).
     * @param int|null          $accommodation_id Optional physical room scope.
     */
    public function count_external_blocks_for_range(int $property_id, int $accommodation_type_id, DateTimeImmutable $from, DateTimeImmutable $to, ?int $accommodation_id = null): array
    {
        if ($property_id < 1 || $accommodation_type_id < 1) {
            return array();
        }
        $out = \AmeliaStay\Infrastructure\Persistence\Availability\WpdbAvailabilityDateHelper::empty_date_map($from, $to);
        $dates = \AmeliaStay\Infrastructure\Persistence\Availability\WpdbAvailabilityDateHelper::enumerate_dates_ymd($from, $to);
        if (array() === $dates) {
            return $out;
        }
        $rows = $this->reader->night_counts($dates, $property_id, $accommodation_type_id, $accommodation_id);
        return $this->fill_date_map($out, $rows);
    }
    /**
     * Copy night_date/cnt rows onto a zero-filled date map.
     *
     * @param array<string, int>               $out  Zero-filled Y-m-d map.
     * @param array<int, array<string, mixed>> $rows Rows with night_date and cnt.
     *
     * @return array<string, int>
     */
    private function fill_date_map(array $out, array $rows): array
    {
        foreach ($rows as $row) {
            if (!\is_array($row)) {
                continue;
            }
            $d = (string) ($row['night_date'] ?? '');
            if ('' !== $d) {
                $out[$d] = (int) ($row['cnt'] ?? 0);
            }
        }
        return $out;
    }
    /**
     * {@inheritDoc}
     *
     * @param int $property_id  Property id.
     * @param int $accommodation_type_id Accommodation type id.
     *
     * @throws \RuntimeException When the locking query fails.
     */
    public function lock_accommodations_for_update(int $property_id, int $accommodation_type_id): void
    {
        if ($property_id < 1 || $accommodation_type_id < 1) {
            return;
        }
        \AmeliaStay\Infrastructure\Persistence\Availability\WpdbAvailabilityLockRunner::lock_active_accommodations_for_update($this->wpdb, $this->accommodations_table, $property_id, $accommodation_type_id);
    }
}
