<?php

/**
 * Uninstall routine for one site.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Uninstall;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\Logger\Storage\WordPressUploadsLogPathResolver;
use AmeliaStay\Infrastructure\Persistence\Schema\SchemaManager;
use AmeliaStay\Infrastructure\WP\Access\Capabilities;
use AmeliaStay\Infrastructure\WP\Access\RoleManager;
use AmeliaStay\Infrastructure\WP\Options\PluginSettings;
use AmeliaStay\Infrastructure\WP\Frontend\BookingPage;
use AmeliaStay\Infrastructure\WP\UserOptions\CalendarPreferences;
use AmeliaStay\Infrastructure\WP\UserOptions\RateCalendarPreferences;
/**
 * Removes the current site's plugin state on uninstall (AMST-214).
 *
 * Data is kept by default. Every uninstall removes runtime coordination state
 * (cron events, locks, rate-limiter buckets, transients, MCP sessions) and touches no plugin
 * table and nothing of Amelia Stay Pro. Tables, settings, the PII key, roles,
 * user preferences, logs and every `ameliastay_*` option, those of
 * Amelia Stay Pro included, are removed only when the site's `delete_data_on_uninstall`
 * setting is on.
 *
 * It runs from uninstall.php without the main plugin file, so nothing here may
 * use an `AMELIA_STAY_*` constant, the DI container, or a hook registered at boot.
 */
