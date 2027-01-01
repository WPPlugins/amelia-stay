<?php

/**
 * Booking amounts a cancellation policy is evaluated against.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Finance\ValueObject;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\FinanceException;
use AmeliaStay\Domain\Shared\ValueObject\CurrencyCode;
use AmeliaStay\Domain\Shared\ValueObject\Money;
use AmeliaStay\Domain\Shared\ValueObject\ValueObject;
/**
 * Pre-tax penalty basis, grand total for the deposit, first-night rate and night count.
 */
final class CancellationBasis implements ValueObject
{
    /**
     * Pre-tax accommodation subtotal after discounts.
     *
     * @var Money
     */
    private Money $booking_total;
    /**
     * Total including taxes and fees, used for the deposit.
     *
     * @var Money
     */
    private Money $grand_total;
    /**
     * First night's booked rate.
     *
     * @var Money
     */
    private Money $first_night;
    /**
     * Number of booked nights.
     *
     * @var int
     */
    private int $nights;
    /**
     * Constructor.
     *
     * @param Money $booking_total Pre-tax booking total.
     * @param Money $first_night   First night rate.
     * @param int   $nights        Booked nights.
     * @param Money $grand_total   Total including taxes and fees.
     *
     * @throws FinanceException When currencies differ or values are negative.
     */
    public function __construct(Money $booking_total, Money $first_night, int $nights, Money $grand_total)
    {
        if (!$booking_total->currency()->equals($first_night->currency()) || !$booking_total->currency()->equals($grand_total->currency())) {
            throw new FinanceException('Currency mismatch in finance calculation.', 'ameliastay_finance_invalid_field', 422, array('field' => 'currency'));
        }
        if ($booking_total->amount_cents() < 0 || $first_night->amount_cents() < 0 || $grand_total->amount_cents() < 0 || $nights < 0) {
            throw new FinanceException('Cancellation basis amounts must be non-negative.', 'ameliastay_finance_invalid_field', 422, array('field' => 'basis'));
        }
        $this->booking_total = $booking_total;
        $this->grand_total = $grand_total;
        $this->first_night = $first_night;
        $this->nights = $nights;
    }
    /**
     * Build from minor units.
     *
     * @param int          $booking_total_cents Pre-tax booking total.
     * @param int          $first_night_cents   First night rate.
     * @param int          $nights              Booked nights.
     * @param CurrencyCode $currency            Currency.
     * @param int          $grand_total_cents   Total including taxes and fees.
     *
     * @throws FinanceException When values are invalid.
     */
    public static function from_cents(int $booking_total_cents, int $first_night_cents, int $nights, CurrencyCode $currency, int $grand_total_cents): self
    {
        if ($booking_total_cents < 0 || $first_night_cents < 0 || $grand_total_cents < 0) {
            throw new FinanceException('Cancellation basis amounts must be non-negative.', 'ameliastay_finance_invalid_field', 422, array('field' => 'basis'));
        }
        return new self(Money::from_minor_units($booking_total_cents, $currency), Money::from_minor_units($first_night_cents, $currency), $nights, Money::from_minor_units($grand_total_cents, $currency));
    }
    /**
     * Pre-tax booking total.
     */
    public function booking_total(): Money
    {
        return $this->booking_total;
    }
    /**
     * Total including taxes and fees.
     */
    public function grand_total(): Money
    {
        return $this->grand_total;
    }
    /**
     * First night rate.
     */
    public function first_night(): Money
    {
        return $this->first_night;
    }
    /**
     * Booked nights.
     */
    public function nights(): int
    {
        return $this->nights;
    }
    /**
     * Basis currency.
     */
    public function currency(): CurrencyCode
    {
        return $this->booking_total->currency();
    }
    /**
     * Snapshot row shape (minor units).
     *
     * @return array{currency: string, booking_total_cents: int, grand_total_cents: int, first_night_cents: int, nights: int}
     */
    public function to_array(): array
    {
        return array('currency' => $this->currency()->value(), 'booking_total_cents' => $this->booking_total->amount_cents(), 'grand_total_cents' => $this->grand_total->amount_cents(), 'first_night_cents' => $this->first_night->amount_cents(), 'nights' => $this->nights);
    }
    /**
     * Structural equality comparison.
     *
     * @param object $other Other value.
     */
    public function equals(object $other): bool
    {
        return $other instanceof self && $this->booking_total->equals($other->booking_total) && $this->grand_total->equals($other->grand_total) && $this->first_night->equals($other->first_night) && $this->nights === $other->nights;
    }
}
