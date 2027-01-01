<?php

/**
 * Single source of nightly inventory consumption.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Availability\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Availability\Port\ClockProviderInterface;
use AmeliaStay\Domain\Availability\Repository\AvailabilityRepositoryInterface;
use AmeliaStay\Domain\Availability\ValueObject\NightlyInventoryLedgerOptions;
use AmeliaStay\Domain\Availability\ValueObject\NightlyInventorySnapshot;
use DateTimeImmutable;
/**
 * Builds the per-night consumption every availability, calendar, conflict and
 * export computation shares, optionally scoped to one physical room: bookings (buffer-widened), checkout holds,
 * out-of-order accommodations and date blocks against the active accommodations.
 */
final class NightlyInventoryLedger
{
    /**
     * @var AvailabilityRepositoryInterface
     */
    private AvailabilityRepositoryInterface $availability;
    /**
     * @var ClockProviderInterface
     */
    private ClockProviderInterface $clock;
    /**
     * Constructor.
     *
     * @param AvailabilityRepositoryInterface $availability Inventory queries.
     * @param ClockProviderInterface          $clock        Current instant for hold expiry.
     */
    public function __construct(AvailabilityRepositoryInterface $availability, ClockProviderInterface $clock)
    {
        $this->availability = $availability;
        $this->clock = $clock;
    }
    /**
     * Snapshot for the inclusive night span [from, to_inclusive].
     *
     * @param int                                $property_id           Property id.
     * @param int                                $accommodation_type_id Accommodation type id.
     * @param DateTimeImmutable                  $from                  First hotel night (date-only UTC).
     * @param DateTimeImmutable                  $to_inclusive          Last hotel night (date-only UTC).
     * @param int                                $buffer_nights_before  Nights blocked before arrival of existing bookings.
     * @param int                                $buffer_nights_after   Nights blocked after departure of existing bookings.
     * @param NightlyInventoryLedgerOptions|null $options               Source selection; null uses the sellability defaults.
     */
    public function snapshot(int $property_id, int $accommodation_type_id, DateTimeImmutable $from, DateTimeImmutable $to_inclusive, int $buffer_nights_before, int $buffer_nights_after, ?NightlyInventoryLedgerOptions $options = null): NightlyInventorySnapshot
    {
        $options ??= new NightlyInventoryLedgerOptions();
        $active = $this->availability->count_active_accommodations($property_id, $accommodation_type_id, $options->accommodation_id);
        $booked = $this->availability->count_booked_accommodations_for_range($property_id, $accommodation_type_id, $from, $to_inclusive, $buffer_nights_before, $buffer_nights_after, $options->exclude_booking_id, $options->accommodation_id);
        $locked = $options->include_locks && null === $options->accommodation_id ? $this->availability->count_locked_accommodations_for_range($property_id, $accommodation_type_id, $from, $to_inclusive, $this->clock->now()) : array();
        $ooo = $this->availability->count_out_of_order_accommodations_for_range($property_id, $accommodation_type_id, $from, $to_inclusive, $options->accommodation_id);
        $blocks = $this->availability->count_external_blocks_for_range($property_id, $accommodation_type_id, $from, $to_inclusive, $options->accommodation_id);
        return new NightlyInventorySnapshot($active, $booked, $locked, $ooo, $blocks);
    }
}
