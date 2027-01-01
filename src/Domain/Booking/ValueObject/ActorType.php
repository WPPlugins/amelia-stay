<?php

/**
 * Who triggered a booking audit event.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Booking\ValueObject;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Shared\ValueObject\ValueObject;
use InvalidArgumentException;
/**
 * Actor type for audit rows.
 */
final class ActorType extends \AmeliaStay\Support\BackedEnum implements ValueObject
{
    public static function Guest()
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self('Guest', 'guest');
        }
        return $instance;
    }
    public static function Admin()
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self('Admin', 'admin');
        }
        return $instance;
    }
    public static function System()
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self('System', 'system');
        }
        return $instance;
    }
    public static function cases(): array
    {
        return [self::Guest(), self::Admin(), self::System()];
    }
    /**
     * Parse a stored actor type string.
     *
     * @param string $value Raw actor type string.
     *
     * @throws InvalidArgumentException When the slug is not allowed.
     */
    public static function from_string(string $value): self
    {
        $v = self::tryFrom(\trim($value));
        if (null === $v) {
            throw new InvalidArgumentException('Invalid actor type: ' . \esc_html($value));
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
