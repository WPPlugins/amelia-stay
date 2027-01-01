<?php

/**
 * Port for atomic booking-number generation.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Booking\Service;

defined( 'ABSPATH' ) || exit;

use DateTimeImmutable;
use RuntimeException;
/**
 * Domain port — implemented in Infrastructure.
 */
interface BookingNumberGenerator
{
    /**
     * Generate a unique booking number within the current transaction.
     *
     * @param int               $property_id Property scope.
     * @param DateTimeImmutable $date        Arrival date used in the reference.
     *
     * @return string Format AS-YYYYMMDD-NNN.
     *
     * @throws RuntimeException On DB failure.
     */
    public function generate(int $property_id, DateTimeImmutable $date): string;
}
