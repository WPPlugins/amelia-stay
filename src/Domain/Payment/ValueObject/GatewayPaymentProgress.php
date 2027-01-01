<?php

/**
 * Progress reported by a payment gateway.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Payment\ValueObject;

defined( 'ABSPATH' ) || exit;

/** Unknown must not encourage a guest who may have paid to pay again. */
final class GatewayPaymentProgress extends \AmeliaStay\Support\BackedEnum
{
    public static function InFlight()
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self('InFlight', 'in_flight');
        }
        return $instance;
    }
    public static function AwaitingGuest()
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self('AwaitingGuest', 'awaiting_guest');
        }
        return $instance;
    }
    public static function Unknown()
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self('Unknown', 'unknown');
        }
        return $instance;
    }
    public static function cases(): array
    {
        return [self::InFlight(), self::AwaitingGuest(), self::Unknown()];
    }
}
