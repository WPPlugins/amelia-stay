<?php

/**
 * What a booking owes before any money is counted.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Booking\ValueObject;

defined( 'ABSPATH' ) || exit;

/**
 * The obligation that collected money is compared with.
 *
 * A cancelled or no-show booking owes the fees recorded for it in the obligation
 * ledger (AMST-181), paid or not; any other booking owes its stay price. Balance
 * adjustments lower either without counting as money received (AMST-159).
 */
final class BookingAmountOwed
{
    /**
     * Amount owed in minor units, never negative.
     *
     * @var int
     * @readonly
     */
    public int $amount_cents;
    /**
     * Resolve the obligation.
     *
     * @param BookingStatus $status           Booking status.
     * @param int           $stay_total_cents Booking total in minor units.
     * @param int           $fee_cents        Cancellation and no-show fees recorded on the booking.
     * @param int           $adjustment_cents Balance adjustments recorded on the booking.
     */
    public function __construct(\AmeliaStay\Domain\Booking\ValueObject\BookingStatus $status, int $stay_total_cents, int $fee_cents, int $adjustment_cents)
    {
        $owed = self::owes_fees($status) ? \max(0, $fee_cents) : $stay_total_cents;
        $this->amount_cents = \max(0, $owed - \max(0, $adjustment_cents));
    }
    /**
     * Whether the booking owes its recorded fees rather than the stay price.
     *
     * @param BookingStatus $status Booking status.
     */
    public static function owes_fees(\AmeliaStay\Domain\Booking\ValueObject\BookingStatus $status): bool
    {
        return \AmeliaStay\Domain\Booking\ValueObject\BookingStatus::Cancelled() === $status || \AmeliaStay\Domain\Booking\ValueObject\BookingStatus::NoShow() === $status;
    }
}
