<?php

/**
 * Units-only inventory check for a stay.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Availability\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Availability\Port\ClockProviderInterface;
use AmeliaStay\Domain\Availability\Repository\AvailabilityRepositoryInterface;
use AmeliaStay\Domain\Availability\ValueObject\NightlyInventoryLedgerOptions;
use DateInterval;
use DateTimeImmutable;
use DateTimeZone;
/**
 * Reads the nightly ledger the way the sellability check does, minus pricing and restrictions.
 */
final class StayUnitAvailability implements \AmeliaStay\Domain\Availability\Service\StayUnitAvailabilityInterface
{
    /**
     * @var AvailabilityRepositoryInterface
     */
    private AvailabilityRepositoryInterface $availability;
    /**
     * @var AccommodationTypeBufferLookup
     */
    private \AmeliaStay\Domain\Availability\Service\AccommodationTypeBufferLookup $buffers;
    /**
     * Shared nightly consumption source.
     *
     * @var NightlyInventoryLedger
     */
    private \AmeliaStay\Domain\Availability\Service\NightlyInventoryLedger $ledger;
    /**
     * Constructor.
     *
     * @param AvailabilityRepositoryInterface $availability Inventory queries and the type lock.
     * @param ClockProviderInterface          $clock        Current instant, for hold expiry.
     * @param AccommodationTypeBufferLookup   $buffers      Buffer nights of the type.
     */
    public function __construct(AvailabilityRepositoryInterface $availability, ClockProviderInterface $clock, \AmeliaStay\Domain\Availability\Service\AccommodationTypeBufferLookup $buffers)
    {
        $this->availability = $availability;
        $this->buffers = $buffers;
        $this->ledger = new \AmeliaStay\Domain\Availability\Service\NightlyInventoryLedger($availability, $clock);
    }
    /**
     * {@inheritDoc}
     *
     * @param int $property_id           Property scope.
     * @param int $accommodation_type_id Accommodation type.
     */
    public function lock(int $property_id, int $accommodation_type_id): void
    {
        $this->availability->lock_accommodations_for_update($property_id, $accommodation_type_id);
    }
    /**
     * {@inheritDoc}
     *
     * @param int               $property_id           Property scope.
     * @param int               $accommodation_type_id Accommodation type.
     * @param DateTimeImmutable $check_in              Arrival date.
     * @param DateTimeImmutable $check_out             Departure date (exclusive).
     * @param int|null          $exclude_booking_id    Booking left out of the booked counts.
     */
    public function has_free_unit(int $property_id, int $accommodation_type_id, DateTimeImmutable $check_in, DateTimeImmutable $check_out, ?int $exclude_booking_id): bool
    {
        $utc = new DateTimeZone('UTC');
        $check_in = $check_in->setTimezone($utc)->setTime(0, 0, 0);
        $check_out = $check_out->setTimezone($utc)->setTime(0, 0, 0);
        $buffers = $this->buffers->find($property_id, $accommodation_type_id);
        if (null === $buffers || $check_out <= $check_in) {
            return \false;
        }
        $snapshot = $this->ledger->snapshot($property_id, $accommodation_type_id, $check_in, $check_out->sub(new DateInterval('P1D')), $buffers['before'], $buffers['after'], new NightlyInventoryLedgerOptions(\true, $exclude_booking_id));
        $night = $check_in;
        while ($night < $check_out) {
            if ($snapshot->remaining_on($night->format('Y-m-d')) <= 0) {
                return \false;
            }
            $night = $night->add(new DateInterval('P1D'));
        }
        return \true;
    }
}
