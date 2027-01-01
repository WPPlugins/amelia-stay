<?php

/**
 * Booking origination channel.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Booking\ValueObject;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Shared\ValueObject\ValueObject;
use InvalidArgumentException;
/**
 * Booking source channel (DB/API string values).
 *
 * `ical` is read only: no version creates such bookings, and imported calendar dates are blocks.
 */
final class BookingSource extends \AmeliaStay\Support\BackedEnum implements ValueObject
{
    public static function Online()
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self('Online', 'online');
        }
        return $instance;
    }
    public static function Manual()
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self('Manual', 'manual');
        }
        return $instance;
    }
    public static function Phone()
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self('Phone', 'phone');
        }
        return $instance;
    }
    public static function Ical()
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self('Ical', 'ical');
        }
        return $instance;
    }
    public static function cases(): array
    {
        return [self::Online(), self::Manual(), self::Phone(), self::Ical()];
    }
    /**
     * Parse a stored booking source string.
     *
     * @param string $value Raw booking source string.
     *
     * @throws InvalidArgumentException When the value is not valid.
     */
    public static function from_string(string $value): self
    {
        $v = self::tryFrom(\trim($value));
        if (null === $v) {
            throw new InvalidArgumentException('Invalid booking source: ' . \esc_html($value));
        }
        return $v;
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
