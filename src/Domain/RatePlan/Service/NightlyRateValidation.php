<?php

/**
 * Shared validation helpers for nightly rate entities.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\RatePlan\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\PricingException;
use AmeliaStay\Domain\Shared\ValueObject\Money;
/**
 * Validates and normalizes nightly rate input values.
 */
final class NightlyRateValidation
{
    /**
     * Utility class.
     */
    private function __construct()
    {
    }
    /**
     * Validate a decimal/numeric amount and return minor units (cents).
     *
     * @param mixed $value Raw amount (e.g. decimal string from API).
     *
     * @return int Amount in smallest currency unit.
     *
     * @throws PricingException When invalid.
     */
    public static function assert_amount($value): int
    {
        if (!\is_numeric($value)) {
            throw new PricingException('Amount must be numeric.', 'ameliastay_rate_invalid_amount', 422, array('field' => 'amount'));
        }
        $cents = (int) \round((float) $value * 100);
        if ($cents < 0) {
            throw new PricingException('Amount must not be negative.', 'ameliastay_rate_invalid_amount', 422, array('field' => 'amount'));
        }
        if ($cents > Money::MAX_CENTS) {
            throw new PricingException('Amount exceeds maximum allowed value.', 'ameliastay_rate_invalid_amount', 422, array('field' => 'amount'));
        }
        return $cents;
    }
    /**
     * Validate minor units loaded from persistence (integer only).
     *
     * @param mixed $value Raw cents from DB row.
     *
     * @return int Same value when valid.
     *
     * @throws PricingException When invalid.
     */
    public static function assert_amount_cents($value): int
    {
        if (\is_string($value) && '' !== $value && \ctype_digit($value)) {
            $cents = (int) $value;
        } else {
            $filtered = \filter_var($value, \FILTER_VALIDATE_INT);
            if (\false === $filtered) {
                throw new PricingException('Amount must be a valid integer in minor units.', 'ameliastay_rate_invalid_amount', 422, array('field' => 'amount'));
            }
            $cents = $filtered;
        }
        if ($cents < 0) {
            throw new PricingException('Amount must not be negative.', 'ameliastay_rate_invalid_amount', 422, array('field' => 'amount'));
        }
        if ($cents > Money::MAX_CENTS) {
            throw new PricingException('Amount exceeds maximum allowed value.', 'ameliastay_rate_invalid_amount', 422, array('field' => 'amount'));
        }
        return $cents;
    }
    /**
     * Validate date string in Y-m-d format.
     *
     * @param string $date Raw date.
     *
     * @return string Validated Y-m-d string.
     *
     * @throws PricingException When format is invalid.
     */
    public static function assert_date(string $date): string
    {
        $date = \trim($date);
        $parsed = \DateTimeImmutable::createFromFormat('Y-m-d', $date);
        if (\false === $parsed || $parsed->format('Y-m-d') !== $date) {
            throw new PricingException('Invalid date format, expected Y-m-d.', 'ameliastay_rate_invalid_date_range', 422, array('field' => 'date'));
        }
        return $date;
    }
    /**
     * Validate ISO 4217 currency code.
     *
     * @param string $code Raw currency code.
     *
     * @return string Uppercase 3-char code.
     *
     * @throws PricingException When invalid.
     */
    public static function assert_currency(string $code): string
    {
        $code = \strtoupper(\trim($code));
        if (3 !== \strlen($code)) {
            throw new PricingException('Currency code must be 3 characters.', 'ameliastay_rate_plan_invalid_field', 422, array('field' => 'currency'));
        }
        return $code;
    }
}
