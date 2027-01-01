<?php

/**
 * Health of the stored guest PII encryption key.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Encryption;

defined( 'ABSPATH' ) || exit;

/**
 * Whether the stored key can read the guest PII already in the database.
 */
final class PiiKeyState extends \AmeliaStay\Support\BackedEnum
{
    public static function Valid()
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self('Valid', 'valid');
        }
        return $instance;
    }
    public static function Missing()
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self('Missing', 'missing');
        }
        return $instance;
    }
    public static function Malformed()
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self('Malformed', 'malformed');
        }
        return $instance;
    }
    public static function Mismatch()
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self('Mismatch', 'mismatch');
        }
        return $instance;
    }
    public static function Unverified()
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self('Unverified', 'unverified');
        }
        return $instance;
    }
    public static function cases(): array
    {
        return [self::Valid(), self::Missing(), self::Malformed(), self::Mismatch(), self::Unverified()];
    }
    /**
     * Whether guest PII may be decrypted and written with the stored key.
     */
    public function is_usable(): bool
    {
        return self::Valid() === $this;
    }
}
