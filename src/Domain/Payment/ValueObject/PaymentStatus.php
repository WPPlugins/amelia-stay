<?php

/**
 * Payment status enum.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Payment\ValueObject;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Shared\ValueObject\ValueObject;
/**
 * All possible states a payment record can occupy.
 */
final class PaymentStatus extends \AmeliaStay\Support\BackedEnum implements ValueObject
{
    public static function Pending()
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self('Pending', 'pending');
        }
        return $instance;
    }
    public static function Succeeded()
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self('Succeeded', 'succeeded');
        }
        return $instance;
    }
    public static function Failed()
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self('Failed', 'failed');
        }
        return $instance;
    }
    public static function Refunded()
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self('Refunded', 'refunded');
        }
        return $instance;
    }
    public static function PartiallyRefunded()
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self('PartiallyRefunded', 'partially_refunded');
        }
        return $instance;
    }
    public static function Voided()
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self('Voided', 'voided');
        }
        return $instance;
    }
    public static function cases(): array
    {
        return [self::Pending(), self::Succeeded(), self::Failed(), self::Refunded(), self::PartiallyRefunded(), self::Voided()];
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
