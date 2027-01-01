<?php

/**
 * Frontend asset enqueuing for admin and public views.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\WP\Asset;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Notice\DismissNoticeService;
use AmeliaStay\Domain\Property\Repository\PropertyQueryFilter;
use AmeliaStay\Domain\Property\Repository\PropertyRepositoryInterface;
use AmeliaStay\Infrastructure\Container\ContainerFactory;
use AmeliaStay\Infrastructure\WP\Access\Capabilities;
use AmeliaStay\Infrastructure\WP\Bootstrap\ProModuleBootstrap;
use AmeliaStay\Infrastructure\WP\Options\PluginOptions;
use AmeliaStay\Infrastructure\WP\Options\PluginSettings;
use AmeliaStay\Infrastructure\WP\Options\UsageTrackingSettings;
use AmeliaStay\Infrastructure\WP\Setup\WpDemoStateStorage;
use AmeliaStay\Infrastructure\WP\Translations\TranslationSupport;
use AmeliaStay\Infrastructure\WP\Translations\AdminLabels;
use AmeliaStay\Infrastructure\WP\UserOptions\CalendarPreferences;
use Throwable;
/**
 * Handles asset registration through the manifest Vite writes.
 *
 * Local requests use Vite HMR when its dev manifest exists.
 * Public ngrok requests always use built files from the production manifest.
 */
