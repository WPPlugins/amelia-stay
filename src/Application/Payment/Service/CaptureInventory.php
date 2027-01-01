<?php

/**
 * What holds the unit of a booking at the moment its payment is captured.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Payment\Service;

defined( 'ABSPATH' ) || exit;

/**
 * Inventory outcome for a capture on a booking that is not confirmed yet.
 *
 * String-backed like every enum of the plugin: the release build downgrades backed enums only.
 */
final class CaptureInventory extends \AmeliaStay\Support\BackedEnum
{
    public static function Held()
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self('Held', 'held');
        }
        return $instance;
    }
    public static function Free()
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self('Free', 'free');
        }
        return $instance;
    }
    public static function Taken()
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self('Taken', 'taken');
        }
        return $instance;
    }
    public static function cases(): array
    {
        return [self::Held(), self::Free(), self::Taken()];
    }
}
