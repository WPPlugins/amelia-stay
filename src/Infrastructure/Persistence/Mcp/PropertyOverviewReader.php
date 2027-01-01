<?php

/**
 * Persistence adapter for {@see PropertyOverviewReaderInterface}.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Persistence\Mcp;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Mcp\Port\PropertyOverviewReaderInterface;
use AmeliaStay\Domain\Availability\Port\ClockProviderInterface;
use AmeliaStay\Domain\Booking\ReadModel\BookingListCriteria;
use AmeliaStay\Infrastructure\Persistence\Booking\BookingListReader;
use AmeliaStay\Infrastructure\Persistence\Calendar\CalendarTimelineQuery;
/**
 * Reuses {@see BookingListReader} and {@see CalendarTimelineQuery} to supply daily overview metrics.
 */
final class PropertyOverviewReader implements PropertyOverviewReaderInterface
{
    /**
     * @var BookingListReader
     * @readonly
     */
    private BookingListReader $bookings;
    /**
     * @var CalendarTimelineQuery
     * @readonly
     */
    private CalendarTimelineQuery $timeline;
    /**
     * @var ClockProviderInterface
     * @readonly
     */
    private ClockProviderInterface $clock;
    /**
     * Constructor.
     *
     * @param BookingListReader      $bookings Booking list read model.
     * @param CalendarTimelineQuery  $timeline Calendar conflict read model.
     * @param ClockProviderInterface $clock    UTC clock.
     */
    public function __construct(BookingListReader $bookings, CalendarTimelineQuery $timeline, ClockProviderInterface $clock)
    {
        $this->bookings = $bookings;
        $this->timeline = $timeline;
        $this->clock = $clock;
    }
    /**
     * Read daily operational counters for a property.
     *
     * @param int    $property_id Property ID.
     * @param string $timezone    Property IANA timezone.
     * @param string $today       Local business date (YYYY-MM-DD).
     *
     * @return array{arriving_today: int, departing_today: int, in_house: int, needs_action: int, unassigned_upcoming: int, conflict_dates_count: int}
     */
    public function read_counts(int $property_id, string $timezone, string $today): array
    {
        $now = $this->clock->now();
        $arrivals = $this->bookings->page(new BookingListCriteria($property_id, array('view' => 'all', 'statuses' => array('confirmed', 'tentative', 'checked_in'), 'date_type' => 'check_in', 'date_from' => $today, 'date_to' => $today, 'per_page' => 1), $timezone, $now));
        $departures = $this->bookings->page(new BookingListCriteria($property_id, array('view' => 'all', 'statuses' => array('confirmed', 'checked_in', 'checked_out'), 'date_type' => 'check_out', 'date_from' => $today, 'date_to' => $today, 'per_page' => 1), $timezone, $now));
        $unassigned = $this->bookings->page(new BookingListCriteria($property_id, array('view' => 'upcoming', 'room_assignment' => 'unassigned', 'per_page' => 1), $timezone, $now));
        $view_counts = isset($arrivals['view_counts']) && \is_array($arrivals['view_counts']) ? $arrivals['view_counts'] : array();
        $conflicts = $this->timeline->conflicts($property_id);
        return array('arriving_today' => (int) ($arrivals['total'] ?? 0), 'departing_today' => (int) ($departures['total'] ?? 0), 'in_house' => (int) ($view_counts['in_house'] ?? 0), 'needs_action' => (int) ($view_counts['needs_action'] ?? 0), 'unassigned_upcoming' => (int) ($unassigned['total'] ?? 0), 'conflict_dates_count' => self::count_distinct_conflict_dates($conflicts));
    }
    /**
     * Count distinct calendar dates across capacity and fixed-room conflict collections.
     *
     * @param array<string, mixed> $conflicts Result of {@see CalendarTimelineQuery::conflicts()}.
     */
    private static function count_distinct_conflict_dates(array $conflicts): int
    {
        $dates = array();
        foreach (array('overbooking_conflicts', 'room_conflicts') as $bucket) {
            $rows = $conflicts[$bucket] ?? null;
            if (!\is_array($rows)) {
                continue;
            }
            foreach ($rows as $row) {
                if (\is_array($row) && isset($row['date']) && \is_string($row['date']) && '' !== $row['date']) {
                    $dates[$row['date']] = \true;
                }
            }
        }
        return \count($dates);
    }
}
