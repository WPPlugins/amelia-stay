<?php

/**
 * Contain migration failures at WordPress lifecycle boundaries.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\WP\Bootstrap;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\Logger\Storage\WordPressUploadsLogPathResolver;
use AmeliaStay\Infrastructure\Persistence\Schema\SchemaManager;
use Throwable;
/** Keeps an unavailable plugin schema from taking down the WordPress site. */
final class SchemaMigrationBootstrap
{
    /** Transient holding the last migration failure message during the backoff window. */
    public const FAILURE_BACKOFF_KEY = 'ameliastay_schema_failure';
    private const FAILURE_BACKOFF_SECONDS = 300;
    /** Run pending migrations before registering schema-dependent plugin hooks. */
    public static function upgrade(): bool
    {
        try {
            $manager = new SchemaManager();
            $needs_upgrade = $manager->needs_upgrade();
            if (\AMELIA_STAY_VERSION === (string) \get_option('ameliastay_version', '') && !$needs_upgrade) {
                return \true;
            }
            $recent_failure = \get_transient(self::FAILURE_BACKOFF_KEY);
            if (is_string($recent_failure)) {
                self::register_notice($recent_failure);
                return \false;
            }
            if ($needs_upgrade && 0 > $manager->run_pending_migrations()) {
                return \false;
            }
        } catch (Throwable $exception) {
            $message = self::failure_message($exception);
            \set_transient(self::FAILURE_BACKOFF_KEY, $message, self::FAILURE_BACKOFF_SECONDS);
            self::register_notice($message);
            return \false;
        }
        \delete_transient(self::FAILURE_BACKOFF_KEY);
        (new WordPressUploadsLogPathResolver())->hide_guessable_names();
        if (self::backfill_default_booking_policies()) {
            \update_option('ameliastay_version', \AMELIA_STAY_VERSION, \true);
        }
        return \true;
    }
    /** Abort activation with a controlled error before WordPress marks it active. */
    public static function install(): void
    {
        try {
            (new SchemaManager())->install();
            \delete_transient(self::FAILURE_BACKOFF_KEY);
            self::backfill_default_booking_policies();
        } catch (Throwable $exception) {
            \wp_die(\esc_html(self::failure_message($exception)), \esc_html__('Amelia Stay database setup failed', 'amelia-stay'), array('back_link' => \true));
        }
    }
    /**
     * Ensure every property has a default booking policy (AMST-147); idempotent and non-fatal.
     *
     * On failure the plugin version is not stamped, so the next request retries the backfill.
     */
    private static function backfill_default_booking_policies(): bool
    {
        global $wpdb;
        return \AmeliaStay\Infrastructure\WP\Bootstrap\DefaultBookingPolicyBootstrap::backfill($wpdb);
    }
    /**
     * Keep the failure visible to administrators during the retry delay.
     *
     * @param string $message Migration failure message.
     */
    private static function register_notice(string $message): void
    {
        $notice = static function () use ($message): void {
            if (\current_user_can('manage_options')) {
                echo '<div class="notice notice-error"><p>' . \esc_html($message) . '</p></div>';
            }
        };
        \add_action('admin_notices', $notice);
        \add_action('network_admin_notices', $notice);
    }
    /**
     * Explain why the plugin is unavailable without exposing details to visitors.
     *
     * @param Throwable $exception Migration failure.
     */
    private static function failure_message(Throwable $exception): string
    {
        return \sprintf(
            /* translators: %s: database migration error. */
            \__('Amelia Stay could not update its database and has paused initialization. Ask your administrator to resolve the database error, then wait up to five minutes and reload, or retry activation. Error: %s', 'amelia-stay'),
            $exception->getMessage()
        );
    }
}
