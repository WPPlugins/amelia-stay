<?php

/**
 * Accommodation service-period reason.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Accommodation\ValueObject;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Shared\ValueObject\ValueObject;
/**
 * Structured reasons for OOO/OOS reporting.
 */
final class ServicePeriodReason extends \AmeliaStay\Support\BackedEnum implements ValueObject
{
    public static function OwnerBlock()
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self('OwnerBlock', 'owner_block');
        }
        return $instance;
    }
    public static function Maintenance()
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self('Maintenance', 'maintenance');
        }
        return $instance;
    }
    public static function Damage()
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self('Damage', 'damage');
        }
        return $instance;
    }
    public static function Renovation()
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self('Renovation', 'renovation');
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
        return [self::OwnerBlock(), self::Maintenance(), self::Damage(), self::Renovation(), self::Other()];
    }
    /**
     * Structural equality.
     *
     * @param object $other Other value.
     */
    public function equals(object $other): bool
    {
        return $other instanceof self && $this === $other;
    }
}
