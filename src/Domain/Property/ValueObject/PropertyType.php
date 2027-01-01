<?php

/**
 * Property business type value object.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Property\ValueObject;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\PropertyException;
use AmeliaStay\Domain\Shared\ValueObject\ValueObject;
/**
 * Backed by the `type` ENUM on `amst_properties`.
 */
final class PropertyType extends \AmeliaStay\Support\BackedEnum implements ValueObject
{
    public static function Hotel()
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self('Hotel', 'hotel');
        }
        return $instance;
    }
    public static function VacationRental()
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self('VacationRental', 'vacation_rental');
        }
        return $instance;
    }
    public static function Bnb()
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self('Bnb', 'bnb');
        }
        return $instance;
    }
    public static function Hostel()
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self('Hostel', 'hostel');
        }
        return $instance;
    }
    public static function Resort()
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self('Resort', 'resort');
        }
        return $instance;
    }
    public static function cases(): array
    {
        return [self::Hotel(), self::VacationRental(), self::Bnb(), self::Hostel(), self::Resort()];
    }
    /**
     * Parse a stored property type string.
     *
     * @param string $value Raw property type string.
     *
     * @throws PropertyException When type is invalid.
     */
    public static function from_string(string $value): self
    {
        $v = self::tryFrom(\trim($value));
        if (null === $v) {
            throw new PropertyException('Invalid property type.', 'ameliastay_property_invalid_field', 422, array('field' => 'type'));
        }
        return $v;
    }
    /**
     * All allowed type strings.
     *
     * @return list<string>
     */
    public static function allowed_strings(): array
    {
        return array_map(static fn(self $c): string => $c->value, self::cases());
    }
    /**
     * String value for persistence/API.
     *
     * @return string
     */
    public function value(): string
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
