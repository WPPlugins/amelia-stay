<?php

/**
 * Housekeeping status (matches schema ENUM).
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Accommodation\ValueObject;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\AccommodationException;
use AmeliaStay\Domain\Shared\ValueObject\ValueObject;
/**
 * Allowed housekeeping_status enum values from schema.
 */
final class HousekeepingStatus extends \AmeliaStay\Support\BackedEnum implements ValueObject
{
    public static function Clean()
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self('Clean', 'clean');
        }
        return $instance;
    }
    public static function Dirty()
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self('Dirty', 'dirty');
        }
        return $instance;
    }
    public static function Inspected()
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self('Inspected', 'inspected');
        }
        return $instance;
    }
    public static function cases(): array
    {
        return [self::Clean(), self::Dirty(), self::Inspected()];
    }
    /**
     * Whether a string is one of the allowed housekeeping status values.
     *
     * @param string $value Raw string to check.
     *
     * @return bool
     */
    public static function is_valid(string $value): bool
    {
        return null !== self::tryFrom(\trim($value));
    }
    /**
     * Parse from raw string (constructor replacement).
     *
     * @param string $value Raw housekeeping status string.
     *
     * @throws AccommodationException When value is not allowed.
     */
    public static function from_string(string $value): self
    {
        $v = self::tryFrom(\trim($value));
        if (null === $v) {
            throw new AccommodationException('Invalid housekeeping status.', 'ameliastay_accommodation_invalid_field', 422, array('field' => 'housekeeping_status'));
        }
        return $v;
    }
    /**
     * String value for persistence/API.
     */
    public function to_string(): string
    {
        return $this->value;
    }
    /**
     * Structural equality comparison.
     *
     * @param object $other Other value.
     *
     * @return bool
     */
    public function equals(object $other): bool
    {
        return $other instanceof self && $this === $other;
    }
}
