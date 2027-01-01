<?php

/**
 * Calendar timeline daily statistics projection.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Persistence\Calendar;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Availability\Port\ClockProviderInterface;
use AmeliaStay\Domain\Availability\Repository\CalendarAvailabilityRepositoryInterface;
use DateInterval;
use DateTimeImmutable;
/**
 * Builds daily operational statistics without coupling the REST controller to availability SQL.
 */
final class CalendarTimelineStatisticsQuery
{
    /**
     * @var object
     */
    private object $wpdb;
    /**
     * @var CalendarAvailabilityRepositoryInterface
     */
    private CalendarAvailabilityRepositoryInterface $availability;
    /**
     * @var ClockProviderInterface
     */
    private ClockProviderInterface $clock;
    /**
     * Constructor.
     *
     * @param object                                  $wpdb         WordPress database connection.
     * @param CalendarAvailabilityRepositoryInterface $availability Availability reads.
     * @param ClockProviderInterface                  $clock         Current instant provider.
     */
    public function __construct(object $wpdb, CalendarAvailabilityRepositoryInterface $availability, ClockProviderInterface $clock)
    {
        $this->wpdb = $wpdb;
        $this->availability = $availability;
        $this->clock = $clock;
    }
    /**
     * Build daily statistics and capacity conflicts for active accommodation types.
     *
     * @param int                              $property_id Property scope.
     * @param DateTimeImmutable                $from        Inclusive start.
     * @param DateTimeImmutable                $to          Exclusive end.
     * @param array<int, array<string, mixed>> $resources   Timeline resource rows.
     * @param int|null                         $rate_plan_id Explicit display plan, when still eligible.
     *
     * @return array{
     *   base_rate_plan: array{status: 'resolved', rate_plan_id: int, rate_plan_name: string}|array{status: 'no_root'|'multiple_roots'},
     *   rate_plans: array<int, array{id: int, name: string, parent_rate_plan_id: int|null}>,
     *   statistics: array<int, array<int, array<string, mixed>>>,
     *   conflicts: array<int, array{date: string, accommodation_type_id: int, excess_units: int}>
     * }
     */
    public function run(int $property_id, DateTimeImmutable $from, DateTimeImmutable $to, array $resources, ?int $rate_plan_id = null): array
    {
        if ($to <= $from || array() === $resources) {
            return array('base_rate_plan' => array('status' => 'no_root'), 'rate_plans' => array(), 'statistics' => array(), 'conflicts' => array());
        }
        $rate_plans = $this->rate_plans($property_id);
        $base_rate_plan = $this->resolve_rate_plan($rate_plans, $rate_plan_id);
        $last_night = $to->sub(new DateInterval('P1D'));
        $rates = 'resolved' === $base_rate_plan['status'] ? $this->nightly_rates($property_id, $base_rate_plan['rate_plan_id'], $from, $to) : array();
        $occupied = $this->occupied_nights($property_id, $from, $to);
        $active = $this->availability->count_active_by_type($property_id);
        $booked = $this->availability->count_booked_by_type_for_range($property_id, $from, $last_night);
        $locked = $this->availability->count_locked_by_type_for_range($property_id, $from, $last_night, $this->clock->now());
        $blocked = $this->availability->count_out_of_order_by_type_for_range($property_id, $from, $last_night);
        $external = $this->availability->count_external_blocks_by_type_for_range($property_id, $from, $last_night);
        $statistics = array();
        $conflicts = array();
        foreach ($resources as $resource) {
            $type_id = (int) $resource['id'];
            $statistics[$type_id] = $this->type_statistics($type_id, $from, $to, (int) ($active[$type_id] ?? 0), array('booked' => $booked[$type_id] ?? array(), 'locked' => $locked[$type_id] ?? array(), 'blocked' => $blocked[$type_id] ?? array(), 'external' => $external[$type_id] ?? array(), 'occupied' => $occupied, 'rates' => $rates), $conflicts);
        }
        return array('base_rate_plan' => $base_rate_plan, 'rate_plans' => $rate_plans, 'statistics' => $statistics, 'conflicts' => $conflicts);
    }
    /**
     * Read only shortage nights, without rates or full daily statistics.
     *
     * @param int               $property_id Property scope.
     * @param DateTimeImmutable $from        Inclusive start.
     * @param DateTimeImmutable $to          Exclusive end.
     *
     * @return array<int, array{date: string, accommodation_type_id: int, excess_units: int}>
     */
    public function conflicts(int $property_id, DateTimeImmutable $from, DateTimeImmutable $to): array
    {
        return $this->conflicts_for_ranges($property_id, array(array('from' => $from->format('Y-m-d'), 'to' => $to->format('Y-m-d'))));
    }
    /**
     * Reuse capacity only within this operation; never cache mutable inventory between calls.
     *
     * @param int                                         $property_id Property scope.
     * @param array<int, array{from: string, to: string}> $ranges Ordered, merged demand ranges.
     *
     * @return array<int, array{date: string, accommodation_type_id: int, excess_units: int}>
     */
    public function conflicts_for_ranges(int $property_id, array $ranges): array
    {
        if (array() === $ranges) {
            return array();
        }
        $active = $this->availability->count_active_by_type($property_id);
        $result = array();
        foreach ($ranges as $range) {
            foreach ($this->range_conflicts($property_id, $range, $active) as $night) {
                $result[] = $night;
            }
        }
        return $result;
    }
    /**
     * Read demand only for occupied ranges, avoiding expansion through empty years.
     *
     * @param int                             $property_id Property scope.
     * @param array{from: string, to: string} $range       Half-open range.
     * @param array<int, int>                 $active      Physical capacity by type.
     *
     * @return array<int, array{date: string, accommodation_type_id: int, excess_units: int}>
     */
    private function range_conflicts(int $property_id, array $range, array $active): array
    {
        $from = new DateTimeImmutable($range['from']);
        $last = (new DateTimeImmutable($range['to']))->sub(new DateInterval('P1D'));
        $booked = $this->availability->count_booked_by_type_for_range($property_id, $from, $last);
        $locked = $this->availability->count_locked_by_type_for_range($property_id, $from, $last, $this->clock->now());
        $blocked = $this->availability->count_out_of_order_by_type_for_range($property_id, $from, $last);
        $external = $this->availability->count_external_blocks_by_type_for_range($property_id, $from, $last);
        $result = array();
        foreach ($this->demand_keys($booked, $locked, $external) as $type_id) {
            $count = (int) ($active[$type_id] ?? 0);
            $dates = $this->demand_keys($booked[$type_id] ?? array(), $locked[$type_id] ?? array(), $external[$type_id] ?? array());
            foreach ($dates as $date) {
                $excess = (int) ($booked[$type_id][$date] ?? 0) + (int) ($locked[$type_id][$date] ?? 0) + (int) ($blocked[$type_id][$date] ?? 0) + (int) ($external[$type_id][$date] ?? 0) - $count;
                if ($excess > 0) {
                    $result[] = array('date' => $date, 'accommodation_type_id' => (int) $type_id, 'excess_units' => $excess);
                }
            }
        }
        return $result;
    }
    /**
     * Distinct keys across demand maps (types or dates), in first-seen order.
     *
     * @param array<int|string, mixed> ...$maps Demand maps keyed by type id or date.
     *
     * @return array<int, int|string>
     */
    private function demand_keys(array ...$maps): array
    {
        $keys = array();
        foreach ($maps as $map) {
            $keys = \array_merge($keys, \array_keys($map));
        }
        return \array_values(\array_unique($keys));
    }
    /**
     * Build statistics for one accommodation type.
     *
     * @param int                              $type_id    Accommodation type id.
     * @param DateTimeImmutable                $from       Inclusive start.
     * @param DateTimeImmutable                $to         Exclusive end.
     * @param int                              $active     Active physical rooms.
     * @param array<string, mixed>             $maps       Count and rate maps.
     * @param array<int, array<string, mixed>> $conflicts  Conflict accumulator.
     *
     * @return array<int, array<string, mixed>>
     */
    private function type_statistics(int $type_id, DateTimeImmutable $from, DateTimeImmutable $to, int $active, array $maps, array &$conflicts): array
    {
        $result = array();
        $day = $from;
        while ($day < $to) {
            $date = $day->format('Y-m-d');
            $ooo = (int) ($maps['blocked'][$date] ?? 0);
            $blocks = (int) ($maps['external'][$date] ?? 0);
            $remaining = $active - (int) ($maps['booked'][$date] ?? 0) - (int) ($maps['locked'][$date] ?? 0) - $ooo - $blocks;
            $capacity = \max(0, $active - $ooo);
            $used = (int) ($maps['occupied'][$type_id][$date] ?? 0) + $blocks;
            $occupancy = $capacity > 0 ? \round($used / $capacity * 100, 2) : null;
            if ($remaining < 0) {
                $conflicts[] = array('date' => $date, 'accommodation_type_id' => $type_id, 'excess_units' => \abs($remaining));
            }
            $result[] = array('date' => $date, 'rooms_left' => \max(0, $remaining), 'physical_overbooked_rooms' => \max(0, -$remaining), 'physical_rooms_left' => \max(0, $remaining), 'occupied_rooms' => $used, 'external_block_units' => $blocks, 'sellable_rooms' => $capacity, 'occupancy_percent' => $occupancy, 'base_nightly_rate' => $maps['rates'][$type_id][$date] ?? null);
            $day = $day->add(new DateInterval('P1D'));
        }
        return $result;
    }
    /**
     * List active public base and derived plans eligible for the calendar display.
     *
     * @param int $property_id Property scope.
     *
     * @return array<int, array{id: int, name: string, parent_rate_plan_id: int|null}>
     */
    private function rate_plans(int $property_id): array
    {
        $wpdb = $this->wpdb;
        $rows = $wpdb->get_results($wpdb->prepare('SELECT id, name, parent_rate_plan_id FROM %i
				WHERE property_id = %d AND status = %s AND is_public = 1
				ORDER BY sort_order ASC, id ASC', $wpdb->prefix . 'amst_rate_plans', $property_id, 'active'), \ARRAY_A);
        return \array_map(static fn(array $row): array => array('id' => (int) $row['id'], 'name' => (string) $row['name'], 'parent_rate_plan_id' => isset($row['parent_rate_plan_id']) ? (int) $row['parent_rate_plan_id'] : null), \is_array($rows) ? $rows : array());
    }
    /**
     * Resolve eligible plans explicitly, or prefer the single base plan automatically.
     *
     * @param array<int, array{id: int, name: string, parent_rate_plan_id: int|null}> $plans Eligible plans.
     * @param int|null                                                                $selected_id Explicit display selection.
     * @return array{status: 'resolved', rate_plan_id: int, rate_plan_name: string}|array{status: 'no_root'|'multiple_roots'}
     */
    private function resolve_rate_plan(array $plans, ?int $selected_id): array
    {
        foreach ($plans as $plan) {
            if ($selected_id === $plan['id'] || 1 === \count($plans)) {
                return $this->resolved_rate_plan($plan);
            }
        }
        $roots = \array_values(\array_filter($plans, static fn(array $plan): bool => null === $plan['parent_rate_plan_id']));
        if (1 === \count($roots)) {
            return $this->resolved_rate_plan($roots[0]);
        }
        return array('status' => array() === $roots ? 'no_root' : 'multiple_roots');
    }
    /**
     * Build the display metadata without changing the plan or its stored prices.
     *
     * @param array{id: int, name: string, parent_rate_plan_id: int|null} $plan Selected plan.
     * @return array{status: 'resolved', rate_plan_id: int, rate_plan_name: string}
     */
    private function resolved_rate_plan(array $plan): array
    {
        return array('status' => 'resolved', 'rate_plan_id' => $plan['id'], 'rate_plan_name' => $plan['name']);
    }
    /**
     * Effective nightly prices for the selected base or derived plan.
     *
     * @param int               $property_id Property scope.
     * @param int               $rate_plan_id Resolved display rate plan.
     * @param DateTimeImmutable $from        Inclusive start.
     * @param DateTimeImmutable $to          Exclusive end.
     *
     * @return array<int, array<string, array{amount_cents: int, currency: string}>>
     */
    private function nightly_rates(int $property_id, int $rate_plan_id, DateTimeImmutable $from, DateTimeImmutable $to): array
    {
        $wpdb = $this->wpdb;
        $rows = $wpdb->get_results($wpdb->prepare('SELECT accommodation_type_id, date, amount_adjusted_cents AS amount_cents, currency
				FROM %i
				WHERE property_id = %d AND rate_plan_id = %d AND date >= %s AND date < %s', $wpdb->prefix . 'amst_nightly_rates', $property_id, $rate_plan_id, $from->format('Y-m-d'), $to->format('Y-m-d')), \ARRAY_A);
        $result = array();
        foreach (\is_array($rows) ? $rows : array() as $row) {
            $result[(int) $row['accommodation_type_id']][(string) $row['date']] = array('amount_cents' => (int) $row['amount_cents'], 'currency' => (string) $row['currency']);
        }
        return $result;
    }
    /**
     * Actual occupied nights by accommodation type and date.
     *
     * @param int               $property_id Property scope.
     * @param DateTimeImmutable $from        Inclusive start.
     * @param DateTimeImmutable $to          Exclusive end.
     *
     * @return array<int, array<string, int>>
     */
    private function occupied_nights(int $property_id, DateTimeImmutable $from, DateTimeImmutable $to): array
    {
        $wpdb = $this->wpdb;
        $rows = $wpdb->get_results($wpdb->prepare("SELECT accommodation_type_id, check_in, check_out FROM %i\n\t\t\t\tWHERE property_id = %d AND deleted_at IS NULL\n\t\t\t\t\tAND status IN ('tentative','confirmed','checked_in','checked_out')\n\t\t\t\t\tAND (status != 'tentative' OR hold_expires_at IS NULL OR hold_expires_at > UTC_TIMESTAMP())\n\t\t\t\t\tAND check_in < %s AND check_out > %s", $wpdb->prefix . 'amst_bookings', $property_id, $to->format('Y-m-d'), $from->format('Y-m-d')), \ARRAY_A);
        $result = array();
        foreach (\is_array($rows) ? $rows : array() as $row) {
            $start = new DateTimeImmutable(\max((string) $row['check_in'], $from->format('Y-m-d')));
            $end = new DateTimeImmutable(\min((string) $row['check_out'], $to->format('Y-m-d')));
            $day = $start;
            while ($day < $end) {
                $date = $day->format('Y-m-d');
                $id = (int) $row['accommodation_type_id'];
                $result[$id][$date] = (int) ($result[$id][$date] ?? 0) + 1;
                $day = $day->add(new DateInterval('P1D'));
            }
        }
        return $result;
    }
}
