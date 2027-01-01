<?php

/**
 * Outcome of {@see ChargeCalculator::calculate()}.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Finance\ValueObject;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\FinanceException;
use AmeliaStay\Domain\Shared\ValueObject\Money;
/**
 * Aggregated tax/fee computation with ordered breakdown lines.
 */
final class ChargeCalculationResult
{
    /**
     * @var Money
     */
    private Money $accommodation_subtotal;
    /**
     * @var Money
     */
    private Money $exclusive_taxes_total;
    /**
     * @var Money
     */
    private Money $inclusive_taxes_total;
    /**
     * @var Money
     */
    private Money $fees_total;
    /**
     * @var Money
     */
    private Money $grand_total;
    /**
     * @var array
     */
    private array $lines;
    /**
     * @var ChargeReplayData|null
     */
    private ?\AmeliaStay\Domain\Finance\ValueObject\ChargeReplayData $replay = null;
    /**
     * Constructor.
     *
     * @param Money                 $accommodation_subtotal          Accommodation charges before tax/fee.
     * @param Money                 $exclusive_taxes_total  Sum of taxes added to total.
     * @param Money                 $inclusive_taxes_total  Sum of embedded display-only taxes.
     * @param Money                 $fees_total             Sum of fees added to total.
     * @param Money                 $grand_total            Accommodation plus exclusive taxes and fees.
     * @param array                 $lines                  Breakdown lines.
     * @param ChargeReplayData|null $replay Private inputs to repeat a dated calculation; null when unknown.
     */
    public function __construct(Money $accommodation_subtotal, Money $exclusive_taxes_total, Money $inclusive_taxes_total, Money $fees_total, Money $grand_total, array $lines, ?\AmeliaStay\Domain\Finance\ValueObject\ChargeReplayData $replay = null)
    {
        $this->accommodation_subtotal = $accommodation_subtotal;
        $this->exclusive_taxes_total = $exclusive_taxes_total;
        $this->inclusive_taxes_total = $inclusive_taxes_total;
        $this->fees_total = $fees_total;
        $this->grand_total = $grand_total;
        $this->lines = $lines;
        $this->replay = $replay;
        $this->assert_same_currency();
        $this->assert_lines();
    }
    /**
     * Get accommodation subtotal.
     */
    public function accommodation_subtotal(): Money
    {
        return $this->accommodation_subtotal;
    }
    /**
     * Get exclusive tax total.
     */
    public function exclusive_taxes_total(): Money
    {
        return $this->exclusive_taxes_total;
    }
    /**
     * Get inclusive tax total.
     */
    public function inclusive_taxes_total(): Money
    {
        return $this->inclusive_taxes_total;
    }
    /**
     * Get fee total.
     */
    public function fees_total(): Money
    {
        return $this->fees_total;
    }
    /**
     * Get grand total.
     */
    public function grand_total(): Money
    {
        return $this->grand_total;
    }
    /**
     * Get breakdown lines.
     *
     * @return array<int, ChargeBreakdownLine>
     */
    public function lines(): array
    {
        return $this->lines;
    }
    /**
     * Private inputs that repeat this calculation for other guest counts; null for an aggregate
     * calculation or a stored snapshot written before they were kept.
     */
    public function replay(): ?\AmeliaStay\Domain\Finance\ValueObject\ChargeReplayData
    {
        return $this->replay;
    }
    /**
     * Assert all totals share one currency.
     *
     * @throws FinanceException When currencies differ.
     */
    private function assert_same_currency(): void
    {
        $currency = $this->accommodation_subtotal->currency();
        foreach (array($this->exclusive_taxes_total, $this->inclusive_taxes_total, $this->fees_total, $this->grand_total) as $money) {
            if (!$money->currency()->equals($currency)) {
                throw new FinanceException('Charge calculation totals must use the same currency.', 'ameliastay_finance_currency_mismatch', 422, array());
            }
        }
    }
    /**
     * Assert lines are valid breakdown objects.
     *
     * @throws FinanceException When a line is invalid.
     */
    private function assert_lines(): void
    {
        foreach ($this->lines as $line) {
            if (!$line instanceof \AmeliaStay\Domain\Finance\ValueObject\ChargeBreakdownLine) {
                throw new FinanceException('Charge breakdown lines must be ChargeBreakdownLine instances.', 'ameliastay_finance_charge_invalid_type', 422, array());
            }
        }
    }
}
