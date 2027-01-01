<?php

/**
 * Guest document categories.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Guest\ValueObject;

defined( 'ABSPATH' ) || exit;

/** Supported identity documents. */
final class GuestIdDocumentType extends \AmeliaStay\Support\BackedEnum
{
    public static function NationalId()
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self('NationalId', 'national_id');
        }
        return $instance;
    }
    public static function Passport()
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self('Passport', 'passport');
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
    public static function cases(): array
    {
        return [self::NationalId(), self::Passport(), self::Other()];
    }
    /**
     * Supported keys.
     *
     * @return list<string>
     */
    public static function values(): array
    {
        return array(self::NationalId()->value, self::Passport()->value, self::Other()->value);
    }
}
