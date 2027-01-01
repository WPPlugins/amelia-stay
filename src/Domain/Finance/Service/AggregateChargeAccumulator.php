<?php

/**
 * Mutable calculation state for aggregate-only charge calculations.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Finance\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Finance\ValueObject\ChargeBreakdownLine;
use AmeliaStay\Domain\Finance\ValueObject\ChargeCalculationResult;
use AmeliaStay\Domain\Shared\ValueObject\CurrencyCode;
use AmeliaStay\Domain\Shared\ValueObject\Money;
/**
 * Keeps ordered charge totals together without expanding service parameter lists.
 */
final class AggregateChargeAccumulator
{
    /**
     * @var int
     * @readonly
     */
    public int $included_tax_cents;
    /**
     * Accumulated exclusive taxes available to later compound rules.
     *
     * @var int
     */
    public int $exclusive_tax_cents = 0;
    /**
     * Exclusive tax total.
     *
     * @var Money
     */
    public Money $exclusive_taxes_total;
    /**
     * Included tax total.
     *
     * @var Money
     */
    public Money $inclusive_taxes_total;
    /**
     * Fee total.
     *
     * @var Money
     */
    public Money $fees_total;
    /**
     * Ordered calculation lines.
     *
     * @var array<int, ChargeBreakdownLine>
     */
    public array $lines = array();
    /**
     * Initialize zero-value totals.
     *
     * @param CurrencyCode $currency          Property currency.
     * @param int          $included_tax_cents Applicable included taxes.
     */
    public function __construct(CurrencyCode $currency, int $included_tax_cents)
    {
        $this->included_tax_cents = $included_tax_cents;
        $this->exclusive_taxes_total = Money::from_minor_units(0, $currency);
        $this->inclusive_taxes_total = Money::from_minor_units(0, $currency);
        $this->fees_total = Money::from_minor_units(0, $currency);
    }
    /**
     * Produce the immutable public result.
     *
     * @param Money $accommodation_subtotal Accommodation subtotal.
     */
    public function result(Money $accommodation_subtotal): ChargeCalculationResult
    {
        return new ChargeCalculationResult($accommodation_subtotal, $this->exclusive_taxes_total, $this->inclusive_taxes_total, $this->fees_total, $accommodation_subtotal->add($this->exclusive_taxes_total)->add($this->fees_total), $this->lines);
    }
}
