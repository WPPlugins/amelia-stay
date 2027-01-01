<?php

/**
 * Length-of-stay pricing support.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Booking\DTO;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Booking\Entity\Booking;
use AmeliaStay\Domain\Booking\ValueObject\LosDiscountSnapshot;
/** Shared read shape; existing bookings never consult current plan settings. */
final class BookingLosDiscountFields
{
    /**
     * Read a stored booking.
     *
     * @param Booking $booking Aggregate.
     * @return array<string,mixed>
     */
    public static function from_booking(Booking $booking): array
    {
        return self::from_snapshot(LosDiscountSnapshot::from_json($booking->snapshots->los_discount), $booking->items->subtotal_cents());
    }
    /**
     * Serialize an optional frozen result.
     *
     * @param LosDiscountSnapshot|null $snapshot Frozen result.
     * @param int                      $gross Gross nightly subtotal for legacy bookings and manual overrides.
     * @return array<string,mixed>
     */
    public static function from_snapshot(?LosDiscountSnapshot $snapshot, int $gross): array
    {
        $applied = null;
        if (null !== $snapshot && null !== $snapshot->applied) {
            $applied = array_merge(array('type' => $snapshot->configuration->type()), $snapshot->applied, array('amount_cents' => $snapshot->discount_cents));
        }
        return array('accommodation_subtotal_before_discount_cents' => $gross, 'los_discount' => $applied);
    }
}
