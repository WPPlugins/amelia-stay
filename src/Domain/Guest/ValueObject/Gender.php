<?php

/**
 * Guest gender values used for compliance reporting.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Guest\ValueObject;

defined( 'ABSPATH' ) || exit;

/**
 * Supported guest gender values.
 */
final class Gender extends \AmeliaStay\Support\BackedEnum
{
    public static function Male()
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self('Male', 'male');
        }
        return $instance;
    }
    public static function Female()
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self('Female', 'female');
        }
        return $instance;
    }
    public static function Other()
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self('Other', 'other');
        }
        return $instance;
    }
    public static function PreferNotToSay()
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self('PreferNotToSay', 'prefer_not_to_say');
        }
        return $instance;
    }
    public static function cases(): array
    {
        return [self::Male(), self::Female(), self::Other(), self::PreferNotToSay()];
    }
    /**
     * Parse optional raw value.
     *
     * @param mixed $value Raw gender value.
     */
    public static function from_optional($value): ?self
    {
        if (null === $value) {
            return null;
        }
        $raw = \trim((string) $value);
        if ('' === $raw) {
            return null;
        }
        return self::from($raw);
    }
    /**
     * Allowed scalar values.
     *
     * @return list<string>
     */
    public static function values(): array
    {
        return array(self::Male()->value, self::Female()->value, self::Other()->value, self::PreferNotToSay()->value);
    }
}
