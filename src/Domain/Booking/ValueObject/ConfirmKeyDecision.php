<?php

/**
 * Decisions for a public confirm resend.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Booking\ValueObject;

defined( 'ABSPATH' ) || exit;

/** String-backed for the release build's enum downgrade. */
final class ConfirmKeyDecision extends \AmeliaStay\Support\BackedEnum
{
    public static function Run()
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self('Run', 'run');
        }
        return $instance;
    }
    public static function Replay()
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self('Replay', 'replay');
        }
        return $instance;
    }
    public static function Reused()
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self('Reused', 'reused');
        }
        return $instance;
    }
    public static function InProgress()
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self('InProgress', 'in_progress');
        }
        return $instance;
    }
    public static function Incomplete()
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self('Incomplete', 'incomplete');
        }
        return $instance;
    }
    public static function Expired()
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self('Expired', 'expired');
        }
        return $instance;
    }
    public static function cases(): array
    {
        return [self::Run(), self::Replay(), self::Reused(), self::InProgress(), self::Incomplete(), self::Expired()];
    }
}
