<?php

/**
 * The Square application sellers connect to.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Payment\Square;

defined( 'ABSPATH' ) || exit;

/**
 * Public IDs of the Square application behind the Amelia middleware (the same one Amelia
 * uses). The guest's browser needs the ID to load the Square Web Payments SDK form.
 */
final class SquareApplication
{
    /**
     * Production application ID.
     */
    private const LIVE_ID = 'sq0idp-TtDyGP_2RfKYpFzrDqs0lw';
    /**
     * Sandbox application ID.
     */
    private const SANDBOX_ID = 'sandbox-sq0idb-Wxnxasx1NMG_ZyvM--JV4Q';
    /**
     * Application ID of an environment; a middleware with its own Square app sets the constants.
     *
     * @param bool $test_mode Sandbox.
     */
    public static function id(bool $test_mode): string
    {
        if ($test_mode) {
            return \defined('AMELIA_STAY_SQUARE_SANDBOX_APPLICATION_ID') ? (string) \AMELIA_STAY_SQUARE_SANDBOX_APPLICATION_ID : self::SANDBOX_ID;
        }
        return \defined('AMELIA_STAY_SQUARE_APPLICATION_ID') ? (string) \AMELIA_STAY_SQUARE_APPLICATION_ID : self::LIVE_ID;
    }
}
