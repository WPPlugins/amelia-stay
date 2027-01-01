<?php

/**
 * Accommodation base used by exclusive percentage charges.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Finance\ValueObject;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\FinanceException;
/**
 * Selects whether included taxes remain in an exclusive percentage charge base.
 */
final class PercentageBase extends \AmeliaStay\Support\BackedEnum
{
    public static function GrossAccommodation()
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self('GrossAccommodation', 'gross_accommodation');
        }
        return $instance;
    }
    public static function NetAccommodation()
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self('NetAccommodation', 'net_accommodation');
        }
        return $instance;
    }
    public static function cases(): array
    {
        return [self::GrossAccommodation(), self::NetAccommodation()];
    }
    /**
     * Parse a persisted or API value.
     *
     * @param string $value Raw value.
     *
     * @throws FinanceException When the value is invalid.
     */
    public static function from_string(string $value): self
    {
        $base = self::tryFrom(\trim($value));
        if (null === $base) {
            throw new FinanceException('Invalid percentage base.', 'ameliastay_finance_charge_invalid_percentage_base', 422, array('percentage_base' => \esc_html($value)));
        }
        return $base;
    }
}
