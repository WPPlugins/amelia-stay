<?php

/**
 * Current-user calendar preference persistence.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\UserOptions;

defined( 'ABSPATH' ) || exit;

/**
 * Stores personal calendar preferences as a site-scoped WordPress user option.
 */
final class RateCalendarPreferences
{
    public const OPTION_KEY = 'ameliastay_rate_calendar_preferences';
    private const STORAGE_VERSION = 1;
    /**
     * Load normalized preferences for a user without writing defaults.
     *
     * @param int $user_id WordPress user ID.
     * @return array<string, bool|string>
     */
    public static function load(int $user_id): array
    {
        $stored = \get_user_option(self::OPTION_KEY, $user_id);
        if (!\is_array($stored) || self::STORAGE_VERSION !== ($stored['version'] ?? null) || !isset($stored['preferences']) || !\is_array($stored['preferences'])) {
            return \AmeliaStay\Infrastructure\WP\UserOptions\RateCalendarPreferencesNormalizer::defaults();
        }
        return \AmeliaStay\Infrastructure\WP\UserOptions\RateCalendarPreferencesNormalizer::normalize($stored['preferences']);
    }
    /**
     * Persist a complete normalized preference set for a user.
     *
     * @param int                  $user_id    WordPress user ID.
     * @param array<string, mixed> $preferences Validated preferences.
     */
    public static function save(int $user_id, array $preferences): bool
    {
        $stored = array('version' => self::STORAGE_VERSION, 'preferences' => \AmeliaStay\Infrastructure\WP\UserOptions\RateCalendarPreferencesNormalizer::normalize($preferences));
        if (\get_user_option(self::OPTION_KEY, $user_id) === $stored) {
            return \true;
        }
        return \false !== \update_user_option($user_id, self::OPTION_KEY, $stored);
    }
    /**
     * Remove this site's calendar preferences for every user during uninstall.
     */
    public static function delete_all_for_current_site(): void
    {
        global $wpdb;
        $meta_key = $wpdb->get_blog_prefix() . self::OPTION_KEY;
        \delete_metadata('user', 0, $meta_key, '', \true);
    }
}
