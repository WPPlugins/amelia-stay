<?php

/**
 * Extra links in the Amelia Stay row on the Plugins screen.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Bootstrap;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\WP\Access\Capabilities;
/**
 * Adds a Settings link next to "Deactivate" and a Docs link next to "Visit plugin site".
 */
final class PluginLinksBootstrap
{
    /**
     * Public documentation for Amelia Stay.
     *
     * @var string
     */
    public const DOCS_URL = 'https://stay.wpamelia.com/docs';
    /**
     * Admin page slug of the global Settings screen.
     *
     * @var string
     */
    public const SETTINGS_PAGE = 'ameliastay-settings';
    /**
     * Register the action link and row meta filters.
     */
    public static function register_hooks(): void
    {
        \add_filter('plugin_action_links_' . \AMELIA_STAY_PLUGIN_SLUG, array(self::class, 'add_action_links'));
        \add_filter('plugin_row_meta', array(self::class, 'add_row_meta'), 10, 2);
    }
    /**
     * Put a Settings link first, for users who may open the Settings screen.
     *
     * @param array<int|string,string> $links Action links of this plugin's row.
     * @return array<int|string,string>
     */
    public static function add_action_links(array $links): array
    {
        if (!\current_user_can(Capabilities::MANAGE_SETTINGS)) {
            return $links;
        }
        $settings = \sprintf('<a href="%s">%s</a>', \esc_url(\admin_url('admin.php?page=' . self::SETTINGS_PAGE)), \esc_html__('Settings', 'amelia-stay'));
        return array('settings' => $settings) + $links;
    }
    /**
     * Append the Docs link to this plugin's row only.
     *
     * @param array<int|string,string> $links       Row meta links.
     * @param string                   $plugin_file Plugin basename of the row.
     * @return array<int|string,string>
     */
    public static function add_row_meta(array $links, string $plugin_file): array
    {
        if (\AMELIA_STAY_PLUGIN_SLUG !== $plugin_file) {
            return $links;
        }
        $links['docs'] = \sprintf('<a href="%s" target="_blank" rel="noopener noreferrer">%s</a>', \esc_url(self::DOCS_URL), \esc_html__('Docs', 'amelia-stay'));
        return $links;
    }
}
