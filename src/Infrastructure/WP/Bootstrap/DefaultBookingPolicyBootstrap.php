<?php

/**
 * Runs the default booking policy backfill on activation and plugin upgrades.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\WP\Bootstrap;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Finance\Service\DefaultBookingPolicyBackfill;
use AmeliaStay\Application\Finance\Service\PropertyDefaultPolicyService;
use AmeliaStay\Infrastructure\Persistence\Finance\WpdbCancellationPolicyRepository;
use AmeliaStay\Infrastructure\Persistence\WpdbTransactionManager;
use Throwable;
/**
 * Wires the idempotent backfill outside the REST container (schema bootstrap runs before it).
 */
final class DefaultBookingPolicyBootstrap
{
    /**
     * Provision a default policy for every property that lacks one; failures propagate.
     *
     * @param object $wpdb WordPress DB object.
     *
     * @return list<int> Ids of properties that received a default.
     *
     * @throws Throwable When provisioning fails.
     */
    public static function backfill_or_throw(object $wpdb): array
    {
        $transactions = new WpdbTransactionManager($wpdb);
        $policies = new WpdbCancellationPolicyRepository($wpdb, $transactions);
        return (new DefaultBookingPolicyBackfill($policies, new PropertyDefaultPolicyService($policies, $transactions)))->run();
    }
    /**
     * Provision defaults without blocking the caller.
     *
     * A failure is reported as an admin notice and returned as false so the caller can retry;
     * booking creation refuses unresolved policies in the meantime.
     *
     * @param object $wpdb WordPress DB object.
     *
     * @return bool True when every property has a default afterwards.
     */
    public static function backfill(object $wpdb): bool
    {
        try {
            self::backfill_or_throw($wpdb);
            return \true;
        } catch (Throwable $exception) {
            self::register_notice($exception);
            return \false;
        }
    }
    /**
     * Show the failure to administrators.
     *
     * @param Throwable $exception Backfill failure.
     */
    private static function register_notice(Throwable $exception): void
    {
        $message = \sprintf(
            /* translators: %s: error message. */
            \__('Amelia Stay could not create the default booking policy for every property. Bookings for affected properties are blocked until a default booking policy exists. Error: %s', 'amelia-stay'),
            $exception->getMessage()
        );
        $notice = static function () use ($message): void {
            if (\current_user_can('manage_options')) {
                echo '<div class="notice notice-error"><p>' . \esc_html($message) . '</p></div>';
            }
        };
        \add_action('admin_notices', $notice);
    }
}
