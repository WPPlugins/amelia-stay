<?php

/**
 * Charge rule computation type (matches `amst_charge_rules.charge_type` ENUM).
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Finance\ValueObject;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\FinanceException;
/**
 * How charge rules interpret rate/amount fields.
 */
final class ChargeType extends \AmeliaStay\Support\BackedEnum
{
    public static function PercentageOfAccommodation()
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self('PercentageOfAccommodation', 'percentage_of_accommodation');
        }
        return $instance;
    }
    public static function FlatPerPerson()
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self('FlatPerPerson', 'flat_per_person');
        }
        return $instance;
    }
    public static function FlatPerPersonPerNight()
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self('FlatPerPersonPerNight', 'flat_per_person_per_night');
        }
        return $instance;
    }
    public static function FlatPerBooking()
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self('FlatPerBooking', 'flat_per_booking');
        }
        return $instance;
    }
    public static function FlatPerAccommodationNight()
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self('FlatPerAccommodationNight', 'flat_per_accommodation_night');
        }
        return $instance;
    }
    public static function FlatPerAccommodation()
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self('FlatPerAccommodation', 'flat_per_accommodation');
        }
        return $instance;
    }
    public static function cases(): array
    {
        return [self::PercentageOfAccommodation(), self::FlatPerPerson(), self::FlatPerPersonPerNight(), self::FlatPerBooking(), self::FlatPerAccommodationNight(), self::FlatPerAccommodation()];
    }
    /**
     * Parse a DB or API string into a type.
     *
     * @param string $value Raw charge type string.
     *
     * @throws FinanceException When the value is not a known type.
     */
    public static function from_string(string $value): self
    {
        $v = self::tryFrom(\trim($value));
        if (null === $v) {
            throw new FinanceException('Invalid charge type.', 'ameliastay_finance_charge_invalid_type', 422, array('charge_type' => \esc_html($value)));
        }
        return $v;
    }
    /**
     * Raw value for persistence / API.
     *
     * @return string
     */
    public function value(): string
    {
        return $this->value;
    }
    /**
     * Whether this type uses `amount_cents` (minor units) instead of `rate_percent`.
     *
     * @return bool
     */
    public function is_flat(): bool
    {
        return self::PercentageOfAccommodation() !== $this;
    }
}
