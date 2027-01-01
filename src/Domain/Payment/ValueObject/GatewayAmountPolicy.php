<?php

/**
 * Amount precision and minimum of one gateway in one currency.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Payment\ValueObject;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Payment\Service\GatewayAmountUnits;
use AmeliaStay\Domain\Payment\Service\GatewayMinimumAmounts;
/** Pure amount arithmetic, independent of gateway registration and services. */
final class GatewayAmountPolicy
{
    /**
     * @var int
     * @readonly
     */
    public int $decimals = 2;
    /**
     * @var int
     * @readonly
     */
    public int $multiple = 1;
    /**
     * @var int|null
     * @readonly
     */
    public ?int $minimum = null;
    /**
     * Constructor.
     *
     * @param int      $decimals Gateway decimals.
     * @param int      $multiple Required gateway unit multiple.
     * @param int|null $minimum Minimum charge in plugin hundredths, or no known minimum.
     */
    public function __construct(int $decimals = 2, int $multiple = 1, ?int $minimum = null)
    {
        $this->decimals = $decimals;
        $this->multiple = $multiple;
        $this->minimum = $minimum;
    }
    /**
     * Convert plugin hundredths to gateway units.
     *
     * @param int $hundredths Plugin amount.
     */
    public function to_gateway(int $hundredths): int
    {
        return GatewayAmountUnits::to_gateway($this, $hundredths);
    }
    /**
     * Convert gateway units to plugin hundredths.
     *
     * @param int $units Gateway amount.
     */
    public function from_gateway(int $units): int
    {
        return GatewayAmountUnits::from_gateway($this, $units);
    }
    /**
     * Convert plugin hundredths to a gateway decimal string.
     *
     * @param int $hundredths Plugin amount.
     */
    public function to_decimal_string(int $hundredths): string
    {
        return GatewayAmountUnits::to_decimal_string($this, $hundredths);
    }
    /**
     * Convert a gateway decimal string to plugin hundredths.
     *
     * @param string $value Decimal amount.
     */
    public function from_decimal_string(string $value): ?int
    {
        return GatewayAmountUnits::from_decimal_string($this, $value);
    }
    /**
     * Whether plugin amounts represent the same gateway charge.
     *
     * @param int $first First plugin amount.
     * @param int $second Second plugin amount.
     */
    public function same_charge(int $first, int $second): bool
    {
        return GatewayAmountUnits::same_charge($this, $first, $second);
    }
    /**
     * Preserve the requested amount when the gateway charged its rounded value.
     *
     * @param int $requested Requested plugin amount.
     * @param int $units Gateway amount reported.
     */
    public function reconcile(int $requested, int $units): int
    {
        return GatewayAmountUnits::reconcile($this, $requested, $units);
    }
    /**
     * Whether a positive charge falls below the minimum after rounding.
     *
     * @param int $amount_cents Plugin amount.
     */
    public function is_below_minimum(int $amount_cents): bool
    {
        return GatewayMinimumAmounts::is_below_minimum($this, $amount_cents);
    }
}
