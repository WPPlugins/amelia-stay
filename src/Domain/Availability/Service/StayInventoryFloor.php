<?php

/**
 * Minimum remaining inventory across a stay window.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Availability\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Availability\Port\ClockProviderInterface;
use AmeliaStay\Domain\Availability\Repository\AvailabilityRepositoryInterface;
use AmeliaStay\Domain\Availability\ValueObject\AvailabilityQuery;
use AmeliaStay\Domain\Availability\ValueObject\AvailabilityReasons;
use AmeliaStay\Domain\Availability\ValueObject\AvailabilityResult;
use AmeliaStay\Domain\Availability\ValueObject\NightlyInventoryLedgerOptions;
use AmeliaStay\Domain\Availability\ValueObject\NightlyInventorySnapshot;
use AmeliaStay\Domain\Restriction\ValueObject\RestrictionViolation;
use DateInterval;
use DateTimeImmutable;
/**
 * Walks each night of the stay and returns the tightest available unit count.
 */
final class StayInventoryFloor implements \AmeliaStay\Domain\Availability\Service\StayInventoryFloorInterface
{
    /**
     * Inventory queries (buffer-free re-check for turnover conflicts).
     *
     * @var AvailabilityRepositoryInterface
     */
    private AvailabilityRepositoryInterface $availability;
    /**
     * Shared nightly consumption source.
     *
     * @var NightlyInventoryLedger
     */
    private \AmeliaStay\Domain\Availability\Service\NightlyInventoryLedger $ledger;
    /**
     * Constructor.
     *
     * @param AvailabilityRepositoryInterface $availability   Inventory queries.
     * @param ClockProviderInterface          $clock_provider Current instant provider.
     */
    public function __construct(AvailabilityRepositoryInterface $availability, ClockProviderInterface $clock_provider)
    {
        $this->availability = $availability;
        $this->ledger = new \AmeliaStay\Domain\Availability\Service\NightlyInventoryLedger($availability, $clock_provider);
    }
    /**
     * {@inheritDoc}
     *
     * @param AvailabilityQuery                                                             $query         Stay request.
     * @param array{check_in: DateTimeImmutable, check_out: DateTimeImmutable, nights: int} $stay          Normalised dates.
     * @param int                                                                           $buffer_nights_before Nights blocked before arrival of existing bookings.
     * @param int                                                                           $buffer_nights_after  Nights blocked after departure of existing bookings.
     * @return \AmeliaStay\Domain\Availability\ValueObject\AvailabilityResult|mixed[]
     */
    public function floor(AvailabilityQuery $query, array $stay, int $buffer_nights_before, int $buffer_nights_after)
    {
        $check_in = $stay['check_in'];
        $check_out = $stay['check_out'];
        $last_night = $check_out->sub(new DateInterval('P1D'));
        $snapshot = $this->ledger->snapshot($query->property_id, $query->accommodation_type_id, $check_in, $last_night, $buffer_nights_before, $buffer_nights_after, new NightlyInventoryLedgerOptions(\true, $query->context->exclude_booking_id));
        $min_remaining = $snapshot->active;
        $night = $check_in;
        $first_held = null;
        $first_hard = null;
        while ($night < $check_out) {
            $date = $night->format('Y-m-d');
            $remain = $snapshot->remaining_on($date);
            $min_remaining = min($min_remaining, $remain);
            if ($remain <= 0) {
                if ($snapshot->held_only_on($date)) {
                    $first_held ??= $night;
                } else {
                    $first_hard ??= $night;
                }
            }
            $night = $night->add(new DateInterval('P1D'));
        }
        $conflict = $first_hard ?? $first_held;
        if (null !== $conflict) {
            return $this->unavailable_inventory_result($query, $check_in, $last_night, $conflict, $snapshot, $buffer_nights_before, $buffer_nights_after);
        }
        return array('min_remaining' => $min_remaining);
    }
    /**
     * Distinguish true sell-out from preparation/turnover buffer conflicts.
     *
     * @param AvailabilityQuery        $query                Availability request.
     * @param DateTimeImmutable        $check_in             Inclusive arrival date.
     * @param DateTimeImmutable        $last_night           Last requested hotel night.
     * @param DateTimeImmutable        $conflict_night       Night that failed.
     * @param NightlyInventorySnapshot $snapshot             Nightly consumption for the stay.
     * @param int                      $buffer_nights_before Preparation nights.
     * @param int                      $buffer_nights_after  Turnover nights.
     */
    private function unavailable_inventory_result(AvailabilityQuery $query, DateTimeImmutable $check_in, DateTimeImmutable $last_night, DateTimeImmutable $conflict_night, NightlyInventorySnapshot $snapshot, int $buffer_nights_before, int $buffer_nights_after): AvailabilityResult
    {
        $conflict_date = $conflict_night->format('Y-m-d');
        $locked = $snapshot->locked_on($conflict_date);
        $ooo = $snapshot->ooo_on($conflict_date);
        $blocks = $snapshot->blocks_on($conflict_date);
        $reason = AvailabilityReasons::NO_ACCOMMODATIONS;
        $detail = array('held' => $snapshot->held_only_on($conflict_date), 'sellable_units' => $snapshot->active, 'locked_units' => $locked, 'ooo_units' => $ooo, 'ical_block_units' => $blocks);
        if (!$detail['held'] && ($buffer_nights_before > 0 || $buffer_nights_after > 0)) {
            $without_buffers = $this->availability->count_booked_accommodations_for_range($query->property_id, $query->accommodation_type_id, $check_in, $last_night, 0, 0, $query->context->exclude_booking_id);
            $booked_without_buffers = (int) ($without_buffers[$conflict_date] ?? 0);
            if ($snapshot->active - $booked_without_buffers - $locked - $ooo - $blocks > 0) {
                $reason = AvailabilityReasons::BUFFER_NIGHT_CONFLICT;
                $detail['buffer_nights_before'] = $buffer_nights_before;
                $detail['buffer_nights_after'] = $buffer_nights_after;
            }
        }
        return AvailabilityResult::create_unavailable(0, array(new RestrictionViolation($reason, $conflict_night, $detail)), $reason);
    }
}
