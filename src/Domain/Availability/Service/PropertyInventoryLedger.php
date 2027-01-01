<?php

/**
 * Nightly inventory for every accommodation type of a property in one pass.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Availability\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Availability\Port\ClockProviderInterface;
use AmeliaStay\Domain\Availability\Repository\CalendarAvailabilityRepositoryInterface;
use AmeliaStay\Domain\Availability\ValueObject\NightlyInventorySnapshot;
use DateTimeImmutable;
/**
 * Builds the same per-night snapshot as {@see NightlyInventoryLedger}, for many accommodation
 * types at once, from the property-wide batch reads: the number of reads does not depend on the
 * number of nights or types. Checked-out bookings are left out, as in the booking engine.
 */
final class PropertyInventoryLedger
{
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
     * @param CalendarAvailabilityRepositoryInterface $availability Property-wide inventory reads.
     * @param ClockProviderInterface                  $clock        Current instant for hold expiry.
     */
    public function __construct(CalendarAvailabilityRepositoryInterface $availability, ClockProviderInterface $clock)
    {
        $this->availability = $availability;
        $this->clock = $clock;
    }
    /**
     * Snapshots for the inclusive night span [from, to_inclusive], one per requested type.
     *
     * @param int               $property_id            Property id.
     * @param int[]             $accommodation_type_ids Accommodation types to report.
     * @param DateTimeImmutable $from                   First hotel night (date-only UTC).
     * @param DateTimeImmutable $to_inclusive           Last hotel night (date-only UTC).
     *
     * @return array<int, NightlyInventorySnapshot> Keyed by accommodation type id.
     */
    public function snapshots(int $property_id, array $accommodation_type_ids, DateTimeImmutable $from, DateTimeImmutable $to_inclusive): array
    {
        if (array() === $accommodation_type_ids) {
            return array();
        }
        $active = $this->availability->count_active_by_type($property_id);
        $booked = $this->availability->count_booked_by_type_for_range($property_id, $from, $to_inclusive, \false);
        $locked = $this->availability->count_locked_by_type_for_range($property_id, $from, $to_inclusive, $this->clock->now());
        $ooo = $this->availability->count_out_of_order_by_type_for_range($property_id, $from, $to_inclusive);
        $blocks = $this->availability->count_external_blocks_by_type_for_range($property_id, $from, $to_inclusive);
        $snapshots = array();
        foreach ($accommodation_type_ids as $type_id) {
            $type_id = (int) $type_id;
            $snapshots[$type_id] = new NightlyInventorySnapshot((int) ($active[$type_id] ?? 0), $booked[$type_id] ?? array(), $locked[$type_id] ?? array(), $ooo[$type_id] ?? array(), $blocks[$type_id] ?? array());
        }
        return $snapshots;
    }
}
