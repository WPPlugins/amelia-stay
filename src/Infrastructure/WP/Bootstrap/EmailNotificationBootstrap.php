<?php

/**
 * Plugin user settings (Settings API) — consolidated JSON option.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Bootstrap;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\WP\Options\PluginSettings;
/**
 * Registers Settings API option for {@see PluginSettings::OPTION_KEY}.
 * Email queue WP-Cron is owned by
 * {@see \AmeliaStay\Infrastructure\Scheduler\Tasks\EmailQueueTask} (AMST-21).
 */
final class EmailNotificationBootstrap
{
    /**
     * Register settings hooks.
     */
    public static function register_hooks(): void
    {
        \add_action('admin_init', array(self::class, 'register_settings'));
    }
    /**
     * Callback: register consolidated plugin settings for admin screens.
     */
    public static function register_settings(): void
    {
        \register_setting('ameliastay_notifications', PluginSettings::OPTION_KEY, array('type' => 'string', 'sanitize_callback' => array(PluginSettings::class, 'sanitize_option_value'), 'default' => (string) \wp_json_encode(PluginSettings::defaults())));
    }
}