final class SiteUninstaller
{
    /** User meta key of the MCP sessions. */
    private const MCP_SESSIONS_META = 'ameliastay_mcp_adapter_sessions';
    /**
     * Prefix sweeps on the current site's options table.
     *
     * @var OptionSweeper
     */
    private \AmeliaStay\Infrastructure\WP\Uninstall\OptionSweeper $options;
    /**
     * Log directory of the current site.
     *
     * @var WordPressUploadsLogPathResolver
     */
    private WordPressUploadsLogPathResolver $log_paths;
    /**
     * Constructor.
     *
     * @param object                               $wpdb      WordPress database, already switched to the site.
     * @param WordPressUploadsLogPathResolver|null $log_paths Log directory override (tests); the site's uploads directory by default.
     */
    public function __construct(object $wpdb, ?WordPressUploadsLogPathResolver $log_paths = null)
    {
        $this->options = new \AmeliaStay\Infrastructure\WP\Uninstall\OptionSweeper($wpdb);
        $this->log_paths = $log_paths ?? new WordPressUploadsLogPathResolver();
    }
    /**
     * Uninstall the current site.
     *
     * The decision is read before anything is removed, and the settings option
     * that holds it is the last thing the delete branch removes, so an
     * interrupted uninstall reaches the same decision when it is retried.
     *
     * @throws \RuntimeException When the delete branch cannot remove the log directory or drop a table.
     */
    public function run(): void
    {
        $deletes_data = \AmeliaStay\Infrastructure\WP\Uninstall\UninstallPolicy::deletes_data();
        $this->remove_runtime_state();
        if ($deletes_data) {
            $this->remove_all_data();
        }
    }
    /**
     * Remove state that is safe to lose at any moment. Runs no statement against a plugin table.
     */
    private function remove_runtime_state(): void
    {
        foreach (\AmeliaStay\Infrastructure\WP\Uninstall\PluginDataInventory::cron_hooks() as $hook) {
            \wp_unschedule_hook($hook);
        }
        foreach (\AmeliaStay\Infrastructure\WP\Uninstall\PluginDataInventory::runtime_option_keys() as $key) {
            \delete_option($key);
        }
        $this->options->delete_by_prefixes(\AmeliaStay\Infrastructure\WP\Uninstall\PluginDataInventory::runtime_option_prefixes());
        foreach (\AmeliaStay\Infrastructure\WP\Uninstall\PluginDataInventory::runtime_transients() as $transient) {
            \delete_transient($transient);
        }
        $this->options->delete_by_prefixes(\AmeliaStay\Infrastructure\WP\Uninstall\PluginDataInventory::transient_row_prefixes(), \AmeliaStay\Infrastructure\WP\Uninstall\PluginDataInventory::foreign_transient_row_prefixes());
        // Our bundled MCP adapter stores sessions under the plain key, on a network under one key per site.
        foreach (array(self::MCP_SESSIONS_META, self::MCP_SESSIONS_META . '_' . \get_current_blog_id()) as $key) {
            \delete_metadata('user', 0, $key, '', \true);
        }
        if (\wp_cache_supports('flush_group')) {
            foreach (\AmeliaStay\Infrastructure\WP\Uninstall\PluginDataInventory::object_cache_groups() as $group) {
                \wp_cache_flush_group($group);
            }
        }
    }
    /**
     * Trash only plugin-owned pages, and never turn trashing into permanent deletion.
     *
     * @param bool $trash_enabled Whether WordPress keeps trashed posts.
     * @throws \RuntimeException When an owned page remains outside the trash.
     */
    private function trash_booking_pages(bool $trash_enabled): void
    {
        if (!$trash_enabled) {
            return;
        }
        $pages = \get_posts(array('post_type' => 'page', 'post_status' => array_values(array_diff(\get_post_stati(), array('trash'))), 'meta_key' => BookingPage::META_KEY, 'numberposts' => -1, 'fields' => 'ids'));
        foreach ($pages as $id) {
            \wp_trash_post((int) $id);
            $page = \get_post((int) $id);
            if ($page instanceof \WP_Post && 'trash' !== $page->post_status) {
                throw new \RuntimeException(\sprintf(
                    /* translators: %d: plugin-created booking page ID. */
                    \esc_html__('Amelia Stay could not move its booking page %d to the trash. Move it to the trash manually, then delete the plugin again.', 'amelia-stay'),
                    (int) $id
                ));
            }
        }
    }
    /**
     * Remove everything the plugin stored for the current site. The settings option goes last.
     *
     * @throws \RuntimeException When logs, owned pages or tables cannot be removed.
     */
    private function remove_all_data(): void
    {
        // Stop on retained files or pages while tables and the deletion opt-in remain.
        $this->remove_log_directory();
        $this->trash_booking_pages(!(defined('EMPTY_TRASH_DAYS') && !\EMPTY_TRASH_DAYS));
        (new SchemaManager())->drop_all_tables();
        Capabilities::unregister();
        RoleManager::unregister();
        CalendarPreferences::delete_all_for_current_site();
        RateCalendarPreferences::delete_all_for_current_site();
        global $wpdb;
        foreach (\AmeliaStay\Infrastructure\WP\Uninstall\PluginDataInventory::owned_user_option_keys() as $key) {
            \delete_metadata('user', 0, $wpdb->get_blog_prefix() . $key, '', \true);
        }
        foreach (\array_merge(SchemaManager::get_all_option_keys(), \AmeliaStay\Infrastructure\WP\Uninstall\PluginDataInventory::RETIRED_OPTIONS) as $key) {
            if (PluginSettings::OPTION_KEY !== $key) {
                \delete_option($key);
            }
        }
        // The opt-in means "leave nothing": the data of Amelia Stay Pro goes too,
        // whether or not Pro is still installed or its own uninstall ever runs.
        foreach (\AmeliaStay\Infrastructure\WP\Uninstall\PluginDataInventory::pro_transients() as $transient) {
            \delete_transient($transient);
        }
        $this->options->delete_by_prefixes(\AmeliaStay\Infrastructure\WP\Uninstall\PluginDataInventory::transient_row_prefixes());
        $this->options->delete_by_prefixes(\AmeliaStay\Infrastructure\WP\Uninstall\PluginDataInventory::owned_option_prefixes(), array(), array(PluginSettings::OPTION_KEY));
        \delete_option(PluginSettings::OPTION_KEY);
    }
    /**
     * Remove the log directory, or stop the uninstall when the files cannot be deleted.
     *
     * Log files hold booking and payment events. Leaving them behind without a
     * word would break the opt-in, and the retry would no longer see it.
     *
     * @throws \RuntimeException When the directory is still there.
     */
    private function remove_log_directory(): void
    {
        if ($this->log_paths->remove_log_directory()) {
            return;
        }
        throw new \RuntimeException(\sprintf(
            /* translators: %s: absolute path of the log directory. */
            \esc_html__('Amelia Stay could not delete its log directory %s. Remove it manually, then delete the plugin again.', 'amelia-stay'),
            \esc_html($this->log_paths->get_logs_directory())
        ));
    }
}
