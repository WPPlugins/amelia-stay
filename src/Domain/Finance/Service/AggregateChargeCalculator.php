<?php

/**
 * Aggregate-only charge calculation fallback.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Finance\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\FinanceException;
use AmeliaStay\Domain\Finance\Entity\ChargeRule;
use AmeliaStay\Domain\Finance\ValueObject\AccommodationNight;
use AmeliaStay\Domain\Finance\ValueObject\ChargeBreakdownLine;
use AmeliaStay\Domain\Finance\ValueObject\ChargeCalculationResult;
use AmeliaStay\Domain\Finance\ValueObject\ChargeKind;
use AmeliaStay\Domain\Finance\ValueObject\ChargeType;
use AmeliaStay\Domain\Finance\ValueObject\PercentageBase;
use AmeliaStay\Domain\Shared\Service\CurrencyMinorUnits;
use AmeliaStay\Domain\Shared\ValueObject\CurrencyCode;
use AmeliaStay\Domain\Shared\ValueObject\Money;
use DateTimeImmutable;
/**
 * Handles callers that cannot provide dated hotel-night price lines.
 */
final class AggregateChargeCalculator
{
    /**
     * Calculate ordered aggregate charges.
     *
     * @param Money                  $subtotal Accommodation subtotal.
     * @param array                  $rules Charge rules.
     * @param int                    $nights Length of stay.
     * @param int                    $adult_count Adults.
     * @param int                    $child_count Children.
     * @param int|null               $accommodation_type_id Accommodation type id.
     * @param DateTimeImmutable|null $check_in Check-in date.
     * @param DateTimeImmutable|null $check_out Check-out date.
     */
    public function calculate(Money $subtotal, array $rules, int $nights, int $adult_count, int $child_count, ?int $accommodation_type_id, ?DateTimeImmutable $check_in, ?DateTimeImmutable $check_out): ChargeCalculationResult
    {
        $sorted = $this->sorted_active_rules($rules, $accommodation_type_id, $check_in, $check_out);
        if ($nights > 0 && $this->has_percentage_night_limit($sorted)) {
            return $this->calculate_capped_preview($subtotal, $sorted, $nights, $adult_count, $child_count);
        }
        $accumulator = new \AmeliaStay\Domain\Finance\Service\AggregateChargeAccumulator($subtotal->currency(), $this->applicable_inclusive_tax_cents($sorted, $subtotal, $nights));
        foreach ($sorted as $rule) {
            $this->apply_rule($rule, $subtotal, $nights, array('adult_count' => $adult_count, 'child_count' => $child_count), $accumulator);
        }
        return $accumulator->result($subtotal);
    }
    /**
     * Check whether an undated preview needs a per-night tax ledger.
     *
     * @param array<int, ChargeRule> $rules Applicable rules.
     */
    private function has_percentage_night_limit(array $rules): bool
    {
        foreach ($rules as $rule) {
            if (ChargeType::PercentageOfAccommodation() === $rule->charge_type() && null !== $rule->behaviour->max_nights_charged) {
                return \true;
            }
        }
        return \false;
    }
    /**
     * Reuse nightly calculations for capped previews without actual hotel dates.
     *
     * Scope was already filtered above. Synthetic dates represent night positions
     * only; remove effective dates so they cannot filter this relative ledger.
     * Distribute the subtotal like dated previews, with remainder on the last night.
     *
     * @param Money                  $subtotal Accommodation subtotal.
     * @param array<int, ChargeRule> $rules Applicable rules.
     * @param int                    $nights Stay nights.
     * @param int                    $adults Adult count.
     * @param int                    $children Child count.
     */
    private function calculate_capped_preview(Money $subtotal, array $rules, int $nights, int $adults, int $children): ChargeCalculationResult
    {
        $relative_rules = \array_map(static function (ChargeRule $rule): ChargeRule {
            $data = $rule->to_api_array();
            $data['starts_at'] = null;
            $data['ends_at'] = null;
            $data['applies_to_all_accommodation_types'] = \true;
            return ChargeRule::from_array($data);
        }, $rules);
        $nightly = array();
        $base = \intdiv($subtotal->amount_cents(), $nights);
        $remaining = $subtotal->amount_cents();
        $start = new DateTimeImmutable('2000-01-01');
        for ($index = 0; $index < $nights; $index++) {
            $amount = $index === $nights - 1 ? $remaining : $base;
            $remaining -= $amount;
            $nightly[] = new AccommodationNight($start->modify('+' . $index . ' days')->format('Y-m-d'), Money::from_minor_units($amount, $subtotal->currency()));
        }
        return (new \AmeliaStay\Domain\Finance\Service\DateScopedChargeCalculator())->calculate($subtotal, $relative_rules, $nights, $adults, $children, null, null, null, $nightly);
    }
    /**
     * Get applicable rules in configured calculation order.
     *
     * @param array                  $rules Charge rules.
     * @param int|null               $accommodation_type_id Accommodation type id.
     * @param DateTimeImmutable|null $check_in Check-in.
     * @param DateTimeImmutable|null $check_out Check-out.
     *
     * @return array<int, ChargeRule>
     *
     * @throws FinanceException When a rule has an invalid type.
     */
    private function sorted_active_rules(array $rules, ?int $accommodation_type_id, ?DateTimeImmutable $check_in, ?DateTimeImmutable $check_out): array
    {
        $active = array();
        foreach ($rules as $rule) {
            if (!$rule instanceof ChargeRule) {
                throw new FinanceException('Invalid charge rule instance.', 'ameliastay_finance_charge_invalid_type', 422, array());
            }
            if ($rule->behaviour->is_active && $rule->applies_to_stay($accommodation_type_id, $check_in, $check_out)) {
                $active[] = $rule;
            }
        }
        \usort($active, static function (ChargeRule $first, ChargeRule $second): int {
            if ($first->sort_order() === $second->sort_order()) {
                $first_id = null !== $first->id() ? $first->id()->to_int() : 0;
                $second_id = null !== $second->id() ? $second->id()->to_int() : 0;
                return $first_id <=> $second_id;
            }
            return $first->sort_order() <=> $second->sort_order();
        });
        return $active;
    }
    /**
     * Apply one ordered rule.
     *
     * @param ChargeRule                 $rule Rule.
     * @param Money                      $subtotal Accommodation subtotal.
     * @param int                        $nights Length of stay.
     * @param array<string, int>         $guest_counts Guest counts.
     * @param AggregateChargeAccumulator $accumulator Totals.
     */
    private function apply_rule(ChargeRule $rule, Money $subtotal, int $nights, array $guest_counts, \AmeliaStay\Domain\Finance\Service\AggregateChargeAccumulator $accumulator): void
    {
        if ($rule->behaviour->is_exempt_for_stay($nights)) {
            return;
        }
        if (ChargeType::PercentageOfAccommodation() === $rule->charge_type()) {
            $this->apply_percentage_rule($rule, $subtotal, $accumulator);
            return;
        }
        $this->apply_flat_rule($rule, $subtotal->currency(), $nights, $guest_counts['adult_count'] ?? 0, $guest_counts['child_count'] ?? 0, $accumulator);
    }
    /**
     * Apply a percentage rule.
     *
     * @param ChargeRule                 $rule        Rule.
     * @param Money                      $subtotal    Accommodation subtotal.
     * @param AggregateChargeAccumulator $accumulator Totals.
     */
    private function apply_percentage_rule(ChargeRule $rule, Money $subtotal, \AmeliaStay\Domain\Finance\Service\AggregateChargeAccumulator $accumulator): void
    {
        $rate = (float) $rule->to_api_array()['rate_percent'] / 100.0;
        if ($rule->behaviour->is_inclusive) {
            $gross_cents = $subtotal->amount_cents();
            $amount = Money::from_minor_units(\AmeliaStay\Domain\Finance\Service\DateScopedChargeCalculator::included_tax($gross_cents, $rate, $subtotal->currency()->value()), $subtotal->currency());
            $accumulator->lines[] = $this->line($rule, \true, $subtotal, $amount);
            $accumulator->inclusive_taxes_total = $accumulator->inclusive_taxes_total->add($amount);
            return;
        }
        $base_cents = $subtotal->amount_cents();
        if (PercentageBase::NetAccommodation() === $rule->percentage_base()) {
            $base_cents = \max(0, $base_cents - $accumulator->included_tax_cents);
        }
        if ($rule->behaviour->is_compound) {
            $base_cents += $accumulator->exclusive_tax_cents;
        }
        $base = Money::from_minor_units($base_cents, $subtotal->currency());
        $amount = $base->multiply($rate);
        $accumulator->lines[] = $this->line($rule, \false, $base, $amount);
        $this->add_exclusive_amount($rule, $amount, $accumulator);
    }
    /**
     * Apply a flat rule.
     *
     * @param ChargeRule                 $rule         Rule.
     * @param CurrencyCode               $currency     Property currency.
     * @param int                        $nights       Stay nights.
     * @param int                        $adult_count  Adults.
     * @param int                        $child_count  Children.
     * @param AggregateChargeAccumulator $accumulator Totals.
     */
    private function apply_flat_rule(ChargeRule $rule, CurrencyCode $currency, int $nights, int $adult_count, int $child_count, \AmeliaStay\Domain\Finance\Service\AggregateChargeAccumulator $accumulator): void
    {
        $chargeable_nights = $rule->behaviour->chargeable_nights($nights);
        $data = $rule->to_api_array();
        switch ($rule->charge_type()) {
            case ChargeType::FlatPerPersonPerNight():
                $amount = $this->per_person_amount($rule, $currency, $chargeable_nights, $adult_count, $child_count);
                break;
            case ChargeType::FlatPerPerson():
                $amount = $this->per_person_amount($rule, $currency, 1, $adult_count, $child_count);
                break;
            case ChargeType::FlatPerAccommodationNight():
                $amount = Money::from_minor_units((int) $data['amount_cents'], $currency)->multiply((float) $chargeable_nights);
                break;
            default:
                $amount = Money::from_minor_units((int) $data['amount_cents'], $currency);
                break;
        }
        $amount = Money::from_minor_units(CurrencyMinorUnits::round($amount->amount_cents(), $currency->value()), $currency);
        $charged_nights = \in_array($rule->charge_type(), array(ChargeType::FlatPerPersonPerNight(), ChargeType::FlatPerAccommodationNight()), \true) ? $chargeable_nights : 1;
        $accumulator->lines[] = $this->line($rule, \false, $amount, $amount, $charged_nights);
        $this->add_exclusive_amount($rule, $amount, $accumulator);
    }
    /**
     * Add an exclusive tax or fee.
     *
     * @param ChargeRule                 $rule         Rule.
     * @param Money                      $amount       Calculated amount.
     * @param AggregateChargeAccumulator $accumulator Totals.
     */
    private function add_exclusive_amount(ChargeRule $rule, Money $amount, \AmeliaStay\Domain\Finance\Service\AggregateChargeAccumulator $accumulator): void
    {
        if (ChargeKind::Fee() === $rule->kind()) {
            $accumulator->fees_total = $accumulator->fees_total->add($amount);
            return;
        }
        $accumulator->exclusive_tax_cents += $amount->amount_cents();
        $accumulator->exclusive_taxes_total = $accumulator->exclusive_taxes_total->add($amount);
    }
    /**
     * Calculate per-person amount.
     *
     * @param ChargeRule   $rule        Rule.
     * @param CurrencyCode $currency    Property currency.
     * @param int          $nights      Charged nights.
     * @param int          $adult_count Adults.
     * @param int          $child_count Children.
     */
    private function per_person_amount(ChargeRule $rule, CurrencyCode $currency, int $nights, int $adult_count, int $child_count): Money
    {
        $data = $rule->to_api_array();
        $adult_factor = !empty($data['applies_to_adults']) ? $adult_count * $nights : 0;
        $child_factor = !empty($data['applies_to_children']) ? $child_count * $nights : 0;
        return Money::from_minor_units((int) $data['adult_amount_cents'], $currency)->multiply((float) $adult_factor)->add(Money::from_minor_units((int) $data['child_amount_cents'], $currency)->multiply((float) $child_factor));
    }
    /**
     * Build a public charge line.
     *
     * @param ChargeRule $rule           Rule.
     * @param bool       $is_inclusive   Included tax flag.
     * @param Money      $base           Calculation base.
     * @param Money      $amount         Charge amount.
     * @param int        $charged_nights Charged nights.
     */
    private function line(ChargeRule $rule, bool $is_inclusive, Money $base, Money $amount, int $charged_nights = 0): ChargeBreakdownLine
    {
        $data = $rule->to_api_array();
        return new ChargeBreakdownLine(null !== $rule->id() ? $rule->id()->to_int() : 0, $rule->name(), $rule->kind(), $rule->charge_type()->value(), $is_inclusive, $base, $amount, array('rate_percent' => $data['rate_percent'], 'unit_amount_cents' => $data['amount_cents'], 'adult_unit_amount_cents' => $data['adult_amount_cents'], 'child_unit_amount_cents' => $data['child_amount_cents'], 'applies_to_adults' => (bool) $data['applies_to_adults'], 'applies_to_children' => (bool) $data['applies_to_children'], 'charged_nights' => $charged_nights, 'percentage_base' => $rule->percentage_base()->value, 'is_compound' => $rule->behaviour->is_compound));
    }
    /**
     * Calculate all applicable included taxes.
     *
     * @param array<int, ChargeRule> $rules Rules.
     * @param Money                  $subtotal Accommodation subtotal.
     * @param int                    $nights Length of stay.
     */
    private function applicable_inclusive_tax_cents(array $rules, Money $subtotal, int $nights): int
    {
        $total = 0;
        foreach ($rules as $rule) {
            if (!$rule->behaviour->is_inclusive || ChargeType::PercentageOfAccommodation() !== $rule->charge_type() || $rule->behaviour->is_exempt_for_stay($nights)) {
                continue;
            }
            $rate = (float) $rule->to_api_array()['rate_percent'] / 100.0;
            $total += \AmeliaStay\Domain\Finance\Service\DateScopedChargeCalculator::included_tax($subtotal->amount_cents(), $rate, $subtotal->currency()->value());
        }
        return $total;
    }
}
