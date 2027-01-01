<?php

/**
 * WPDB accommodation service-period persistence.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Persistence\Accommodation;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Accommodation\Entity\AccommodationServicePeriod;
use AmeliaStay\Domain\Accommodation\Exception\AccommodationNotLockableException;
use AmeliaStay\Domain\Accommodation\Repository\AccommodationServicePeriodRepositoryInterface;
use AmeliaStay\Domain\Accommodation\ValueObject\ServiceStatus;
use AmeliaStay\Infrastructure\Persistence\Guest\GuestMapper;
use AmeliaStay\Infrastructure\Persistence\WpdbLockedRead;
use DateTimeImmutable;
use RuntimeException;
/**
 * Persists property-scoped OOO/OOS periods and resolves assigned-booking conflicts.
 */
final class WpdbAccommodationServicePeriodRepository implements AccommodationServicePeriodRepositoryInterface
{
    /**
     * @var GuestMapper|null
     */
    private ?GuestMapper $guest_mapper = null;
    /**
     * WordPress database connection.
     *
     * @var object
     */
    private object $wpdb;
    /**
     * Service-period table.
     *
     * @var string
     */
    private string $table;
    /**
     * Physical accommodation table.
     *
     * @var string
     */
    private string $accommodations_table;
    /**
     * Booking table.
     *
     * @var string
     */
    private string $bookings_table;
    /**
     * Guest table.
     *
     * @var string
     */
    private string $guests_table;
    /**
     * Constructor.
     *
     * @param object           $wpdb        WordPress database connection.
     * @param GuestMapper|null $guest_mapper Guest PII mapper.
     */
    public function __construct(object $wpdb, ?GuestMapper $guest_mapper = null)
    {
        $this->guest_mapper = $guest_mapper;
        $this->wpdb = $wpdb;
        $this->table = $wpdb->prefix . 'amst_accommodation_service_periods';
        $this->accommodations_table = $wpdb->prefix . 'amst_accommodations';
        $this->bookings_table = $wpdb->prefix . 'amst_bookings';
        $this->guests_table = $wpdb->prefix . 'amst_guests';
    }
    /**
     * Find one period.
     *
     * @param int $property_id Property scope.
     * @param int $id          Period id.
     */
    public function find_by_id(int $property_id, int $id): ?AccommodationServicePeriod
    {
        $wpdb = $this->wpdb;
        $row = $wpdb->get_row($wpdb->prepare('SELECT * FROM %i WHERE property_id = %d AND id = %d AND deleted_at IS NULL LIMIT 1', $this->table, $property_id, $id), \ARRAY_A);
        return \is_array($row) ? AccommodationServicePeriod::from_persistence($row) : null;
    }
    /**
     * Find periods overlapping a range.
     *
     * @param int               $property_id Property scope.
     * @param DateTimeImmutable $from        Inclusive start.
     * @param DateTimeImmutable $to          Exclusive end.
     */
    public function find_for_range(int $property_id, DateTimeImmutable $from, DateTimeImmutable $to): array
    {
        $wpdb = $this->wpdb;
        $rows = $wpdb->get_results($wpdb->prepare('SELECT * FROM %i
				WHERE property_id = %d AND deleted_at IS NULL
					AND start_date < %s
					AND (end_date IS NULL OR end_date > %s)
				ORDER BY start_date ASC, id ASC', $this->table, $property_id, $to->format('Y-m-d'), $from->format('Y-m-d')), \ARRAY_A);
        if (!\is_array($rows)) {
            return array();
        }
        return \array_map(static fn(array $row): AccommodationServicePeriod => AccommodationServicePeriod::from_persistence($row), $rows);
    }
    /**
     * Read only periods intersecting actual demand, excluding gaps before hydration and conflict lookup.
     *
     * @param int                                         $property_id Property scope.
     * @param array<int, array{from: string, to: string}> $ranges Half-open date ranges.
     *
     * @throws RuntimeException When the range query cannot be prepared.
     */
    public function find_for_ranges(int $property_id, array $ranges): array
    {
        return (new \AmeliaStay\Infrastructure\Persistence\Accommodation\WpdbAccommodationServicePeriodRangeQuery($this->wpdb))->run($property_id, $ranges);
    }
    /**
     * Insert or update a period.
     *
     * @param AccommodationServicePeriod $period Period to save.
     *
     * @throws RuntimeException When persistence fails.
     */
    public function save(AccommodationServicePeriod $period): AccommodationServicePeriod
    {
        $data = array('property_id' => $period->property_id, 'accommodation_id' => $period->accommodation_id, 'service_status' => $period->service_status->value, 'reason' => $period->reason->value, 'notes' => $period->notes, 'start_date' => $period->start_date->format('Y-m-d'), 'end_date' => null !== $period->end_date ? $period->end_date->format('Y-m-d') : null, 'created_by' => $period->created_by, 'updated_at' => $period->updated_at->format('Y-m-d H:i:s'));
        $formats = array('%d', '%d', '%s', '%s', '%s', '%s', '%s', '%d', '%s');
        if (null === $period->id) {
            $data['created_at'] = $period->created_at->format('Y-m-d H:i:s');
            $formats[] = '%s';
            $result = $this->wpdb->insert($this->table, $data, $formats);
            if (\false !== $result) {
                $period->id = (int) $this->wpdb->insert_id;
            }
        } else {
            $wpdb = $this->wpdb;
            $result = $wpdb->query($wpdb->prepare('UPDATE %i SET
						property_id = %d,
						accommodation_id = %d,
						service_status = %s,
						reason = %s,
						notes = NULLIF(%s, \'\'),
						start_date = %s,
						end_date = NULLIF(%s, \'\'),
						created_by = %d,
						updated_at = %s
					WHERE id = %d AND property_id = %d AND deleted_at IS NULL', $this->table, $period->property_id, $period->accommodation_id, $period->service_status->value, $period->reason->value, $period->notes ?? '', $period->start_date->format('Y-m-d'), null !== $period->end_date ? $period->end_date->format('Y-m-d') : '', $period->created_by, $period->updated_at->format('Y-m-d H:i:s'), $period->id, $period->property_id));
            if (0 === $result && !$this->active_period_exists($period->property_id, $period->id)) {
                throw new RuntimeException('Accommodation service period no longer exists.');
            }
        }
        if (\false === $result) {
            throw new RuntimeException('Could not persist accommodation service period.');
        }
        return $period;
    }
    /**
     * Whether an active period still exists after a no-op update.
     *
     * @param int $property_id Property scope.
     * @param int $id          Period id.
     */
    private function active_period_exists(int $property_id, int $id): bool
    {
        $wpdb = $this->wpdb;
        return null !== $wpdb->get_var($wpdb->prepare('SELECT id FROM %i WHERE property_id = %d AND id = %d AND deleted_at IS NULL LIMIT 1', $this->table, $property_id, $id));
    }
    /**
     * Soft-delete a period.
     *
     * @param int $property_id Property scope.
     * @param int $id          Period id.
     *
     * @throws RuntimeException When persistence fails.
     */
    public function soft_delete(int $property_id, int $id): void
    {
        $result = $this->wpdb->update($this->table, array('deleted_at' => \current_time('mysql', \true), 'updated_at' => \current_time('mysql', \true)), array('property_id' => $property_id, 'id' => $id, 'deleted_at' => null), array('%s', '%s'), array('%d', '%d'));
        if (\false === $result || 0 === $result) {
            throw new RuntimeException('Could not delete accommodation service period.');
        }
    }
    /**
     * Lock an active accommodation row.
     *
     * A failed lock (lock wait timeout, deadlock) raises the RuntimeException of
     * `WpdbLockedRead::row_or_fail()` instead of reading as a missing room.
     *
     * @param int $property_id      Property scope.
     * @param int $accommodation_id Physical room id.
     *
     * @throws AccommodationNotLockableException When room is absent.
     */
    public function lock_accommodation(int $property_id, int $accommodation_id): void
    {
        $wpdb = $this->wpdb;
        $row = $wpdb->get_row($wpdb->prepare('SELECT id FROM %i WHERE property_id = %d AND id = %d AND status = %s FOR UPDATE', $this->accommodations_table, $property_id, $accommodation_id, 'active'), \ARRAY_A);
        if (null === WpdbLockedRead::row_or_fail($wpdb, $row, 'Accommodation row')) {
            throw new AccommodationNotLockableException('Accommodation not found or inactive.');
        }
    }
    /**
     * Check for another overlapping period.
     *
     * @param AccommodationServicePeriod $period Candidate period.
     */
    public function has_overlapping_period(AccommodationServicePeriod $period): bool
    {
        $end = null !== $period->end_date ? $period->end_date->format('Y-m-d') : '9999-12-31';
        $id = $period->id ?? 0;
        $wpdb = $this->wpdb;
        return (int) $wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM %i
				WHERE property_id = %d AND accommodation_id = %d AND deleted_at IS NULL
					AND id != %d
					AND start_date < %s
					AND COALESCE(end_date, %s) > %s', $this->table, $period->property_id, $period->accommodation_id, $id, $end, '9999-12-31', $period->start_date->format('Y-m-d'))) > 0;
    }
    /**
     * Find active assigned bookings affected by OOO.
     *
     * @param AccommodationServicePeriod $period Candidate period.
     */
    public function find_booking_conflicts(AccommodationServicePeriod $period): array
    {
        if (null === $period->id) {
            return array();
        }
        $conflicts = $this->find_booking_conflicts_for_periods(array($period));
        return $conflicts[$period->id] ?? array();
    }
    /**
     * Resolve booking conflicts for many persisted periods in one query.
     *
     * @param AccommodationServicePeriod[] $periods Persisted periods.
     *
     * @return array<int, array<int, array<string, mixed>>> Conflicts keyed by period id.
     *
     * @throws RuntimeException When query preparation fails.
     */
    public function find_booking_conflicts_for_periods(array $periods): array
    {
        $context = $this->conflict_batch_context($periods);
        $conflicts = $context['conflicts'];
        $blocking_periods = $context['blocking_periods'];
        $room_keys = $context['room_keys'];
        $range_start = $context['range_start'];
        $range_end = $context['range_end'];
        if (array() === $blocking_periods) {
            return $conflicts;
        }
        $query_parameters = array($this->bookings_table, $this->guests_table);
        foreach ($room_keys as $room_key) {
            $query_parameters[] = $room_key['property_id'];
            $query_parameters[] = $room_key['accommodation_id'];
        }
        $query_parameters[] = $range_end;
        $query_parameters[] = $range_start;
        $wpdb = $this->wpdb;
        $query = "SELECT b.property_id, b.id, b.booking_number, b.accommodation_id, b.check_in, b.check_out, b.status,\n\t\t\t\t\tg.first_name, g.last_name, g.pii_encrypted\n\t\t\t\tFROM %i AS b\n\t\t\t\tLEFT JOIN %i AS g ON g.id = b.guest_id\n\t\t\t\tWHERE b.deleted_at IS NULL\n\t\t\t\t\tAND b.status IN ('tentative','confirmed','checked_in')\n\t\t\t\t\tAND (b.status != 'tentative' OR b.hold_expires_at IS NULL OR b.hold_expires_at > UTC_TIMESTAMP())\n\t\t\t\t\tAND (b.property_id, b.accommodation_id) IN (" . \implode(', ', \array_fill(0, \count($room_keys), '(%d, %d)')) . ')
					AND b.check_in < %s AND b.check_out > %s
				ORDER BY b.check_in ASC, b.id ASC';
        $prepared_query = \call_user_func_array(array($wpdb, 'prepare'), \array_merge(array($query), $query_parameters));
        if (!\is_string($prepared_query)) {
            throw new RuntimeException('Could not prepare accommodation booking conflict query.');
        }
        $rows = \call_user_func(array($wpdb, 'get_results'), $prepared_query, \ARRAY_A);
        foreach (\is_array($rows) ? $rows : array() as $row) {
            foreach ($blocking_periods as $period) {
                if ($this->booking_overlaps_period($row, $period)) {
                    $conflicts[(int) $period->id][] = $this->format_booking_conflict($row);
                }
            }
        }
        return $conflicts;
    }
    /**
     * Build the active-period context for one batched booking query.
     *
     * @param AccommodationServicePeriod[] $periods Persisted periods.
     *
     * @return array{conflicts: array<int, array<int, array<string, mixed>>>, blocking_periods: AccommodationServicePeriod[], room_keys: array<string, array{property_id: int, accommodation_id: int}>, range_start: string, range_end: string}
     */
    private function conflict_batch_context(array $periods): array
    {
        $conflicts = array();
        $blocking_periods = array();
        $room_keys = array();
        $range_start = '9999-12-31';
        $range_end = '0000-00-00';
        foreach ($periods as $period) {
            if (null === $period->id) {
                continue;
            }
            $conflicts[$period->id] = array();
            if (!$period->service_status->blocks_inventory()) {
                continue;
            }
            $start = $period->start_date->format('Y-m-d');
            $end = null !== $period->end_date ? $period->end_date->format('Y-m-d') : '9999-12-31';
            $blocking_periods[] = $period;
            $room_keys[$period->property_id . ':' . $period->accommodation_id] = array('property_id' => $period->property_id, 'accommodation_id' => $period->accommodation_id);
            $range_start = \min($range_start, $start);
            $range_end = \max($range_end, $end);
        }
        return array('conflicts' => $conflicts, 'blocking_periods' => $blocking_periods, 'room_keys' => $room_keys, 'range_start' => $range_start, 'range_end' => $range_end);
    }
    /**
     * Determine whether one candidate booking overlaps a service period.
     *
     * @param array<string, mixed>       $row    Booking row.
     * @param AccommodationServicePeriod $period Service period.
     */
    private function booking_overlaps_period(array $row, AccommodationServicePeriod $period): bool
    {
        $period_end = null !== $period->end_date ? $period->end_date->format('Y-m-d') : '9999-12-31';
        return (int) $row['property_id'] === $period->property_id && (int) $row['accommodation_id'] === $period->accommodation_id && (string) $row['check_in'] < $period_end && (string) $row['check_out'] > $period->start_date->format('Y-m-d');
    }
    /**
     * Add standard severity metadata to a booking conflict.
     *
     * @param array<string, mixed> $row Booking row.
     *
     * @return array<string, mixed>
     */
    private function format_booking_conflict(array $row): array
    {
        $guest_name = null !== $this->guest_mapper ? $this->guest_mapper->guest_name_from_row($row) : null;
        unset($row['property_id'], $row['first_name'], $row['last_name'], $row['pii_encrypted']);
        if (null !== $guest_name) {
            $row['guest_name'] = $guest_name;
        }
        return \array_merge(array('severity' => 'critical', 'code' => 'ameliastay_out_of_order_booking_conflict'), $row);
    }
    /**
     * Check for one operational status over a range.
     *
     * @param int               $property_id      Property scope.
     * @param int               $accommodation_id Physical room id.
     * @param ServiceStatus     $service_status   OOO/OOS status.
     * @param DateTimeImmutable $start            Inclusive start.
     * @param DateTimeImmutable $end              Exclusive end.
     */
    public function has_status_for_range(int $property_id, int $accommodation_id, ServiceStatus $service_status, DateTimeImmutable $start, DateTimeImmutable $end): bool
    {
        $wpdb = $this->wpdb;
        return (int) $wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM %i
				WHERE property_id = %d AND accommodation_id = %d AND service_status = %s
					AND deleted_at IS NULL AND start_date < %s
					AND (end_date IS NULL OR end_date > %s)', $this->table, $property_id, $accommodation_id, $service_status->value, $end->format('Y-m-d'), $start->format('Y-m-d'))) > 0;
    }
}
