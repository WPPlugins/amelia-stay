<?php

/**
 * Committed booking outcome of a captured payment.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Payment\Service;

defined( 'ABSPATH' ) || exit;

/** Determines the notification dispatched only after commit. */
final class CaptureOutcome extends \AmeliaStay\Support\BackedEnum
{
    public static function Confirmed()
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self('Confirmed', 'confirmed');
        }
        return $instance;
    }
    public static function CapturedAfterCancellation()
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self('CapturedAfterCancellation', 'cancelled');
        }
        return $instance;
    }
    public static function CapturedAfterHoldExpired()
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self('CapturedAfterHoldExpired', 'hold_expired');
        }
        return $instance;
    }
    public static function None()
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self('None', 'none');
        }
        return $instance;
    }
    public static function cases(): array
    {
        return [self::Confirmed(), self::CapturedAfterCancellation(), self::CapturedAfterHoldExpired(), self::None()];
    }
}
