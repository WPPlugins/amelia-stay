<?php

/**
 * Contract for computing minimum remaining inventory across stay nights.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Availability\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Availability\ValueObject\AvailabilityQuery;
use AmeliaStay\Domain\Availability\ValueObject\AvailabilityResult;
use DateTimeImmutable;
/**
 * Returns the tightest remaining unit count across all nights of a stay.
 */
interface StayInventoryFloorInterface
{
    /**
     * Computes the minimum remaining inventory across all stay nights.
     *
     * @param AvailabilityQuery                                                             $query         Stay request.
     * @param array{check_in: DateTimeImmutable, check_out: DateTimeImmutable, nights: int} $stay          Normalised dates.
     * @param int                                                                           $buffer_nights_before Nights blocked before arrival of existing bookings.
     * @param int                                                                           $buffer_nights_after  Nights blocked after departure of existing bookings.
     *
     * @return AvailabilityResult|array{min_remaining: int}
     */
    public function floor(AvailabilityQuery $query, array $stay, int $buffer_nights_before, int $buffer_nights_after);
}
