<?php

/**
 * Meal plan label of a rate plan.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\RatePlan\ValueObject;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\PricingException;
use AmeliaStay\Domain\Shared\ValueObject\ValueObject;
/**
 * Which meals a rate includes. A label only: it never changes a price.
 *
 * `null` (not set) is a different value from {@see self::RoomOnly}. Input is parsed strictly;
 * stored values are parsed tolerantly, so a key written by a later version reads as not set.
 */
final class MealPlan extends \AmeliaStay\Support\BackedEnum implements ValueObject
{
    public static function RoomOnly()
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self('RoomOnly', 'room_only');
        }
        return $instance;
    }
    public static function Breakfast()
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self('Breakfast', 'breakfast');
        }
        return $instance;
    }
    public static function HalfBoard()
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self('HalfBoard', 'half_board');
        }
        return $instance;
    }
    public static function FullBoard()
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self('FullBoard', 'full_board');
        }
        return $instance;
    }
    public static function AllInclusive()
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self('AllInclusive', 'all_inclusive');
        }
        return $instance;
    }
    public static function cases(): array
    {
        return [self::RoomOnly(), self::Breakfast(), self::HalfBoard(), self::FullBoard(), self::AllInclusive()];
    }
    /**
     * Parse a request value: null means not set, anything other than a known key is rejected.
     *
     * @param mixed $value Raw value.
     *
     * @throws PricingException When the value is not null and not a known key.
     */
    public static function from_input($value): ?self
    {
        if (null === $value) {
            return null;
        }
        $parsed = \is_string($value) ? self::tryFrom($value) : null;
        if (null === $parsed) {
            throw new PricingException('Meal plan must be one of room_only, breakfast, half_board, full_board, all_inclusive or null.', 'ameliastay_rate_plan_invalid_field', 422, array('field' => 'meal_plan'));
        }
        return $parsed;
    }
    /**
     * Parse a stored value: an empty or unknown key reads as not set and never throws.
     *
     * @param mixed $value Stored value.
     */
    public static function from_storage($value): ?self
    {
        return \is_string($value) ? self::tryFrom($value) : null;
    }
    /**
     * Structural equality comparison.
     *
     * @param object $other Other value.
     */
    public function equals(object $other): bool
    {
        return $other instanceof self && $this === $other;
    }
}
