<?php

/**
 * Marks the demo install as it runs.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Setup\Service;

defined( 'ABSPATH' ) || exit;

/**
 * While the demo data is being created, booking notifications are not sent: the guests are not
 * real (`@example.com`) and the admin did not take these bookings. Listeners read the flag.
 */
final class DemoRunContext
{
    /**
     * Active nesting depth of demo runs.
     *
     * @var int
     */
    private static int $depth = 0;
    /**
     * Start a demo run.
     */
    public static function begin(): void
    {
        ++self::$depth;
    }
    /**
     * End the demo run.
     */
    public static function end(): void
    {
        self::$depth = max(0, self::$depth - 1);
    }
    /**
     * Whether a demo run is in progress.
     */
    public static function is_active(): bool
    {
        return self::$depth > 0;
    }
}
