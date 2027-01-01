<?php

/**
 * Capacity-based conflict detection for date blocks.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Calendar;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\AccommodationType\Repository\AccommodationTypeRepositoryInterface;
use AmeliaStay\Domain\Availability\Port\ClockProviderInterface;
use AmeliaStay\Domain\Availability\Service\AccommodationTypeBufferLookup;
use AmeliaStay\Domain\Availability\Service\ContiguousNightRangeMerger;
use AmeliaStay\Domain\Availability\Service\NightlyInventoryLedger;
use AmeliaStay\Domain\Availability\ValueObject\NightlyInventoryLedgerOptions;
use DateInterval;
use DateTimeImmutable;
use DateTimeZone;
/**
 * A conflict exists only when bookings + out-of-order rooms + external blocks exceed
 * sellable capacity on a night (AMST-52). Conflicts are informational: this class never
 * writes anything. Checkout holds are not counted: a hold ends within minutes and is not a conflict.
 *
 * The requested window is clamped to the horizon `[today, today + HORIZON_DAYS)`:
 * past nights are not actionable and one very long block must not walk years of inventory.
 */
final class ExternalBlockCapacityConflictDetector
{
    /**
     * @var NightlyInventoryLedger
     */
    private NightlyInventoryLedger $ledger;
    /**
     * @var ClockProviderInterface
     */
    private ClockProviderInterface $clock;
    /**
     * Nights from today that conflict detection covers.
     */
    public const HORIZON_DAYS = 365;
    /**
     * Buffer-night lookup for the accommodation type.
     *
     * @var AccommodationTypeBufferLookup
     */
    private AccommodationTypeBufferLookup $buffers;
    /**
     * Constructor.
     *
     * @param NightlyInventoryLedger               $ledger              Shared nightly consumption source.
     * @param AccommodationTypeRepositoryInterface $accommodation_types Accommodation type reads (buffers).
     * @param ClockProviderInterface               $clock               Source of "today" for the horizon.
     */
    public function __construct(NightlyInventoryLedger $ledger, AccommodationTypeRepositoryInterface $accommodation_types, ClockProviderInterface $clock)
    {
        $this->ledger = $ledger;
        $this->clock = $clock;
        $this->buffers = new AccommodationTypeBufferLookup($accommodation_types);
    }
    /**
     * Contiguous night ranges where nightly consumption exceeds sellable capacity, within the horizon.
     *
     * @param int               $property_id           Property id.
     * @param int               $accommodation_type_id Accommodation type id.
     * @param DateTimeImmutable $from                  First night (inclusive, date-only UTC).
     * @param DateTimeImmutable $to_exclusive          Exclusive end date.
     *
     * @return list<array{from: string, to: string}> Half-open [from, to) ranges.
     */
    public function over_capacity_ranges(int $property_id, int $accommodation_type_id, DateTimeImmutable $from, DateTimeImmutable $to_exclusive): array
    {
        return ContiguousNightRangeMerger::merge(array_column($this->over_occupancy($property_id, $accommodation_type_id, $from, $to_exclusive, null), 'date'));
    }
    /**
     * Nights where one physical room is occupied beyond its sellable unit.
     *
     * @param int               $property_id Property scope.
     * @param int               $accommodation_type_id Accommodation type.
     * @param int               $accommodation_id Physical room.
     * @param DateTimeImmutable $from Inclusive first date.
     * @param DateTimeImmutable $to_exclusive Exclusive last date.
     * @return list<array{date:string,excess_units:int}>
     */
    public function room_over_occupancy(int $property_id, int $accommodation_type_id, int $accommodation_id, DateTimeImmutable $from, DateTimeImmutable $to_exclusive): array
    {
        return $this->over_occupancy($property_id, $accommodation_type_id, $from, $to_exclusive, $accommodation_id);
    }
    /**
     * Shared bounded ledger query for type or room scope.
     *
     * @param int               $property_id Property scope.
     * @param int               $accommodation_type_id Accommodation type.
     * @param DateTimeImmutable $from Inclusive first date.
     * @param DateTimeImmutable $to_exclusive Exclusive last date.
     * @param int|null          $accommodation_id Optional physical room.
     * @return list<array{date:string,excess_units:int}>
     */
    private function over_occupancy(int $property_id, int $accommodation_type_id, DateTimeImmutable $from, DateTimeImmutable $to_exclusive, ?int $accommodation_id): array
    {
        $utc = new DateTimeZone('UTC');
        $today = $this->clock->now()->setTimezone($utc)->setTime(0, 0, 0);
        $horizon = $today->add(new DateInterval('P' . (self::HORIZON_DAYS - 1) . 'D'));
        $first = \max($from->setTimezone($utc)->setTime(0, 0, 0), $today);
        $last_night = \min($to_exclusive->setTimezone($utc)->setTime(0, 0, 0)->sub(new DateInterval('P1D')), $horizon);
        if ($last_night < $first) {
            return array();
        }
        $buffers = $this->buffers->find($property_id, $accommodation_type_id);
        if (null === $buffers) {
            return array();
        }
        $snapshot = $this->ledger->snapshot($property_id, $accommodation_type_id, $first, $last_night, $buffers['before'], $buffers['after'], new NightlyInventoryLedgerOptions(\false, null, $accommodation_id));
        $nights = array();
        $cursor = $first;
        while ($cursor <= $last_night) {
            $key = $cursor->format('Y-m-d');
            if ($snapshot->remaining_on($key) < 0) {
                $nights[] = array('date' => $key, 'excess_units' => -$snapshot->remaining_on($key));
            }
            $cursor = $cursor->add(new DateInterval('P1D'));
        }
        return $nights;
    }
}
