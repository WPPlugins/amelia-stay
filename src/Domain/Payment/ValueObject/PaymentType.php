<?php

/**
 * Payment type enum.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Payment\ValueObject;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Shared\ValueObject\ValueObject;
/**
 * Distinguishes how much is charged at booking time.
 */
final class PaymentType extends \AmeliaStay\Support\BackedEnum implements ValueObject
{
    public static function Immediate()
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self('Immediate', 'immediate');
        }
        return $instance;
    }
    public static function Deposit()
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self('Deposit', 'deposit');
        }
        return $instance;
    }
    public static function PayAtProperty()
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self('PayAtProperty', 'pay_at_property');
        }
        return $instance;
    }
    public static function cases(): array
    {
        return [self::Immediate(), self::Deposit(), self::PayAtProperty()];
    }
    /**
     * Derive the ledger type from the amount due at booking.
     *
     * @param int $amount_cents Amount being charged.
     * @param int $total_cents  Grand total of the booking.
     */
    public static function for_amounts(int $amount_cents, int $total_cents): self
    {
        return $amount_cents < $total_cents ? self::Deposit() : self::Immediate();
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
