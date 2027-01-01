<?php

/**
 * Combines inventory and restriction closures into calendar days.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Availability\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Availability\ValueObject\AvailabilityCalendar;
use AmeliaStay\Domain\Availability\ValueObject\AvailabilityCalendarDay;
use AmeliaStay\Domain\Availability\ValueObject\NightlyInventorySnapshot;
use AmeliaStay\Domain\Availability\ValueObject\StayDateClosures;
use DateTimeImmutable;
use DateTimeZone;
/**
 * A day is open for arrival when one accommodation type has an open arrival and a free unit on
 * every night of its shortest allowed stay from that day; it is closed to departure when no
 * accommodation type lets a stay end on it.
 */
final class AvailabilityCalendarBuilder
{
    /**
     * Build one entry per day.
     *
     * @param DateTimeImmutable[]                  $dates     Every day of the requested range, ascending.
     * @param string                               $today     Property-local today (Y-m-d).
     * @param int[]                                $type_ids  In-scope accommodation types.
     * @param array<int, NightlyInventorySnapshot> $snapshots Inventory by accommodation type id; may be empty.
     * @param StayDateClosures                     $closures  Arrival and departure closures.
     */
    public function build(array $dates, string $today, array $type_ids, array $snapshots, StayDateClosures $closures): AvailabilityCalendar
    {
        $days = array();
        foreach ($dates as $date) {
            $key = $date->format('Y-m-d');
            $open = $key >= $today && $this->can_arrive($key, $type_ids, $snapshots, $closures, \false);
            $days[] = new AvailabilityCalendarDay($key, $open, $key <= $today || !$this->can_depart($key, $type_ids, $closures), !$open && $key >= $today && $this->can_arrive($key, $type_ids, $snapshots, $closures, \true));
        }
        return new AvailabilityCalendar($days);
    }
    /**
     * Whether one type lets a stay start on the day and has a free unit for its shortest stay.
     *
     * @param string                               $date      Day (Y-m-d).
     * @param int[]                                $type_ids  In-scope accommodation types.
     * @param array<int, NightlyInventorySnapshot> $snapshots Inventory by accommodation type id.
     * @param StayDateClosures                     $closures  Arrival and departure closures.
     * @param bool                                 $ignore_holds Whether to test availability after holds end.
     */
    private function can_arrive(string $date, array $type_ids, array $snapshots, StayDateClosures $closures, bool $ignore_holds): bool
    {
        foreach ($type_ids as $type_id) {
            $snapshot = $snapshots[$type_id] ?? null;
            if (null !== $snapshot && !$closures->arrival_closed($type_id, $date) && $this->free_for($snapshot, $date, $closures->arrival_nights($type_id, $date), $ignore_holds)) {
                return \true;
            }
        }
        return \false;
    }
    /**
     * Whether every night from the day on, for the given number of nights, has a free unit.
     *
     * @param NightlyInventorySnapshot $snapshot Inventory of one type.
     * @param string                   $date     First night (Y-m-d).
     * @param int                      $nights   Nights the stay lasts at least.
     * @param bool                     $ignore_holds Whether to test availability after holds end.
     */
    private function free_for(NightlyInventorySnapshot $snapshot, string $date, int $nights, bool $ignore_holds): bool
    {
        $night = new DateTimeImmutable($date, new DateTimeZone('UTC'));
        for ($i = 0; $i < $nights; $i++) {
            $key = $night->format('Y-m-d');
            if ($snapshot->remaining_on($key) <= 0 && !($ignore_holds && $snapshot->held_only_on($key))) {
                return \false;
            }
            $night = $night->modify('+1 day');
        }
        return \true;
    }
    /**
     * Whether one type lets a stay end on the day.
     *
     * @param string           $date     Day (Y-m-d).
     * @param int[]            $type_ids In-scope accommodation types.
     * @param StayDateClosures $closures Arrival and departure closures.
     */
    private function can_depart(string $date, array $type_ids, StayDateClosures $closures): bool
    {
        foreach ($type_ids as $type_id) {
            if (!$closures->departure_closed($type_id, $date)) {
                return \true;
            }
        }
        return \false;
    }
}
