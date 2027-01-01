<?php

/**
 * Calendar timeline read model query.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Persistence\Calendar;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Availability\Port\ExternalBlockReaderInterface;
use AmeliaStay\Infrastructure\Persistence\Availability\StoredBlockReader;
use AmeliaStay\Domain\Accommodation\Repository\AccommodationServicePeriodRepositoryInterface;
use AmeliaStay\Domain\Booking\ValueObject\BookingPaymentCondition;
use AmeliaStay\Domain\Calendar\ExternalBlockCapacityConflictDetector;
use DateTimeImmutable;
/**
 * Builds the room timeline projection without coupling the calendar to booking aggregates.
 */
final class CalendarTimelineQuery
{
    /**
     * @var CalendarTimelineStatisticsQuery
     */
    private \AmeliaStay\Infrastructure\Persistence\Calendar\CalendarTimelineStatisticsQuery $statistics;
    /**
     * @var CalendarICalBlockEventQuery
     */
    private \AmeliaStay\Infrastructure\Persistence\Calendar\CalendarICalBlockEventQuery $blocks;
    /**
     * @var ExternalBlockCapacityConflictDetector
     */
    private ExternalBlockCapacityConflictDetector $conflict_detector;
    /**
     * Reads the stored blocks.
     *
     * @var ExternalBlockReaderInterface
     */
    private ExternalBlockReaderInterface $reader;
    private const DIRECT_BOOKING_STATUSES = array('tentative', 'checked_in', 'checked_out', 'cancelled', 'no_show');
    private const DERIVED_CONFIRMED_STATUSES = array('confirmed_paid', 'confirmed_balance_due');
    /**
     * WordPress database connection.
     *
     * @var object
     */
    private object $wpdb;
    /**
     * OOO/OOS persistence.
     *
     * @var AccommodationServicePeriodRepositoryInterface
     */
    private AccommodationServicePeriodRepositoryInterface $periods;
    /**
     * Constructor.
     *
     * @param object                                        $wpdb    WordPress database connection.
     * @param AccommodationServicePeriodRepositoryInterface $periods OOO/OOS persistence.
     * @param CalendarTimelineStatisticsQuery               $statistics Daily timeline statistics.
     * @param CalendarICalBlockEventQuery                   $blocks External events.
     * @param ExternalBlockCapacityConflictDetector         $conflict_detector Shared inventory conflicts.
     */
    public function __construct(object $wpdb, AccommodationServicePeriodRepositoryInterface $periods, \AmeliaStay\Infrastructure\Persistence\Calendar\CalendarTimelineStatisticsQuery $statistics, \AmeliaStay\Infrastructure\Persistence\Calendar\CalendarICalBlockEventQuery $blocks, ExternalBlockCapacityConflictDetector $conflict_detector)
    {
        $this->statistics = $statistics;
        $this->blocks = $blocks;
        $this->conflict_detector = $conflict_detector;
        $this->reader = new StoredBlockReader($wpdb);
        $this->wpdb = $wpdb;
        $this->periods = $periods;
    }
    /**
     * Build resources and filtered booking/service events for an exclusive range.
     *
     * @param int               $property_id Property scope.
     * @param DateTimeImmutable $from        Inclusive start.
     * @param DateTimeImmutable $to          Exclusive end.
     * @param string[]          $statuses    Calendar status filters.
     * @param int|null          $rate_plan_id Explicit display plan.
     *
     * @return array<string, mixed>
     */
    public function run(int $property_id, DateTimeImmutable $from, DateTimeImmutable $to, array $statuses = array(), ?int $rate_plan_id = null): array
    {
        $resources = $this->resources($property_id);
        $bookings = $this->booking_events($property_id, $from, $to, $statuses);
        $services = $this->service_events($property_id, $from, $to, $statuses);
        $summary = $this->statistics->run($property_id, $from, $to, $resources, $rate_plan_id);
        foreach ($resources as &$resource) {
            $resource['daily_statistics'] = $summary['statistics'][(int) $resource['id']] ?? array();
        }
        unset($resource);
        return array('range' => array('from' => $from->format('Y-m-d'), 'to' => $to->format('Y-m-d')), 'base_rate_plan' => $summary['base_rate_plan'], 'rate_plans' => $summary['rate_plans'], 'accommodation_types' => $resources, 'unassigned_booking_ids' => \array_values(\array_map(static fn(array $event): int => (int) $event['id'], \array_filter($bookings, static fn(array $event): bool => null === $event['accommodation_id']))), 'overbooking_conflicts' => $summary['conflicts'], 'events' => \array_merge($bookings, $services, $this->blocks->run($property_id, $from->format('Y-m-d'), $to->format('Y-m-d'))));
    }
    /**
     * Property-wide conflict inputs, independent of calendar dates and filters.
     *
     * @param int $property_id Property scope.
     *
     * @return array<string, mixed>
     */
    public function conflicts(int $property_id): array
    {
        $ranges = $this->reader->conflict_ranges($property_id);
        if (array() === $ranges) {
            return array('attention' => array(), 'events' => array(), 'overbooking_conflicts' => array(), 'room_conflicts' => array());
        }
        $resources = $this->resources($property_id);
        $type_ids = \array_column($resources, 'id');
        $room_ids = \array_column(\array_merge(array(), ...\array_column($resources, 'accommodations')), 'id');
        $room_conflicts = array();
        $events = $this->conflict_events($property_id, $ranges, $room_ids, $type_ids, $room_conflicts);
        $conflicts = array();
        foreach ($this->statistics->conflicts_for_ranges($property_id, $ranges) as $night) {
            if (\in_array($night['accommodation_type_id'], $type_ids, \true)) {
                $conflicts[$night['date'] . '-' . $night['accommodation_type_id']] = $night;
            }
        }
        $result = array('events' => \array_values($events), 'overbooking_conflicts' => \array_values($conflicts), 'room_conflicts' => array_values($room_conflicts));
        $result['attention'] = (new \AmeliaStay\Infrastructure\Persistence\Booking\BookingAttentionQuery($this->wpdb))->run($property_id, $result);
        return $result;
    }
    /**
     * Load booking and service rows once, then replay ranges and first-seen deduplication.
     *
     * Unlike nightly maps, event reads do not enumerate the dates between sparse stays.
     *
     * @param int                                         $property_id Property scope.
     * @param array<int, array{from: string, to: string}> $ranges Ordered demand ranges.
     * @param array<int, int>                             $room_ids Active rooms.
     * @param array<int, int>                             $type_ids Active types.
     * @param array<string, array<string, mixed>>         $room_conflicts Nightly fixed-room conflicts.
     *
     * @return array<string, array<string, mixed>>
     */
    private function conflict_events(int $property_id, array $ranges, array $room_ids, array $type_ids, array &$room_conflicts): array
    {
        $from = new DateTimeImmutable($ranges[0]['from']);
        $to = new DateTimeImmutable($ranges[\count($ranges) - 1]['to']);
        $candidates = \array_merge($this->booking_events($property_id, $from, $to, array('tentative', 'confirmed_paid', 'confirmed_balance_due', 'checked_in'), $ranges), $this->service_events($property_id, $from, $to, array('out_of_order'), $ranges));
        $candidates = \array_filter($candidates, static fn(array $event): bool => \in_array($event['accommodation_id'], $room_ids, \true) || self::is_unassigned_active_booking($event, $type_ids));
        $events = array();
        foreach ($ranges as $range) {
            foreach ($candidates as $index => $event) {
                if (self::event_intersects_range($event, $range)) {
                    $events[$event['kind'] . '-' . $event['id']] = $event;
                    unset($candidates[$index]);
                }
            }
            $blocks = $this->blocks->run($property_id, $range['from'], $range['to']);
            foreach ($blocks as $event) {
                $events[$event['kind'] . '-' . $event['id']] = $event;
            }
            $room_conflicts = array_replace($room_conflicts, (new \AmeliaStay\Infrastructure\Persistence\Calendar\CalendarRoomConflictQuery($this->conflict_detector))->run($property_id, $blocks, new DateTimeImmutable($range['from']), new DateTimeImmutable($range['to'])));
        }
        return $events;
    }
    /**
     * Keep checkout-day booking bars and exclusive service-period ends unchanged.
     *
     * @param array<string, mixed>            $event Calendar event.
     * @param array{from: string, to: string} $range Half-open demand range.
     */
    private static function event_intersects_range(array $event, array $range): bool
    {
        if ($event['start_date'] >= $range['to']) {
            return \false;
        }
        if ('booking' === $event['kind']) {
            return $event['end_date'] >= $range['from'];
        }
        return null === $event['end_date'] || $event['end_date'] > $range['from'];
    }
    /**
     * Keep active unassigned stays available for conflict review and overdue attention.
     *
     * @param array<string, mixed> $event Calendar event.
     * @param array<int, int>      $type_ids Active property accommodation types.
     */
    private static function is_unassigned_active_booking(array $event, array $type_ids): bool
    {
        return 'booking' === $event['kind'] && null === $event['accommodation_id'] && \in_array($event['booking_status'], array('tentative', 'confirmed', 'checked_in'), \true) && \in_array($event['accommodation_type_id'], $type_ids, \true);
    }
    /**
     * Active accommodation type and room hierarchy.
     *
     * @param int $property_id Property scope.
     *
     * @return array<int, array<string, mixed>>
     */
    private function resources(int $property_id): array
    {
        $wpdb = $this->wpdb;
        $types = $wpdb->get_results($wpdb->prepare('SELECT id, name, base_occupancy, max_occupancy, max_adults, max_children,
					buffer_nights_before, buffer_nights_after FROM %i
				WHERE property_id = %d AND deleted_at IS NULL AND status = %s
				ORDER BY sort_order ASC, id ASC', $wpdb->prefix . 'amst_accommodation_types', $property_id, 'active'), \ARRAY_A);
        $rooms = $wpdb->get_results($wpdb->prepare('SELECT id, accommodation_type_id, accommodation_number, floor, housekeeping_status
				FROM %i WHERE property_id = %d AND status = %s
				ORDER BY accommodation_type_id ASC, sort_order ASC, id ASC', $wpdb->prefix . 'amst_accommodations', $property_id, 'active'), \ARRAY_A);
        $rooms_by_type = array();
        foreach (\is_array($rooms) ? $rooms : array() as $room) {
            $rooms_by_type[(int) $room['accommodation_type_id']][] = array('id' => (int) $room['id'], 'accommodation_number' => (string) $room['accommodation_number'], 'floor' => isset($room['floor']) ? (string) $room['floor'] : null, 'housekeeping_status' => (string) $room['housekeeping_status']);
        }
        $result = array();
        foreach (\is_array($types) ? $types : array() as $type) {
            $id = (int) $type['id'];
            $result[] = array('id' => $id, 'name' => (string) $type['name'], 'base_occupancy' => (int) $type['base_occupancy'], 'max_occupancy' => (int) $type['max_occupancy'], 'max_adults' => (int) $type['max_adults'], 'max_children' => (int) $type['max_children'], 'buffer_nights_before' => (int) $type['buffer_nights_before'], 'buffer_nights_after' => (int) $type['buffer_nights_after'], 'accommodations' => $rooms_by_type[$id] ?? array());
        }
        return $result;
    }
    /**
     * Booking events with derived payment condition.
     *
     * @param int                                              $property_id Property scope.
     * @param DateTimeImmutable                                $from        Inclusive start.
     * @param DateTimeImmutable                                $to          Exclusive end.
     * @param string[]                                         $filters     Calendar status filters.
     * @param array<int, array{from: string, to: string}>|null $ranges Optional sparse demand ranges.
     *
     * @return array<int, array<string, mixed>>
     */
    private function booking_events(int $property_id, DateTimeImmutable $from, DateTimeImmutable $to, array $filters, ?array $ranges = null): array
    {
        $booking_statuses = self::booking_statuses_for_filters($filters);
        if (array() !== $filters && array() === $booking_statuses) {
            return array();
        }
        $rows = (new \AmeliaStay\Infrastructure\Persistence\Calendar\CalendarBookingEventQuery($this->wpdb))->run($property_id, $booking_statuses, $ranges ?? array(array('from' => $from->format('Y-m-d'), 'to' => $to->format('Y-m-d'))));
        $events = array();
        foreach ($rows as $row) {
            $event = $this->format_booking_event($row);
            if (array() === $filters || 'confirmed' !== $row['status'] || \in_array($event['calendar_status'], $filters, \true)) {
                $events[] = $event;
            }
        }
        return $events;
    }
    /**
     * Convert one booking query row to the public calendar event.
     *
     * @param array<string, mixed> $row Query row.
     *
     * @return array<string, mixed>
     */
    private function format_booking_event(array $row): array
    {
        $total = (int) $row['total_amount_cents'];
        $payment = new BookingPaymentCondition($total, (int) $row['paid_amount_cents'], (int) $row['refunded_amount_cents'], (int) ($row['adjustment_cents'] ?? 0));
        $status = (string) $row['status'];
        $calendar = 'confirmed' === $status ? $payment->calendar_status() : $status;
        $first_name = (string) ($row['first_name'] ?? '');
        $last_name = (string) ($row['last_name'] ?? '');
        $guest_name = \trim($first_name . ' ' . $last_name);
        if ('' === $guest_name) {
            $guest_name = \esc_html(\__('Deleted guest', 'amelia-stay'));
        }
        return array('kind' => 'booking', 'id' => (int) $row['id'], 'booking_number' => (string) $row['booking_number'], 'accommodation_type_id' => (int) $row['accommodation_type_id'], 'accommodation_id' => isset($row['accommodation_id']) ? (int) $row['accommodation_id'] : null, 'guest_id' => (int) $row['guest_id'], 'guest_name' => $guest_name, 'start_date' => (string) $row['check_in'], 'end_date' => (string) $row['check_out'], 'booking_status' => $status, 'calendar_status' => $calendar, 'payment_condition' => $payment->payment_condition(), 'paid_amount_cents' => (int) $row['paid_amount_cents'], 'refunded_amount_cents' => (int) $row['refunded_amount_cents'], 'net_collected_cents' => $payment->net_collected_cents, 'balance_due_cents' => $payment->balance_due_cents, 'total_amount_cents' => $total, 'currency' => (string) $row['currency'], 'source' => (string) $row['source'], 'hold_expires_at' => isset($row['hold_expires_at']) ? (string) $row['hold_expires_at'] : null);
    }
    /**
     * OOO/OOS service events.
     *
     * @param int                                              $property_id Property scope.
     * @param DateTimeImmutable                                $from        Inclusive start.
     * @param DateTimeImmutable                                $to          Exclusive end.
     * @param string[]                                         $filters     Calendar status filters.
     * @param array<int, array{from: string, to: string}>|null $ranges Optional sparse demand ranges.
     *
     * @return array<int, array<string, mixed>>
     */
    private function service_events(int $property_id, DateTimeImmutable $from, DateTimeImmutable $to, array $filters, ?array $ranges = null): array
    {
        $events = array();
        $periods = null === $ranges ? $this->periods->find_for_range($property_id, $from, $to) : $this->periods->find_for_ranges($property_id, $ranges);
        $conflicts = $this->periods->find_booking_conflicts_for_periods($periods);
        foreach ($periods as $period) {
            $status = $period->service_status->value;
            if (array() !== $filters && !\in_array($status, $filters, \true)) {
                continue;
            }
            $booking_conflicts = \array_map(static fn(array $conflict): int => (int) $conflict['id'], $conflicts[(int) $period->id] ?? array());
            $events[] = array('kind' => 'service_period', 'id' => (int) $period->id, 'accommodation_id' => $period->accommodation_id, 'calendar_status' => $status, 'service_status' => $status, 'inventory_impact' => $period->service_status->blocks_inventory() ? 'blocked' : 'advisory', 'reason' => $period->reason->value, 'notes' => $period->notes, 'start_date' => $period->start_date->format('Y-m-d'), 'end_date' => null !== $period->end_date ? $period->end_date->format('Y-m-d') : null, 'booking_conflicts' => \array_values($booking_conflicts));
        }
        return $events;
    }
    /**
     * Map public calendar filters to stored booking lifecycle statuses.
     *
     * @param string[] $filters Public calendar filters.
     *
     * @return string[]
     */
    private static function booking_statuses_for_filters(array $filters): array
    {
        if (array() === $filters) {
            return \array_merge(self::DIRECT_BOOKING_STATUSES, array('confirmed'));
        }
        $statuses = \array_values(\array_intersect(self::DIRECT_BOOKING_STATUSES, $filters));
        if (array() !== \array_intersect(self::DERIVED_CONFIRMED_STATUSES, $filters)) {
            $statuses[] = 'confirmed';
        }
        return $statuses;
    }
}
