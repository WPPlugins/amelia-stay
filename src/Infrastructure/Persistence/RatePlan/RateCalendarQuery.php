<?php

/**
 * Rate calendar query composed from shared read models.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Persistence\RatePlan;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Availability\Port\ClockProviderInterface;
use AmeliaStay\Domain\Exception\PricingException;
use AmeliaStay\Domain\RatePlan\Repository\PricingSnapshotRepositoryInterface;
use AmeliaStay\Domain\RatePlan\Service\PricingRevision;
use AmeliaStay\Domain\RatePlan\Service\RateCalendarProjector;
use AmeliaStay\Domain\Shared\ValueObject\DateRange;
use AmeliaStay\Infrastructure\Persistence\Calendar\CalendarTimelineStatisticsQuery;
use DateTimeZone;
/**
 * Inventory is read once per type/date, independently of selected rate plans.
 */
final class RateCalendarQuery
{
    /**
     * @var PricingSnapshotRepositoryInterface
     */
    private PricingSnapshotRepositoryInterface $sources;
    /**
     * @var CalendarTimelineStatisticsQuery
     */
    private CalendarTimelineStatisticsQuery $statistics;
    /**
     * @var ClockProviderInterface
     */
    private ClockProviderInterface $clock;
    /**
     * Constructor.
     *
     * @param PricingSnapshotRepositoryInterface $sources Pricing reads.
     * @param CalendarTimelineStatisticsQuery    $statistics Existing inventory statistics.
     * @param ClockProviderInterface             $clock Current instant.
     */
    public function __construct(PricingSnapshotRepositoryInterface $sources, CalendarTimelineStatisticsQuery $statistics, ClockProviderInterface $clock)
    {
        $this->sources = $sources;
        $this->statistics = $statistics;
        $this->clock = $clock;
    }
    /**
     * Fetch the calendar view using validated legacy grid parameters.
     *
     * @param int                  $property_id Property scope.
     * @param array<string, mixed> $params Grid parameters.
     * @param bool                 $include_occupancy Include property totals.
     * @return array<string, mixed>
     * @throws PricingException On oversized grid.
     */
    public function read(int $property_id, array $params, bool $include_occupancy): array
    {
        $range = DateRange::from_strings($params['start_date'], $params['end_date'], 90);
        $snapshot = $this->sources->read($property_id, $range);
        $types = $this->selected($snapshot['types'], $params['accommodation_type_ids'] ?? array());
        $plans = $this->selected($snapshot['plans'], $params['rate_plan_ids'] ?? array());
        if (count($types) * count($plans) * $range->days() > 50000) {
            throw new PricingException(esc_html__('Select fewer accommodation types or rate plans.', 'amelia-stay'), 'ameliastay_pricing_scope_too_large', 422);
        }
        $now = $this->clock->now();
        $today = $now->setTimezone(new DateTimeZone($snapshot['property']['timezone']))->format('Y-m-d');
        $stats = $this->statistics->run($property_id, $range->start(), $range->end()->modify('+1 day'), $this->active_types($snapshot['types']));
        return array('property_id' => $property_id, 'currency' => $snapshot['property']['base_currency'], 'timezone' => $snapshot['property']['timezone'], 'today' => $today, 'revision' => PricingRevision::of($snapshot, $params['start_date'], $params['end_date']), 'cells' => (new RateCalendarProjector())->cells($snapshot, $range, $today, $types, $plans), 'inventory' => array_intersect_key($stats['statistics'], array_flip($types)), 'inventory_observed_at' => $now->format('Y-m-d\TH:i:s\Z'), 'occupancy' => $include_occupancy ? $this->occupancy($stats['statistics'], $range) : null);
    }
    /**
     * Validate requested IDs against active property-owned records.
     *
     * @param array<int, array<string, mixed>> $rows Property records.
     * @param int[]                            $ids Requested identifiers.
     * @return int[]
     * @throws PricingException When the selection contains a foreign or deleted ID.
     */
    private function selected(array $rows, array $ids): array
    {
        $available = array_map('intval', array_column($this->active_types($rows), 'id'));
        if (array_diff($ids, $available)) {
            throw new PricingException(esc_html__('Selection does not belong to this property.', 'amelia-stay'), 'ameliastay_pricing_invalid_scope', 422);
        }
        return $ids ? array_values(array_unique($ids)) : $available;
    }
    /**
     * Exclude deleted resources; inactive plans remain visible to managers.
     *
     * @param array<int, array<string, mixed>> $rows Rows.
     * @return array<int, array<string, mixed>>
     */
    private function active_types(array $rows): array
    {
        return array_values(array_filter($rows, static fn(array $row): bool => 'deleted' !== $row['status'] && empty($row['deleted_at'])));
    }
    /**
     * Aggregate counts rather than averaging percentages or applying type filters.
     *
     * @param array<int, array<int, array<string, mixed>>> $statistics Statistics.
     * @param DateRange                                    $range Dates.
     * @return array<int, array<string, mixed>>
     */
    private function occupancy(array $statistics, DateRange $range): array
    {
        $totals = array();
        foreach ($range->each_day() as $day) {
            $totals[$day->format('Y-m-d')] = array('occupied_rooms' => 0, 'sellable_rooms' => 0);
        }
        foreach ($statistics as $days) {
            foreach ($days as $day) {
                $totals[$day['date']]['occupied_rooms'] += $day['occupied_rooms'];
                $totals[$day['date']]['sellable_rooms'] += $day['sellable_rooms'];
            }
        }
        $result = array();
        foreach ($totals as $date => $counts) {
            $result[] = array_merge(array('date' => $date), $counts, array('occupancy_percent' => $counts['sellable_rooms'] > 0 ? round(100 * $counts['occupied_rooms'] / $counts['sellable_rooms'], 2) : null));
        }
        return $result;
    }
}
