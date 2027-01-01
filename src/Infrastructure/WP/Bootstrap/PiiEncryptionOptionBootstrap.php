<?php

/**
 * Initializes PII encryption WordPress options (extracted from Plugin for PHPMD).
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Bootstrap;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\Persistence\Guest\GuestPiiKeyInspector;
use AmeliaStay\Infrastructure\WP\Plugin;
/**
 * Creates the encryption key once and never replaces a stored one.
 *
 * The encryption toggle lives in {@see \AmeliaStay\Infrastructure\WP\Options\PluginSettings}
 * (JSON option); the key remains a separate secret option. Replacing a stored key would make
 * every encrypted guest row unreadable, so a missing, malformed or mismatched key is reported
 * through {@see PiiKeyAlert} instead.
 */
final class PiiEncryptionOptionBootstrap
{
    /**
     * Generate the key when none is stored and no encrypted guest data depends on an earlier one.
     *
     * @param object|null $wpdb wpdb or test double; defaults to the global connection.
     */
    public static function ensure(?object $wpdb = null): void
    {
        $stored = \get_option(Plugin::PII_ENCRYPTION_KEY_OPTION, \false);
        if (\is_string($stored) && '' !== $stored) {
            return;
        }
        if ((new GuestPiiKeyInspector($wpdb ?? $GLOBALS['wpdb']))->has_encrypted_guests()) {
            return;
        }
        $key = \bin2hex(\random_bytes(32));
        if (\false === $stored) {
            \add_option(Plugin::PII_ENCRYPTION_KEY_OPTION, $key, '', \false);
            return;
        }
        \update_option(Plugin::PII_ENCRYPTION_KEY_OPTION, $key, \false);
    }
    /**
     * Check the key on admin screens so an unusable key is logged and shown to administrators.
     */
    public static function register_hooks(): void
    {
        \add_action('admin_init', array(self::class, 'report_key_state'));
    }
    /**
     * Hook callback for `admin_init` (WordPress passes an empty string, so it takes no parameters).
     */
    public static function report_key_state(): void
    {
        self::report($GLOBALS['wpdb'], \AmeliaStay\Infrastructure\WP\Bootstrap\PiiKeyAlert::from_container());
    }
    /**
     * Classify the stored key and report it.
     *
     * @param object      $wpdb  wpdb or test double.
     * @param PiiKeyAlert $alert Alert reporter.
     */
    public static function report(object $wpdb, \AmeliaStay\Infrastructure\WP\Bootstrap\PiiKeyAlert $alert): void
    {
        $key_hex = self::stored_key_hex();
        $alert->report((new GuestPiiKeyInspector($wpdb))->state($key_hex), $key_hex);
    }
    /**
     * Stored key option as a string ('' when absent or not a string).
     */
    public static function stored_key_hex(): string
    {
        $stored = \get_option(Plugin::PII_ENCRYPTION_KEY_OPTION, '');
        return \is_string($stored) ? $stored : '';
    }
}