final class AssetManager
{
    /**
     * Admin screens that host the Vue application.
     */
    private const ADMIN_PAGE_HOOKS = array('toplevel_page_ameliastay-settings', 'ameliastay_page_ameliastay-settings', 'amelia-stay_page_ameliastay-settings', 'ameliastay-settings_page_ameliastay-settings', 'toplevel_page_ameliastay', 'toplevel_page_ameliastay-pricing', 'ameliastay_page_ameliastay-pricing', 'amelia-stay_page_ameliastay-pricing', 'ameliastay-pricing_page_ameliastay-pricing', 'toplevel_page_ameliastay-dashboard', 'toplevel_page_ameliastay-guests', 'toplevel_page_ameliastay-finance', 'toplevel_page_ameliastay-property', 'toplevel_page_ameliastay-calendar', 'ameliastay_page_ameliastay-guests', 'ameliastay_page_ameliastay-dashboard', 'ameliastay_page_ameliastay-finance', 'ameliastay_page_ameliastay-property', 'ameliastay_page_ameliastay-calendar', 'ameliastay_page_ameliastay-bookings', 'amelia-stay_page_ameliastay-bookings', 'toplevel_page_ameliastay-bookings', 'amelia-stay_page_ameliastay-guests', 'amelia-stay_page_ameliastay-dashboard', 'amelia-stay_page_ameliastay-finance', 'amelia-stay_page_ameliastay-property', 'amelia-stay_page_ameliastay-calendar', 'ameliastay-guests_page_ameliastay-guests', 'ameliastay-finance_page_ameliastay-finance', 'ameliastay-property_page_ameliastay-property', 'ameliastay-calendar_page_ameliastay-calendar');
    /**
     * Enqueue admin dashboard assets on the Amelia Stay admin page.
     *
     * @param string $hook The current admin page hook suffix.
     */
    public static function enqueue_admin_assets(string $hook): void
    {
        if (!\in_array($hook, self::admin_page_hooks(), \true)) {
            return;
        }
        \wp_enqueue_media();
        $dist_path = (string) \apply_filters('ameliastay_admin_asset_dist_path', \AMELIA_STAY_PATH . '/packages/admin/dist');
        $dist_path = ContainerFactory::get_pro_compatibility()->asset_dist_path($dist_path, \AMELIA_STAY_PATH . '/packages/admin/dist');
        \AmeliaStay\Infrastructure\WP\Asset\AdminAssetLoader::enqueue($dist_path);
        $bundle_css = $dist_path . '/assets/style.css';
        if (\file_exists($bundle_css) && !\AmeliaStay\Infrastructure\WP\Asset\AdminAssetLoader::uses_dev_server($dist_path)) {
            \wp_enqueue_style('ameliastay-admin-bundle', \AmeliaStay\Infrastructure\WP\Asset\BuiltAssets::url($dist_path) . '/assets/style.css', array(), \AMELIA_STAY_VERSION);
        }
        self::version_admin_assets($dist_path);
        \wp_add_inline_script('ameliastay-admin', 'window.ameliaStayAdmin = ' . (string) \wp_json_encode(self::admin_config($hook), \JSON_HEX_TAG | \JSON_HEX_AMP) . ';', 'before');
    }
    /**
     * Build the payload emitted to window.ameliaStayAdmin.
     *
     * @param string $hook Current admin page hook.
     * @return array<string, mixed>
     */
    public static function admin_config(string $hook): array
    {
        $plugin_settings = PluginSettings::load();
        $locale = TranslationSupport::display_locale();
        $admin_labels = AdminLabels::all();
        $english_labels = AdminLabels::all('en_US');
        $current_page = self::current_admin_page($hook);
        $admin_config = array('restUrl' => \rest_url(\AMELIA_STAY_REST_NAMESPACE . '/'), 'nonce' => \wp_create_nonce('wp_rest'), 'version' => \AMELIA_STAY_VERSION, 'dismissedNotices' => ContainerFactory::get_container()->get(DismissNoticeService::class)->dismissed_ids(\get_current_user_id()), 'currentAdminPage' => $current_page, 'i18n' => array('locale' => $locale, 'fallbackLocale' => 'en_US', 'messages' => array($locale => $admin_labels, 'en_US' => $english_labels)), 'bookingPolicyPermissions' => array('canRead' => current_user_can(Capabilities::MANAGE_RATES) || current_user_can(Capabilities::MANAGE_SETTINGS), 'canManage' => current_user_can(Capabilities::MANAGE_SETTINGS)), 'settingsPermissions' => array('canManage' => current_user_can(Capabilities::MANAGE_SETTINGS)), 'windowSettings' => array('communicationLanguages' => PluginOptions::guest_communication_languages(), 'currentProperty' => self::current_property(), 'currentUserId' => get_current_user_id(), 'demo' => self::demo_state(), 'measurementSettings' => array('roomSizeUnit' => $plugin_settings->room_size_unit()), 'pageColumnSettings' => $plugin_settings->page_column_settings, 'priceSettings' => array('decimalSeparator' => $plugin_settings->decimal_separator, 'decimalPlaces' => $plugin_settings->decimal_places, 'thousandSeparator' => $plugin_settings->thousand_separator, 'symbolPosition' => $plugin_settings->symbol_position), 'usageTracking' => self::usage_tracking(), 'wordpress' => self::wordpress_settings()));
        // A site without a property is about to be set up: the welcome form suggests the country
        // of the time zone the browser reports, and that country's currency.
        if (null === $admin_config['windowSettings']['currentProperty']) {
            $countries = \AmeliaStay\Infrastructure\WP\Asset\TimeZoneCountries::map();
            $admin_config['windowSettings']['timeZoneCountries'] = $countries;
            $admin_config['windowSettings']['countryCurrencies'] = \AmeliaStay\Infrastructure\WP\Asset\TimeZoneCountries::currencies(\array_values($countries));
        }
        if ('ameliastay-calendar' === $current_page) {
            $admin_config['calendarPreferences'] = CalendarPreferences::load(\get_current_user_id());
        }
        /**
         * Filters the settings the admin screens read from window.ameliaStayAdmin. An add-on with
         * its own screens adds the values they need.
         *
         * @since 1.3.1
         *
         * @param array<string, mixed> $admin_config Settings of the admin screens.
         */
        $filtered = \apply_filters('ameliastay_admin_config', $admin_config);
        return \is_array($filtered) ? $filtered : $admin_config;
    }
    /**
     * Usage tracking state the admin screens need.
     *
     * @return array{enabled: bool, canManage: bool}
     */
    private static function usage_tracking(): array
    {
        $usage_tracking = ContainerFactory::get_container()->get(UsageTrackingSettings::class);
        return array(
            // The setup wizard's switch starts from the stored choice.
            'enabled' => $usage_tracking->is_enabled(),
            'canManage' => \current_user_can(UsageTrackingSettings::CAPABILITY),
        );
    }
    /**
     * Whether the admin screen with this hook suffix renders the dashboard app: the top-level
     * Amelia Stay page and its Dashboard submenu, which show the setup wizard until a property exists.
     *
     * @param string $hook Admin page hook suffix (a plugin page's screen id).
     */
    public static function renders_dashboard(string $hook): bool
    {
        return \in_array($hook, self::admin_page_hooks(), \true) && 'ameliastay-dashboard' === self::current_admin_page($hook);
    }
    /**
     * Admin hooks contributed by core and accepted modules.
     *
     * @return list<string>
     */
    private static function admin_page_hooks(): array
    {
        return \array_merge(self::ADMIN_PAGE_HOOKS, \array_keys(ProModuleBootstrap::admin_page_hooks()));
    }
    /**
     * Whether "Explore with demo data" is installed, and which property it is: the dashboard shows
     * a banner with "Remove demo data" while it is.
     *
     * @return array{active: bool, propertyId: int|null}
     */
    private static function demo_state(): array
    {
        $state = (new WpDemoStateStorage())->load();
        return array('active' => null !== $state, 'propertyId' => null === $state ? null : $state['property_id']);
    }
    /**
     * WordPress display settings shared by the admin screens.
     *
     * @return array{dateFormat: string, timeFormat: string, startOfWeek: int, timeZoneString: string, gmtOffset: float, locale: string, siteName: string, adminEmail: string}
     */
    private static function wordpress_settings(): array
    {
        return array(
            // What the site already knows: its title as the property's name, where notifications go. The
            // address is for people who can change the settings, not for everyone who opens a screen.
            'siteName' => (string) \get_bloginfo('name'),
            'adminEmail' => \current_user_can(Capabilities::MANAGE_SETTINGS) ? (string) \get_option('admin_email', '') : '',
            'dateFormat' => (string) \get_option('date_format', 'F j, Y'),
            'timeFormat' => (string) \get_option('time_format', 'g:i a'),
            'startOfWeek' => (int) \get_option('start_of_week', 1),
            'timeZoneString' => (string) \get_option('timezone_string', ''),
            'gmtOffset' => (float) \get_option('gmt_offset', 0),
            'locale' => TranslationSupport::display_locale(),
        );
    }
    /**
     * Apply one build version to all stable-name production assets.
     *
     * @param string $dist_path Admin distribution directory.
     */
    private static function version_admin_assets(string $dist_path): void
    {
        if (\AmeliaStay\Infrastructure\WP\Asset\AdminAssetLoader::uses_dev_server($dist_path)) {
            return;
        }
        $version_path = $dist_path . '/asset-version.txt';
        if (!\file_exists($version_path)) {
            return;
        }
        $version = \trim((new \SplFileObject($version_path))->fgets());
        if ('' === $version) {
            return;
        }
        $add_version = static function (string $source, string $handle) use ($version): string {
            if (strncmp($handle, 'ameliastay-admin', strlen('ameliastay-admin')) !== 0) {
                return $source;
            }
            return (string) \add_query_arg('ver', $version, \remove_query_arg('ver', $source));
        };
        \add_filter('script_loader_src', $add_version, 10, 2);
        \add_filter('style_loader_src', $add_version, 10, 2);
    }
    /**
     * Resolve current Amelia Stay admin page slug from hook suffix.
     *
     * @param string $hook Current admin hook.
     */
    private static function current_admin_page(string $hook): string
    {
        $pages = array('ameliastay-settings', 'ameliastay-pricing', 'ameliastay-bookings', 'ameliastay-calendar', 'ameliastay-finance', 'ameliastay-property', 'ameliastay-guests');
        $module_pages = ProModuleBootstrap::admin_page_hooks();
        if (isset($module_pages[$hook])) {
            return $module_pages[$hook];
        }
        foreach ($pages as $page) {
            if (strpos($hook, $page) !== \false) {
                return $page;
            }
        }
        return 'ameliastay-dashboard';
    }
    /**
     * Resolve the default property context for property-scoped admin screens.
     *
     * @return array{id:int,name:string,baseCurrency:string,timezone:string,checkInTime:string,checkOutTime:string}|null
     */
    private static function current_property(): ?array
    {
        try {
            $repository = ContainerFactory::get_container()->get(PropertyRepositoryInterface::class);
        } catch (Throwable $exception) {
            unset($exception);
            return null;
        }
        if (!$repository instanceof PropertyRepositoryInterface) {
            return null;
        }
        $properties = $repository->find_all(new PropertyQueryFilter(null, null, null, 1, 0));
        $items = $properties->all();
        $property = $items[0] ?? null;
        if (null === $property) {
            return null;
        }
        $data = $property->to_api_array();
        return array('id' => (int) $data['id'], 'name' => (string) $data['name'], 'baseCurrency' => (string) ($data['base_currency'] ?? 'USD'), 'timezone' => (string) ($data['timezone'] ?? 'UTC'), 'checkInTime' => (string) ($data['check_in_time'] ?? '15:00:00'), 'checkOutTime' => (string) ($data['check_out_time'] ?? '11:00:00'));
    }
}
