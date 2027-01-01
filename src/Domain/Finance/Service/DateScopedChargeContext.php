<?php

/**
 * Mutable state for a date-scoped charge calculation.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Finance\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Finance\Entity\ChargeRule;
use AmeliaStay\Domain\Finance\ValueObject\ChargeBreakdownLine;
use AmeliaStay\Domain\Finance\ValueObject\ChargeCalculationResult;
use AmeliaStay\Domain\Finance\ValueObject\ChargeReplayData;
use AmeliaStay\Domain\Shared\ValueObject\Money;
/**
 * Tracks totals and a per-date exclusive-tax ledger for compound taxes.
 */
final class DateScopedChargeContext
{
    /**
     * @var Money
     */
    private Money $subtotal;
    /**
     * @var array<string, int>
     */
    private array $night_amounts;
    /**
     * Exclusive taxes allocated by hotel date.
     *
     * @var array<string, int>
     */
    private array $exclusive_tax_by_date;
    /**
     * Exclusive tax total.
     *
     * @var int
     */
    private int $exclusive_tax_cents = 0;
    /**
     * Inclusive informational tax total.
     *
     * @var int
     */
    private int $inclusive_tax_cents = 0;
    /**
     * Applicable inclusive tax extracted by hotel date.
     *
     * @var array<string, int>
     */
    private array $inclusive_tax_by_date;
    /**
     * Fee total.
     *
     * @var int
     */
    private int $fee_cents = 0;
    /**
     * Public calculation lines.
     *
     * @var array<int, ChargeBreakdownLine>
     */
    private array $lines = array();
    /**
     * Effective window and night cap of each line's rule, in line order (private replay data).
     *
     * @var list<array{starts_at:string|null,ends_at:string|null,max_nights_charged:int|null}>
     */
    private array $rule_windows = array();
    /**
     * Constructor.
     *
     * @param Money              $subtotal      Accommodation subtotal.
     * @param array<string, int> $night_amounts Night amounts by date.
     */
    public function __construct(Money $subtotal, array $night_amounts)
    {
        $this->subtotal = $subtotal;
        $this->night_amounts = $night_amounts;
        $this->exclusive_tax_by_date = \array_fill_keys(\array_keys($night_amounts), 0);
        $this->inclusive_tax_by_date = \array_fill_keys(\array_keys($night_amounts), 0);
    }
    /**
     * Currency of the calculation (ISO 4217).
     */
    public function currency(): string
    {
        return $this->subtotal->currency()->value();
    }
    /**
     * Per-date percentage bases, optionally including prior exclusive taxes.
     *
     * @param array<int, string> $dates            Dates.
     * @param bool               $include_compound Include prior exclusive taxes.
     * @param bool               $exclude_inclusive Exclude included taxes.
     *
     * @return array<string, int>
     */
    public function percentage_base_by_date(array $dates, bool $include_compound, bool $exclude_inclusive = \false): array
    {
        $result = array();
        foreach ($dates as $date) {
            $accommodation = ($this->night_amounts[$date] ?? 0) - ($exclude_inclusive ? $this->inclusive_tax_by_date[$date] ?? 0 : 0);
            $result[$date] = \max(0, $accommodation) + ($include_compound ? $this->exclusive_tax_by_date[$date] ?? 0 : 0);
        }
        return $result;
    }
    /**
     * Set all applicable inclusive-tax deductions before ordered rules are applied.
     *
     * @param array<string, int> $amounts Inclusive tax by hotel date.
     */
    public function set_inclusive_tax_by_date(array $amounts): void
    {
        foreach (\array_keys($this->inclusive_tax_by_date) as $date) {
            $this->inclusive_tax_by_date[$date] = \max(0, (int) ($amounts[$date] ?? 0));
        }
    }
    /**
     * Append a public calculation line.
     *
     * @param ChargeRule           $rule         Charge rule.
     * @param bool                 $inclusive    Whether tax is included.
     * @param int                  $base_cents   Charge base.
     * @param int                  $amount_cents Charge amount.
     * @param array<string, mixed> $calculation Calculation metadata.
     */
    public function add_line(ChargeRule $rule, bool $inclusive, int $base_cents, int $amount_cents, array $calculation = array()): void
    {
        $currency = $this->subtotal->currency();
        $this->lines[] = new ChargeBreakdownLine(null !== $rule->id() ? $rule->id()->to_int() : 0, $rule->name(), $rule->kind(), $rule->charge_type()->value(), $inclusive, Money::from_minor_units($base_cents, $currency), Money::from_minor_units($amount_cents, $currency), $calculation);
        $data = $rule->to_api_array();
        $this->rule_windows[] = array('starts_at' => $data['starts_at'], 'ends_at' => $data['ends_at'], 'max_nights_charged' => $data['max_nights_charged']);
    }
    /**
     * Add one inclusive informational tax amount.
     *
     * @param int $amount_cents Tax amount.
     */
    public function add_inclusive_tax(int $amount_cents): void
    {
        $this->inclusive_tax_cents += $amount_cents;
    }
    /**
     * Add one fee amount.
     *
     * @param int $amount_cents Fee amount.
     */
    public function add_fee(int $amount_cents): void
    {
        $this->fee_cents += $amount_cents;
    }
    /**
     * Add and allocate exclusive tax to its eligible dates.
     *
     * @param int                $amount_cents Tax amount.
     * @param array<int, string> $dates        Eligible dates.
     * @param array<string, int> $weights      Optional allocation weights by date.
     */
    public function add_exclusive_tax(int $amount_cents, array $dates, array $weights = array()): void
    {
        $this->exclusive_tax_cents += $amount_cents;
        $this->allocate_amount($this->exclusive_tax_by_date, $amount_cents, $dates, $weights);
    }
    /**
     * Build the immutable result.
     */
    public function result(): ChargeCalculationResult
    {
        $currency = $this->subtotal->currency();
        $exclusive = Money::from_minor_units($this->exclusive_tax_cents, $currency);
        $inclusive = Money::from_minor_units($this->inclusive_tax_cents, $currency);
        $fees = Money::from_minor_units($this->fee_cents, $currency);
        return new ChargeCalculationResult($this->subtotal, $exclusive, $inclusive, $fees, $this->subtotal->add($exclusive)->add($fees), $this->lines, new ChargeReplayData($currency->value(), $this->night_amounts, $this->rule_windows));
    }
    /**
     * Allocate cents deterministically across the relevant dates.
     *
     * @param array<string, int> $ledger       Target ledger.
     * @param int                $amount_cents Amount.
     * @param array<int, string> $dates        Dates.
     * @param array<string, int> $weights      Optional weights.
     */
    private function allocate_amount(array &$ledger, int $amount_cents, array $dates, array $weights): void
    {
        $count = \count($dates);
        if (0 === $count) {
            return;
        }
        $total_weight = 0;
        foreach ($dates as $date) {
            $total_weight += \max(0, (int) ($weights[$date] ?? 0));
        }
        $allocated = 0;
        foreach ($dates as $index => $date) {
            $is_last = $index === $count - 1;
            $portion = $is_last ? $amount_cents - $allocated : $this->tax_portion($amount_cents, (int) ($weights[$date] ?? 0), $total_weight, $count);
            $allocated += $portion;
            $ledger[$date] += $portion;
        }
    }
    /**
     * Calculate one deterministic allocation portion.
     *
     * @param int $amount_cents Amount.
     * @param int $weight       Current date weight.
     * @param int $total_weight Total allocation weight.
     * @param int $count        Allocation item count.
     */
    private function tax_portion(int $amount_cents, int $weight, int $total_weight, int $count): int
    {
        if ($total_weight > 0) {
            return intdiv($amount_cents * \max(0, $weight), $total_weight);
        }
        return intdiv($amount_cents, $count);
    }
}
