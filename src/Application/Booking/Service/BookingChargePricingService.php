<?php

/**
 * Shared booking charge quote service.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Booking\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Booking\DTO\BookingChargeQuote;
use AmeliaStay\Domain\Finance\Port\ChargeCalculationResultSerializerInterface;
use AmeliaStay\Domain\Finance\ValueObject\AccommodationNight;
use AmeliaStay\Domain\Finance\ValueObject\ChargeCalculationResult;
use AmeliaStay\Domain\Availability\ValueObject\NightlyRateAmount;
use AmeliaStay\Domain\Shared\ValueObject\CurrencyCode;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
use AmeliaStay\Domain\Shared\ValueObject\Money;
use DateTimeImmutable;
/**
 * Calculates Taxes & Fees for booking quote/create/modify flows.
 */
final class BookingChargePricingService
{
    /**
     * @var BookingChargeLockPorts
     */
    private \AmeliaStay\Application\Booking\Service\BookingChargeLockPorts $tax_locks;
    /**
     * @var ChargeCalculationResultSerializerInterface
     */
    private ChargeCalculationResultSerializerInterface $serializer;
    /**
     * Constructor.
     *
     * @param BookingChargeLockPorts                     $tax_locks Tax rule and calculator ports.
     * @param ChargeCalculationResultSerializerInterface $serializer Snapshot serializer.
     */
    public function __construct(\AmeliaStay\Application\Booking\Service\BookingChargeLockPorts $tax_locks, ChargeCalculationResultSerializerInterface $serializer)
    {
        $this->tax_locks = $tax_locks;
        $this->serializer = $serializer;
    }
    /**
     * Quote charge rules for a booking stay.
     *
     * @param int                           $property_id                  Property scope.
     * @param int                           $accommodation_subtotal_cents Accommodation subtotal in minor units.
     * @param string                        $currency                     ISO currency code.
     * @param DateTimeImmutable             $check_in                     Arrival date.
     * @param DateTimeImmutable             $check_out                    Departure date.
     * @param int                           $adults                       Adults.
     * @param int                           $children                     Children.
     * @param int                           $accommodation_type_id         Accommodation type id.
     * @param array<int, NightlyRateAmount> $nightly_rates Actual nightly amounts.
     */
    public function quote(int $property_id, int $accommodation_subtotal_cents, string $currency, DateTimeImmutable $check_in, DateTimeImmutable $check_out, int $adults, int $children, int $accommodation_type_id, array $nightly_rates = array()): BookingChargeQuote
    {
        return $this->quote_with_rules($this->tax_locks->charge_rules->find_by_property(new EntityId($property_id), \true), $accommodation_subtotal_cents, $currency, $check_in, $check_out, $adults, $children, $accommodation_type_id, $nightly_rates);
    }
    /**
     * Quote a stay against charge rules the caller already loaded.
     *
     * Same calculation as {@see self::quote()}; a caller that prices many stays of one
     * property loads the active rules once and passes them here.
     *
     * @param array<int, \AmeliaStay\Domain\Finance\Entity\ChargeRule> $rules Active charge rules of the property.
     * @param int                                                      $accommodation_subtotal_cents Accommodation subtotal in minor units.
     * @param string                                                   $currency ISO currency code.
     * @param DateTimeImmutable                                        $check_in Arrival date.
     * @param DateTimeImmutable                                        $check_out Departure date.
     * @param int                                                      $adults Adults.
     * @param int                                                      $children Children.
     * @param int                                                      $accommodation_type_id Accommodation type id.
     * @param array<int, NightlyRateAmount>                            $nightly_rates Actual nightly amounts.
     */
    public function quote_with_rules(array $rules, int $accommodation_subtotal_cents, string $currency, DateTimeImmutable $check_in, DateTimeImmutable $check_out, int $adults, int $children, int $accommodation_type_id, array $nightly_rates = array()): BookingChargeQuote
    {
        $currency_code = new CurrencyCode($currency);
        $accommodation_subtotal = Money::from_minor_units($accommodation_subtotal_cents, $currency_code);
        $nights = (int) $check_in->diff($check_out)->days;
        $accommodation_nights = $this->accommodation_nights($nightly_rates, $accommodation_subtotal_cents, $currency_code);
        $result = $this->tax_locks->tax_calc->calculate($accommodation_subtotal, $rules, $nights, $adults, $children, $accommodation_type_id, $check_in, $check_out, $accommodation_nights);
        return $this->quote_from_result($result);
    }
    /**
     * Snapshot and public lines of a calculation made elsewhere, such as a stored calculation
     * repeated for other guest counts.
     *
     * @param ChargeCalculationResult $result Calculation.
     */
    public function quote_from_result(ChargeCalculationResult $result): BookingChargeQuote
    {
        return new BookingChargeQuote($result, $this->serializer->serialize($result), $this->charge_lines($result->lines()));
    }
    /**
     * A booking's stored calculation, or null when its snapshot cannot be read exactly.
     *
     * @param string|null $snapshot Stored `charge_snapshot` JSON.
     * @param string      $currency Booking currency.
     */
    public function stored(?string $snapshot, string $currency): ?ChargeCalculationResult
    {
        return $this->serializer->deserialize($snapshot, $currency);
    }
    /**
     * Normalize booking nightly lines to the final accommodation subtotal.
     *
     * Coupon-adjusted subtotals are apportioned across original nightly weights so
     * date-scoped charges remain correct without changing the booking total.
     *
     * @param array<int, NightlyRateAmount> $nightly_rates Nightly lines.
     * @param int                           $subtotal_cents Final accommodation subtotal.
     * @param CurrencyCode                  $currency       Currency.
     *
     * @return array<int, AccommodationNight>
     */
    private function accommodation_nights(array $nightly_rates, int $subtotal_cents, CurrencyCode $currency): array
    {
        if (array() === $nightly_rates) {
            return array();
        }
        $weights = array();
        $total = 0;
        foreach ($nightly_rates as $line) {
            if (!$line instanceof NightlyRateAmount) {
                return array();
            }
            $weights[] = $line->amount_cents();
            $total += $line->amount_cents();
        }
        $remaining = $subtotal_cents;
        $last = \count($nightly_rates) - 1;
        $result = array();
        foreach ($nightly_rates as $index => $line) {
            $amount = $index === $last ? $remaining : $this->apportioned_amount($subtotal_cents, $weights[$index], $total, \count($nightly_rates));
            $remaining -= $amount;
            $result[] = new AccommodationNight($line->date(), Money::from_minor_units($amount, $currency));
        }
        return $result;
    }
    /**
     * Deterministic proportional allocation with an equal-share fallback.
     *
     * @param int $subtotal_cents Final subtotal.
     * @param int $weight         Current nightly weight.
     * @param int $total_weight   Total nightly weight.
     * @param int $line_count     Nightly line count.
     */
    private function apportioned_amount(int $subtotal_cents, int $weight, int $total_weight, int $line_count): int
    {
        if ($total_weight > 0) {
            return intdiv($subtotal_cents * $weight, $total_weight);
        }
        return intdiv($subtotal_cents, $line_count);
    }
    /**
     * Public-safe line shape using minor-unit money values.
     *
     * @param array<int, \AmeliaStay\Domain\Finance\ValueObject\ChargeBreakdownLine> $lines Lines.
     *
     * @return array<int, array<string, mixed>>
     */
    private function charge_lines(array $lines): array
    {
        $serialized = array();
        foreach ($lines as $line) {
            $serialized[] = array_merge(array('rule_id' => $line->rule_id(), 'rule_name' => $line->rule_name(), 'kind' => $line->kind()->value(), 'charge_type' => $line->charge_type(), 'is_inclusive' => $line->is_inclusive(), 'base_amount_cents' => $line->base_amount()->amount_cents(), 'charge_amount_cents' => $line->amount()->amount_cents(), 'tax_amount_cents' => $line->amount()->amount_cents()), $line->calculation());
        }
        return $serialized;
    }
}
