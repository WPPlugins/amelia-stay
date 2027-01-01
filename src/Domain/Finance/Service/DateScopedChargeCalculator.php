<?php

/**
 * Applies ordered charge rules to actual priced hotel nights.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Finance\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\FinanceException;
use AmeliaStay\Domain\Finance\Entity\ChargeRule;
use AmeliaStay\Domain\Finance\ValueObject\AccommodationNight;
use AmeliaStay\Domain\Finance\ValueObject\ChargeCalculationResult;
use AmeliaStay\Domain\Finance\ValueObject\ChargeKind;
use AmeliaStay\Domain\Finance\ValueObject\ChargeType;
use AmeliaStay\Domain\Finance\ValueObject\PercentageBase;
use AmeliaStay\Domain\Shared\Service\CurrencyMinorUnits;
use AmeliaStay\Domain\Shared\ValueObject\Money;
use DateTimeImmutable;
/**
 * Pure helper for per-hotel-night effective-date charge calculations.
 *
 * Every charge line is rounded half up to the currency's smallest unit (whole yen for JPY,
 * {@see CurrencyMinorUnits}), so the folio adds up to what the gateway charges.
 */
final class DateScopedChargeCalculator
{
    /**
     * Calculate charges against actual hotel-night prices.
     *
     * @param Money                          $accommodation_subtotal Accommodation subtotal.
     * @param array<int, ChargeRule>         $charge_rules          Ordered charge candidates.
     * @param int                            $nights                 Complete booking LOS.
     * @param int                            $adult_count            Adults.
     * @param int                            $child_count            Children.
     * @param int|null                       $accommodation_type_id  Accommodation type.
     * @param DateTimeImmutable|null         $check_in               Arrival.
     * @param DateTimeImmutable|null         $check_out              Departure.
     * @param array<int, AccommodationNight> $accommodation_nights   Priced hotel nights.
     */
    public function calculate(Money $accommodation_subtotal, array $charge_rules, int $nights, int $adult_count, int $child_count, ?int $accommodation_type_id, ?DateTimeImmutable $check_in, ?DateTimeImmutable $check_out, array $accommodation_nights): ChargeCalculationResult
    {
        $night_amounts = $this->normalize_nights($accommodation_subtotal, $accommodation_nights);
        $rules = $this->sorted_active_rules($charge_rules, $accommodation_type_id, $check_in, $check_out);
        $context = new \AmeliaStay\Domain\Finance\Service\DateScopedChargeContext($accommodation_subtotal, $night_amounts);
        $context->set_inclusive_tax_by_date($this->inclusive_tax_by_date($rules, $nights, $night_amounts, $context->currency()));
        foreach ($rules as $rule) {
            if ($rule->behaviour->is_exempt_for_stay($nights)) {
                continue;
            }
            $eligible_dates = $this->eligible_dates($rule, \array_keys($night_amounts));
            if (array() === $eligible_dates) {
                continue;
            }
            $this->apply_rule($rule, $eligible_dates, $adult_count, $child_count, $context);
        }
        return $context->result();
    }
    /**
     * Validate and normalize the nightly amount map.
     *
     * @param Money                          $subtotal Accommodation subtotal.
     * @param array<int, AccommodationNight> $nights  Priced nights.
     *
     * @return array<string, int>
     *
     * @throws FinanceException When a nightly line is invalid.
     */
    private function normalize_nights(Money $subtotal, array $nights): array
    {
        $amounts = array();
        $total = 0;
        foreach ($nights as $night) {
            if (!$night instanceof AccommodationNight) {
                throw new FinanceException('Invalid accommodation night instance.', 'ameliastay_finance_charge_invalid_type', 422, array());
            }
            if (!$night->amount()->currency()->equals($subtotal->currency())) {
                throw new FinanceException('Accommodation night currency must match the subtotal currency.', 'ameliastay_finance_currency_mismatch', 422, array());
            }
            if (isset($amounts[$night->date()])) {
                throw new FinanceException('Accommodation night dates must be unique.', 'ameliastay_finance_charge_invalid_date', 422, array('date' => \esc_html($night->date())));
            }
            $amounts[$night->date()] = $night->amount()->amount_cents();
            $total += $night->amount()->amount_cents();
        }
        \ksort($amounts);
        if ($total !== $subtotal->amount_cents()) {
            throw new FinanceException('Accommodation night amounts must equal the accommodation subtotal.', 'ameliastay_finance_charge_invalid_rate', 422, array('nightly_total_cents' => (int) $total, 'subtotal_cents' => (int) $subtotal->amount_cents()));
        }
        return $amounts;
    }
    /**
     * Sort active rules using their persisted calculation order.
     *
     * @param array                  $charge_rules         ChargeRule candidates.
     * @param int|null               $accommodation_type_id Accommodation type.
     * @param DateTimeImmutable|null $check_in             Arrival.
     * @param DateTimeImmutable|null $check_out            Departure.
     *
     * @return array<int, ChargeRule>
     *
     * @throws FinanceException When a rule has an invalid type.
     */
    private function sorted_active_rules(array $charge_rules, ?int $accommodation_type_id, ?DateTimeImmutable $check_in, ?DateTimeImmutable $check_out): array
    {
        $active = array();
        foreach ($charge_rules as $rule) {
            if (!$rule instanceof ChargeRule) {
                throw new FinanceException('Invalid charge rule instance.', 'ameliastay_finance_charge_invalid_type', 422, array());
            }
            if ($rule->behaviour->is_active && $rule->applies_to_stay($accommodation_type_id, $check_in, $check_out)) {
                $active[] = $rule;
            }
        }
        \usort($active, static function (ChargeRule $left, ChargeRule $right): int {
            if ($left->sort_order() !== $right->sort_order()) {
                return $left->sort_order() <=> $right->sort_order();
            }
            $left_id = null !== $left->id() ? $left->id()->to_int() : 0;
            $right_id = null !== $right->id() ? $right->id()->to_int() : 0;
            return $left_id <=> $right_id;
        });
        return $active;
    }
    /**
     * Dates eligible for a rule's effective window and percentage night limit.
     *
     * @param ChargeRule         $rule       Charge rule.
     * @param array<int, string> $stay_dates Hotel-night dates.
     *
     * @return array<int, string>
     */
    private function eligible_dates(ChargeRule $rule, array $stay_dates): array
    {
        $data = $rule->to_api_array();
        $starts = \is_string($data['starts_at']) ? $data['starts_at'] : null;
        $ends = \is_string($data['ends_at']) ? $data['ends_at'] : null;
        $eligible = \array_values(\array_filter($stay_dates, static fn(string $date): bool => (null === $starts || $date >= $starts) && (null === $ends || $date <= $ends)));
        if (ChargeType::PercentageOfAccommodation() === $rule->charge_type()) {
            return \array_slice($eligible, 0, $rule->behaviour->chargeable_nights(\count($eligible)));
        }
        return $eligible;
    }
    /**
     * Apply one eligible rule.
     *
     * @param ChargeRule              $rule           Rule.
     * @param array<int, string>      $eligible_dates Eligible hotel-night dates.
     * @param int                     $adult_count    Adults.
     * @param int                     $child_count    Children.
     * @param DateScopedChargeContext $context        Mutable calculation context.
     */
    private function apply_rule(ChargeRule $rule, array $eligible_dates, int $adult_count, int $child_count, \AmeliaStay\Domain\Finance\Service\DateScopedChargeContext $context): void
    {
        if (ChargeType::PercentageOfAccommodation() === $rule->charge_type()) {
            $this->apply_percentage_rule($rule, $eligible_dates, $context);
            return;
        }
        $this->apply_flat_rule($rule, $eligible_dates, $adult_count, $child_count, $context);
    }
    /**
     * Apply a percentage rule to eligible nightly accommodation.
     *
     * @param ChargeRule              $rule           Rule.
     * @param array<int, string>      $eligible_dates Eligible dates.
     * @param DateScopedChargeContext $context        Calculation context.
     */
    private function apply_percentage_rule(ChargeRule $rule, array $eligible_dates, \AmeliaStay\Domain\Finance\Service\DateScopedChargeContext $context): void
    {
        $data = $rule->to_api_array();
        $rate = (float) $data['rate_percent'] / 100.0;
        $exclude_inclusive = !$rule->behaviour->is_inclusive && PercentageBase::NetAccommodation() === $rule->percentage_base();
        $base_by_date = $context->percentage_base_by_date($eligible_dates, !$rule->behaviour->is_inclusive && $rule->behaviour->is_compound, $exclude_inclusive);
        $base_cents = \array_sum($base_by_date);
        $calculation = $this->calculation_metadata($rule, \count($eligible_dates));
        if ($rule->behaviour->is_inclusive) {
            $amount = self::included_tax($base_cents, $rate, $context->currency());
            $context->add_line($rule, \true, $base_cents, $amount, $calculation);
            $context->add_inclusive_tax($amount);
            return;
        }
        $amount = \AmeliaStay\Domain\Finance\Service\ChargeAmounts::exclusive_percentage($base_cents, (string) $data['rate_percent'], $context->currency());
        $context->add_line($rule, \false, $base_cents, $amount, $calculation);
        if (ChargeKind::Fee() === $rule->kind()) {
            $context->add_fee($amount);
            return;
        }
        $context->add_exclusive_tax($amount, $eligible_dates, $base_by_date);
    }
    /**
     * Apply a flat rule to eligible hotel nights.
     *
     * @param ChargeRule              $rule           Rule.
     * @param array<int, string>      $eligible_dates Eligible dates.
     * @param int                     $adult_count    Adults.
     * @param int                     $child_count    Children.
     * @param DateScopedChargeContext $context        Calculation context.
     */
    private function apply_flat_rule(ChargeRule $rule, array $eligible_dates, int $adult_count, int $child_count, \AmeliaStay\Domain\Finance\Service\DateScopedChargeContext $context): void
    {
        $charged_dates = $this->charged_dates($rule, $eligible_dates);
        $data = $rule->to_api_array();
        switch ($rule->charge_type()) {
            case ChargeType::FlatPerPersonPerNight():
                $amount = $this->per_person_cents($data, \count($charged_dates), $adult_count, $child_count);
                break;
            case ChargeType::FlatPerPerson():
                $amount = $this->per_person_cents($data, 1, $adult_count, $child_count);
                break;
            case ChargeType::FlatPerAccommodationNight():
                $amount = (int) $data['amount_cents'] * \count($charged_dates);
                break;
            default:
                $amount = (int) $data['amount_cents'];
                break;
        }
        $amount = CurrencyMinorUnits::round($amount, $context->currency());
        $context->add_line($rule, \false, $amount, $amount, $this->calculation_metadata($rule, \count($charged_dates)));
        if (ChargeKind::Fee() === $rule->kind()) {
            $context->add_fee($amount);
            return;
        }
        $context->add_exclusive_tax($amount, $charged_dates);
    }
    /**
     * Apply max_nights_charged only to night-based rules.
     *
     * @param ChargeRule         $rule           Rule.
     * @param array<int, string> $eligible_dates Eligible dates.
     *
     * @return array<int, string>
     */
    private function charged_dates(ChargeRule $rule, array $eligible_dates): array
    {
        if (ChargeType::FlatPerPersonPerNight() !== $rule->charge_type() && ChargeType::FlatPerAccommodationNight() !== $rule->charge_type()) {
            return array($eligible_dates[0]);
        }
        $count = $rule->behaviour->chargeable_nights(\count($eligible_dates));
        return \array_slice($eligible_dates, 0, $count);
    }
    /**
     * Calculate a per-person-per-night flat amount.
     *
     * @param array<string, mixed> $data         Rule API data.
     * @param int                  $nights       Charged nights.
     * @param int                  $adult_count  Adults.
     * @param int                  $child_count  Children.
     */
    private function per_person_cents(array $data, int $nights, int $adult_count, int $child_count): int
    {
        return \AmeliaStay\Domain\Finance\Service\ChargeAmounts::per_person(!empty($data['applies_to_adults']) ? (int) $data['adult_amount_cents'] : 0, !empty($data['applies_to_children']) ? (int) $data['child_amount_cents'] : 0, $nights, $adult_count, $child_count);
    }
    /**
     * Build public metadata used to explain a calculation.
     *
     * @param ChargeRule $rule           Rule.
     * @param int        $charged_nights Eligible charged nights.
     *
     * @return array<string, mixed>
     */
    private function calculation_metadata(ChargeRule $rule, int $charged_nights): array
    {
        $data = $rule->to_api_array();
        return array('rate_percent' => $data['rate_percent'], 'unit_amount_cents' => $data['amount_cents'], 'adult_unit_amount_cents' => $data['adult_amount_cents'], 'child_unit_amount_cents' => $data['child_amount_cents'], 'applies_to_adults' => (bool) $data['applies_to_adults'], 'applies_to_children' => (bool) $data['applies_to_children'], 'charged_nights' => $charged_nights, 'percentage_base' => $rule->percentage_base()->value, 'is_compound' => $rule->behaviour->is_compound);
    }
    /**
     * Calculate all applicable inclusive-tax deductions independently of display order.
     *
     * @param array<int, ChargeRule> $rules         Ordered rules.
     * @param int                    $nights        Complete booking LOS.
     * @param array<string, int>     $night_amounts Gross accommodation by date.
     * @param string                 $currency      ISO 4217 currency.
     *
     * @return array<string, int>
     */
    private function inclusive_tax_by_date(array $rules, int $nights, array $night_amounts, string $currency): array
    {
        $inclusive_by_date = \array_fill_keys(\array_keys($night_amounts), 0);
        foreach ($rules as $rule) {
            if (ChargeType::PercentageOfAccommodation() !== $rule->charge_type() || !$rule->behaviour->is_inclusive || $rule->behaviour->is_exempt_for_stay($nights)) {
                continue;
            }
            $rate = (float) $rule->to_api_array()['rate_percent'] / 100.0;
            foreach ($this->eligible_dates($rule, \array_keys($night_amounts)) as $date) {
                $gross = $night_amounts[$date];
                $inclusive_by_date[$date] += self::included_tax($gross, $rate, $currency);
            }
        }
        return $inclusive_by_date;
    }
    /**
     * Tax included in a gross amount.
     *
     * Currencies with a minor unit keep the long-standing rule: the net is rounded half up to a
     * hundredth and the tax is the rest (`gross - round( gross / ( 1 + rate ) )`), so their
     * amounts are unchanged. A currency with no minor unit (JPY) rounds the tax itself half up to
     * a whole unit, once, from the unrounded quotient.
     *
     * @param int    $gross    Gross amount in hundredths.
     * @param float  $rate     Tax rate (0.1 for 10%).
     * @param string $currency ISO 4217 currency.
     */
    public static function included_tax(int $gross, float $rate, string $currency): int
    {
        $step = CurrencyMinorUnits::step($currency);
        if ($step <= 1) {
            return $gross - (int) \round($gross / (1.0 + $rate));
        }
        return CurrencyMinorUnits::round_float_to_step($gross * $rate / (1.0 + $rate), $step);
    }
}
