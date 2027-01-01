<?php

/**
 * Units sold with a stay.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Extras\ValueObject;

defined( 'ABSPATH' ) || exit;

/** Determines the multiplier on a frozen price. */
final class ExtraChargeType extends \AmeliaStay\Support\BackedEnum
{
    public static function PerStay()
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self('PerStay', 'per_stay');
        }
        return $instance;
    }
    public static function PerNight()
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self('PerNight', 'per_night');
        }
        return $instance;
    }
    public static function PerPerson()
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self('PerPerson', 'per_person');
        }
        return $instance;
    }
    public static function PerPersonPerNight()
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self('PerPersonPerNight', 'per_person_per_night');
        }
        return $instance;
    }
    public static function PerItem()
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self('PerItem', 'per_item');
        }
        return $instance;
    }
    public static function cases(): array
    {
        return [self::PerStay(), self::PerNight(), self::PerPerson(), self::PerPersonPerNight(), self::PerItem()];
    }
    /** Uses occupancy. */
    public function counts_persons(): bool
    {
        return self::PerPerson() === $this || self::PerPersonPerNight() === $this;
    }
    /** Uses length of stay. */
    public function counts_nights(): bool
    {
        return self::PerNight() === $this || self::PerPersonPerNight() === $this;
    }
    /** Allows multiple items. */
    public function takes_quantity(): bool
    {
        return self::PerItem() === $this;
    }
}
