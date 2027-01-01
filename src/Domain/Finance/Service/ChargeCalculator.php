<?php

/**
 * Stateless tax/fee computation for an accommodation subtotal and ordered charge rules.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Finance\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\FinanceException;
use AmeliaStay\Domain\Finance\ValueObject\AccommodationNight;
use AmeliaStay\Domain\Finance\ValueObject\ChargeCalculationResult;
use AmeliaStay\Domain\Shared\ValueObject\Money;
use DateInterval;
use DateTimeImmutable;
/**
 * Pure domain service — no I/O.
 */
final class ChargeCalculator
{
    /**
     * Apply ordered charge rules to an accommodation subtotal.
     *
     * @param Money                          $accommodation_subtotal Accommodation charges before charges.
     * @param array                          $charge_rules            ChargeRule instances.
     * @param int                            $nights                  Length of stay nights.
     * @param int                            $adult_count             Adults.
     * @param int                            $child_count             Children.
     * @param int|null                       $accommodation_type_id   Accommodation type id.
     * @param DateTimeImmutable|null         $check_in                Stay check-in.
     * @param DateTimeImmutable|null         $check_out               Stay check-out.
     * @param array<int, AccommodationNight> $accommodation_nights    Actual hotel-night prices.
     *
     * @throws FinanceException When inputs or rules are invalid.
     */
    public function calculate(Money $accommodation_subtotal, array $charge_rules, int $nights, int $adult_count, int $child_count, ?int $accommodation_type_id = null, ?DateTimeImmutable $check_in = null, ?DateTimeImmutable $check_out = null, array $accommodation_nights = array()): ChargeCalculationResult
    {
        if ($nights < 0 || $adult_count < 0 || $child_count < 0) {
            throw new FinanceException('Nights and guest counts must be non-negative.', 'ameliastay_finance_charge_invalid_rate', 422, array());
        }
        $accommodation_nights = $this->dated_accommodation_nights($accommodation_subtotal, $check_in, $check_out, $accommodation_nights);
        if (array() !== $accommodation_nights) {
            return (new \AmeliaStay\Domain\Finance\Service\DateScopedChargeCalculator())->calculate($accommodation_subtotal, $charge_rules, $nights, $adult_count, $child_count, $accommodation_type_id, $check_in, $check_out, $accommodation_nights);
        }
        return (new \AmeliaStay\Domain\Finance\Service\AggregateChargeCalculator())->calculate($accommodation_subtotal, $charge_rules, $nights, $adult_count, $child_count, $accommodation_type_id, $check_in, $check_out);
    }
    /**
     * Preserve actual nightly lines or derive aggregate-only preview lines.
     *
     * @param Money                          $subtotal Accommodation subtotal.
     * @param DateTimeImmutable|null         $check_in Inclusive arrival date.
     * @param DateTimeImmutable|null         $check_out Exclusive departure date.
     * @param array<int, AccommodationNight> $nights   Actual nightly lines.
     *
     * @return array<int, AccommodationNight>
     */
    private function dated_accommodation_nights(Money $subtotal, ?DateTimeImmutable $check_in, ?DateTimeImmutable $check_out, array $nights): array
    {
        if (array() !== $nights || null === $check_in || null === $check_out || $check_out <= $check_in) {
            return $nights;
        }
        return $this->equal_accommodation_nights($subtotal, $check_in, $check_out);
    }
    /**
     * Build evenly apportioned hotel-night lines for aggregate-only previews.
     *
     * Booking flows pass their actual nightly rates. Finance charge previews only
     * have an aggregate subtotal, so this preserves that total while enabling the
     * same effective-date charge path.
     *
     * @param Money             $subtotal  Accommodation subtotal.
     * @param DateTimeImmutable $check_in  Inclusive arrival date.
     * @param DateTimeImmutable $check_out Exclusive departure date.
     *
     * @return array<int, AccommodationNight>
     */
    private function equal_accommodation_nights(Money $subtotal, DateTimeImmutable $check_in, DateTimeImmutable $check_out): array
    {
        $night_count = (int) $check_in->diff($check_out)->days;
        if ($night_count < 1) {
            return array();
        }
        $base_amount = intdiv($subtotal->amount_cents(), $night_count);
        $remaining = $subtotal->amount_cents();
        $current = $check_in;
        $result = array();
        for ($index = 0; $index < $night_count; $index++) {
            $amount = $index === $night_count - 1 ? $remaining : $base_amount;
            $remaining -= $amount;
            $result[] = new AccommodationNight($current->format('Y-m-d'), Money::from_minor_units($amount, $subtotal->currency()));
            $current = $current->add(new DateInterval('P1D'));
        }
        return $result;
    }
}
