<?php

/**
 * Section map for the admin settings REST contract (AMST-212).
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Options;

defined( 'ABSPATH' ) || exit;

/**
 * Which stored settings keys the admin settings REST exposes, grouped by section.
 *
 * Keys that are not listed here are neither returned nor writable through `/admin/settings`:
 *
 * - `page_column_settings` is saved from the table column menus (`/admin/settings/page-columns`).
 * - `feature_settings` is saved by the switches of the modules that register them.
 *
 * Keys a module owns are listed in their section only while the module registers them
 * ({@see PluginSettingsFields}).
 */
final class PluginSettingsSections
{
    public const GENERAL = 'general';
    public const NOTIFICATIONS = 'notifications';
    public const ADVANCED = 'advanced';
    /**
     * Virtual key in the advanced section backed by per-task options, not the JSON.
     */
    public const SCHEDULED_TASKS_KEY = 'scheduled_tasks';
    public const USAGE_TRACKING_KEY = 'usage_tracking_enabled';
    /**
     * Ordered keys per section (order is the response order).
     *
     * @var array<string, list<string>>
     */
    private const KEYS = array(self::GENERAL => array('decimal_separator', 'decimal_places', 'thousand_separator', 'symbol_position', 'room_size_unit', self::USAGE_TRACKING_KEY), self::NOTIFICATIONS => array('sender_name', 'reply_to', 'admin_notify_on_booking', 'admin_notify_email'), self::ADVANCED => array('log_retention_days', 'delete_data_on_uninstall', self::SCHEDULED_TASKS_KEY));
    /**
     * Section names in response order.
     *
     * @return list<string>
     */
    public static function names(): array
    {
        return \array_keys(self::KEYS);
    }
    /**
     * Whether a section name is known.
     *
     * @param string $section Candidate section name.
     */
    public static function is_section(string $section): bool
    {
        return isset(self::KEYS[$section]);
    }
    /**
     * Keys of one section, including {@see SCHEDULED_TASKS_KEY} for advanced, followed by the keys
     * modules registered for it on this blog ({@see PluginSettingsFields::for_section()}).
     *
     * @param string $section Section name.
     * @return list<string> Empty for unknown sections.
     */
    public static function keys_for(string $section): array
    {
        if (!isset(self::KEYS[$section])) {
            return array();
        }
        return \array_values(\array_merge(self::KEYS[$section], \array_keys(\AmeliaStay\Infrastructure\WP\Options\PluginSettingsFields::for_section($section))));
    }
    /**
     * Keys of one section that live in the settings JSON.
     *
     * @param string $section Section name.
     * @return list<string>
     */
    public static function stored_keys_for(string $section): array
    {
        return \array_values(\array_filter(self::keys_for($section), static fn(string $key): bool => !\in_array($key, array(self::SCHEDULED_TASKS_KEY, self::USAGE_TRACKING_KEY), \true)));
    }
}
