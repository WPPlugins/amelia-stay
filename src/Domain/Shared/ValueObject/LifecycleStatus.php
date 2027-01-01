<?php

/**
 * Shared aggregate lifecycle status (active / inactive / soft-deleted).
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Shared\ValueObject;

defined( 'ABSPATH' ) || exit;

/**
 * Backed by common `status` string columns across properties, accommodation types, accommodations, and rate plans.
 */
final class LifecycleStatus extends \AmeliaStay\Support\BackedEnum
{
    public static function Active()
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self('Active', 'active');
        }
        return $instance;
    }
    public static function Inactive()
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self('Inactive', 'inactive');
        }
        return $instance;
    }
    public static function Deleted()
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self('Deleted', 'deleted');
        }
        return $instance;
    }
    public static function cases(): array
    {
        return [self::Active(), self::Inactive(), self::Deleted()];
    }
    /**
     * Parse a stored or API string.
     *
     * @param string $value Raw status string.
     *
     * @throws \InvalidArgumentException When the value is not a known status.
     */
    public static function from_string(string $value): self
    {
        $v = self::tryFrom(\trim($value));
        if (null === $v) {
            throw new \InvalidArgumentException('Invalid lifecycle status: ' . \esc_html($value));
        }
        return $v;
    }
}
