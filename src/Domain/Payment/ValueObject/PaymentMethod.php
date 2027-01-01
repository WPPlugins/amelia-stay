<?php

/**
 * How money moved, independent of the processing gateway.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Payment\ValueObject;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Shared\ValueObject\ValueObject;
/**
 * Payment method recorded on every ledger row.
 */
final class PaymentMethod extends \AmeliaStay\Support\BackedEnum implements ValueObject
{
    public static function Card()
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self('Card', 'card');
        }
        return $instance;
    }
    public static function PayPal()
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self('PayPal', 'paypal');
        }
        return $instance;
    }
    public static function WooCommerce()
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self('WooCommerce', 'woocommerce');
        }
        return $instance;
    }
    public static function Cash()
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self('Cash', 'cash');
        }
        return $instance;
    }
    public static function ExternalTerminal()
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self('ExternalTerminal', 'external_terminal');
        }
        return $instance;
    }
    public static function BankTransfer()
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self('BankTransfer', 'bank_transfer');
        }
        return $instance;
    }
    public static function cases(): array
    {
        return [self::Card(), self::PayPal(), self::WooCommerce(), self::Cash(), self::ExternalTerminal(), self::BankTransfer()];
    }
    /**
     * Method implied by a gateway key; manual entries store their method as the gateway.
     *
     * @param string $gateway Gateway key.
     */
    public static function from_gateway(string $gateway): self
    {
        switch ($gateway) {
            case 'paypal':
                return self::PayPal();
            case 'woocommerce':
                return self::WooCommerce();
            case 'cash':
                return self::Cash();
            case 'external_terminal':
                return self::ExternalTerminal();
            case 'bank_transfer':
                return self::BankTransfer();
            default:
                return self::Card();
        }
    }
    /**
     * Whether staff record this method by hand instead of a gateway.
     */
    public function is_manual(): bool
    {
        return self::Cash() === $this || self::ExternalTerminal() === $this || self::BankTransfer() === $this;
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
