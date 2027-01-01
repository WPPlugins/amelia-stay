<?php

/**
 * Ledger record kind.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Payment\ValueObject;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Shared\ValueObject\ValueObject;
/**
 * Direction of a money movement in the payment ledger.
 */
final class PaymentKind extends \AmeliaStay\Support\BackedEnum implements ValueObject
{
    public static function Payment()
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self('Payment', 'payment');
        }
        return $instance;
    }
    public static function Refund()
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self('Refund', 'refund');
        }
        return $instance;
    }
    public static function cases(): array
    {
        return [self::Payment(), self::Refund()];
    }
    /**
     * Structural equality comparison.
     *
     * @param object $other Other value.
     */
    public function equals(object $other): bool
    {
        return $other instanceof self && $this === $other;
    }
}
