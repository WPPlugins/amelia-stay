<?php

/**
 * WordPress plugin integration.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\WP;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\WP\Bootstrap\ContainerTaskBootstrap;
use AmeliaStay\Infrastructure\WP\Bootstrap\ProModuleBootstrap;
use AmeliaStay\Infrastructure\Container\ContainerFactory;
use AmeliaStay\Infrastructure\Logger\Storage\WordPressUploadsLogPathResolver;
use AmeliaStay\Infrastructure\Scheduler\TaskRegistry;
use AmeliaStay\Infrastructure\WP\Access\Capabilities;
use AmeliaStay\Infrastructure\WP\Asset\AssetManager;
use AmeliaStay\Infrastructure\WP\Bootstrap\AccessBootstrap;
use AmeliaStay\Infrastructure\WP\Bootstrap\BookingBlockBootstrap;
use AmeliaStay\Infrastructure\WP\Bootstrap\BookingDiviBootstrap;
use AmeliaStay\Infrastructure\WP\Bootstrap\BookingElementorBootstrap;
use AmeliaStay\Infrastructure\WP\Bootstrap\BookingNotificationBootstrap;
use AmeliaStay\Infrastructure\WP\Bootstrap\BookingShortcodeBootstrap;
use AmeliaStay\Infrastructure\WP\Bootstrap\BookingPageBootstrap;
use AmeliaStay\Infrastructure\WP\Bootstrap\EmailNotificationBootstrap;
use AmeliaStay\Infrastructure\WP\Bootstrap\PaymentHookBootstrap;
use AmeliaStay\Infrastructure\WP\Bootstrap\ApplePayDomainBootstrap;
use AmeliaStay\Infrastructure\WP\Bootstrap\McpBootstrap;
use AmeliaStay\Infrastructure\WP\Bootstrap\MiddlewareConnectCallbackBootstrap;
use AmeliaStay\Infrastructure\WP\Bootstrap\ModuleSchemaBootstrap;
use AmeliaStay\Infrastructure\WP\Bootstrap\PiiEncryptionOptionBootstrap;
use AmeliaStay\Infrastructure\WP\Bootstrap\PluginLinksBootstrap;
use AmeliaStay\Infrastructure\WP\Bootstrap\PrivacyPolicyBootstrap;
use AmeliaStay\Infrastructure\WP\Bootstrap\SchedulerBootstrap;
use AmeliaStay\Infrastructure\WP\Bootstrap\SchemaMigrationBootstrap;
use AmeliaStay\Infrastructure\WP\Bootstrap\UsageTrackingBootstrap;
use AmeliaStay\Infrastructure\WP\Options\PluginSettings;
use AmeliaStay\Infrastructure\WP\Rest\RouteRegistrar;
use AmeliaStay\Infrastructure\WP\Uninstall\SiteUninstaller;
use AmeliaStayVendor\Psr\Log\LoggerInterface;
use Throwable;
/**
 * Bootstraps plugin hooks and lifecycle operations.
 */
final class Plugin
{
    private const DEFAULT_SITE_BATCH_SIZE = 200;
    /**
     * Daily WP-Cron hook that removes expired log files.
     *
     * @var string
     */
    public const LOG_CLEANUP_HOOK = 'ameliastay_logs_cleanup_daily';
    /**
     * WP-Cron hook that deletes expired booking locks.
     *
     * @var string
     */
    public const BOOKING_LOCK_CLEANUP_HOOK = 'ameliastay_expire_booking_locks';
    /**
     * Shared fifteen-minute WP-Cron schedule slug (booking locks, email queue).
     *
     * @var string
     */
    public const CRON_INTERVAL_FIFTEEN_MINUTES = 'ameliastay_fifteen_minutes';
    /**
     * Option name: hex-encoded 32-byte AES key for guest PII (64 hex chars; created once by PiiEncryptionOptionBootstrap::ensure(), never replaced).
     *
     * @var string
     */
    public const PII_ENCRYPTION_KEY_OPTION = 'ameliastay_pii_encryption_key';
    /**
     * Initialize plugin hooks.
     */
    public static function init(): void
    {
        \load_plugin_textdomain(\AMELIA_STAY_DOMAIN, false, dirname(\AMELIA_STAY_PLUGIN_SLUG) . '/languages/');
        \add_action('admin_menu', array(self::class, 'register_admin_menu'), 20);
        \add_action('admin_enqueue_scripts', array(AssetManager::class, 'enqueue_admin_assets'));
        PluginLinksBootstrap::register_hooks();
        if (!defined('AMELIA_STAY_VENDOR_AUTOLOAD') || !\AMELIA_STAY_VENDOR_AUTOLOAD) {
            \add_action('admin_notices', array(self::class, 'register_missing_dependency_notice'));
            return;
        }
        ContainerFactory::get_module_registry();
        \add_action('admin_notices', static function (): void {
            ContainerFactory::get_pro_compatibility()->render_notice();
        });
        if (!SchemaMigrationBootstrap::upgrade()) {
            return;
        }
        ModuleSchemaBootstrap::upgrade(ContainerFactory::get_module_registry());
        AccessBootstrap::ensure();
        PluginSettings::ensure_defaults_installed();
        self::ensure_pii_encryption_options();
        PiiEncryptionOptionBootstrap::register_hooks();
        self::register_log_cleanup_hook();
        self::schedule_log_cleanup();
        self::register_booking_lock_cleanup();
        SchedulerBootstrap::register_hooks();
        SchedulerBootstrap::schedule_all();
        EmailNotificationBootstrap::register_hooks();
        BookingNotificationBootstrap::register_hooks(ContainerFactory::get_container()->get(LoggerInterface::class));
        PaymentHookBootstrap::register_hooks();
        PrivacyPolicyBootstrap::register_hooks();
        MiddlewareConnectCallbackBootstrap::register_hooks();
        ApplePayDomainBootstrap::register_hooks();
        \AmeliaStay\Infrastructure\WP\Cache\BookingCacheControl::register_hooks();
        BookingShortcodeBootstrap::register_hooks();
        BookingBlockBootstrap::register_hooks();
        BookingElementorBootstrap::register_hooks();
        BookingDiviBootstrap::register_hooks();
        BookingPageBootstrap::register_hooks();
        \add_action('rest_api_init', array(self::class, 'register_rest_routes'));
        McpBootstrap::register_hooks();
        ProModuleBootstrap::boot(ContainerFactory::get_container());
        // After module boot, so recurrences a module adds to cron_schedules in boot() exist when its tasks are scheduled.
        ContainerTaskBootstrap::register();
        \do_action('ameliastay_after_boot', ContainerFactory::get_container());
        UsageTrackingBootstrap::boot(\AMELIA_STAY_PATH . '/amelia-stay.php');
    }
    /**
     * Register WordPress REST routes from the DI container.
     *
     * @throws Throwable When route registration fails.
     */
    public static function register_rest_routes(): void
    {
        try {
            $container = ContainerFactory::get_container();
            $route_registrar = new RouteRegistrar($container);
            $route_registrar->register_routes();
        } catch (Throwable $exception) {
            $is_debug_mode = \defined('WP_DEBUG') && (bool) \constant('WP_DEBUG') || \defined('WP_ENV') && 'development' === (string) \constant('WP_ENV');
            if ($is_debug_mode) {
                throw $exception;
            }
            if (\is_admin()) {
                \wp_die(\esc_html__('Amelia Stay could not initialize REST routes. Check debug logs for details.', 'amelia-stay'));
            }
        }
    }
    /**
     * Render admin notice when dependency container is unavailable.
     */
    public static function register_missing_dependency_notice(): void
    {
        if (!\current_user_can('manage_options')) {
            return;
        }
        echo '<div class="notice notice-warning"><p>';
        echo \esc_html__('Amelia Stay dependencies are missing. Please run composer install before using REST features.', 'amelia-stay');
        echo '</p></div>';
    }
    /**
     * Run on plugin activation.
     *
     * Creates database tables (via SchemaManager) and persists version
     * metadata for every target site.
     *
     * @param bool $network_wide Whether plugin is activated network-wide.
     */
    public static function activation($network_wide): void
    {
        $network_wide = (bool) $network_wide;
        self::for_each_target_site($network_wide, static function (): void {
            SchemaMigrationBootstrap::install();
            ModuleSchemaBootstrap::upgrade(ContainerFactory::get_module_registry());
            AccessBootstrap::register();
            self::bootstrap_log_storage();
            self::schedule_log_cleanup();
            self::schedule_booking_lock_cleanup();
            SchedulerBootstrap::schedule_all(\true);
            PluginSettings::ensure_defaults_installed();
            BookingPageBootstrap::install();
            \update_option('ameliastay_version', \AMELIA_STAY_VERSION, \true);
            \add_option('ameliastay_installed_at', \gmdate('c'));
            self::ensure_pii_encryption_options();
        });
        if (\is_multisite() && $network_wide) {
            \update_site_option('ameliastay_network_activated', \true);
        } else {
            \delete_site_option('ameliastay_network_activated');
        }
    }
    /**
     * Ensure the PII key exists (generated once, never replaced; encryption off by default).
     */
    public static function ensure_pii_encryption_options(): void
    {
        PiiEncryptionOptionBootstrap::ensure();
    }
    /**
     * Run on plugin deactivation.
     *
     * @param bool $_network_wide Whether plugin is deactivated network-wide.
     */
    public static function deactivation(bool $_network_wide = \false): void
    {
        self::for_each_target_site($_network_wide, static function (): void {
            self::clear_log_cleanup_schedule();
            self::clear_booking_lock_cleanup_schedule();
            SchedulerBootstrap::unschedule_all();
            TaskRegistry::unschedule_container_tasks();
        });
        // Keep options intact on deactivation; uninstall decides what is removed.
    }
    /**
     * Run on plugin uninstall (called from uninstall.php, which does not load the main plugin file).
     *
     * Network orchestrator only: on multisite it visits every blog regardless of
     * how the plugin was activated, and each blog follows its own
     * `delete_data_on_uninstall` setting through {@see SiteUninstaller}. Data is
     * kept unless that setting is on.
     */
    public static function uninstall(): void
    {
        self::for_each_target_site(\is_multisite(), static function (): void {
            global $wpdb;
            (new SiteUninstaller($wpdb))->run();
        });
        \delete_site_option('ameliastay_network_activated');
    }
    /**
     * Register the daily log cleanup callback.
     */
    private static function register_log_cleanup_hook(): void
    {
        \add_action(self::LOG_CLEANUP_HOOK, array(self::class, 'cleanup_logs'));
    }
    /**
     * Ensure a daily cleanup event is scheduled.
     */
    private static function schedule_log_cleanup(): void
    {
        if (\false !== \wp_next_scheduled(self::LOG_CLEANUP_HOOK)) {
            return;
        }
        \wp_schedule_event(\time() + 60, 'daily', self::LOG_CLEANUP_HOOK);
    }
    /**
     * Clear all scheduled cleanup events.
     */
    private static function clear_log_cleanup_schedule(): void
    {
        \wp_clear_scheduled_hook(self::LOG_CLEANUP_HOOK);
    }
    /**
     * Ensure log directory and security files exist.
     */
    private static function bootstrap_log_storage(): void
    {
        $path_resolver = new WordPressUploadsLogPathResolver();
        $path_resolver->ensure_log_directory();
        $path_resolver->ensure_security_files();
        $path_resolver->hide_guessable_names();
    }
    /**
     * Cron callback: remove expired log files.
     */
    public static function cleanup_logs(): void
    {
        $retention_days = PluginSettings::load()->log_retention_days;
        if (1 > $retention_days) {
            $retention_days = PluginSettings::DEFAULT_LOG_RETENTION_DAYS;
        }
        $path_resolver = new WordPressUploadsLogPathResolver();
        try {
            $path_resolver->cleanup_old_files($retention_days);
        } catch (Throwable $e) {
            try {
                ContainerFactory::get_container()->get(LoggerInterface::class)->error('Amelia Stay: log cleanup failed', array('exception' => $e, 'retention_days' => $retention_days));
            } catch (Throwable $_) {
                \wp_trigger_error(__METHOD__, \__('Amelia Stay: log cleanup failed', 'amelia-stay'));
            }
        }
    }
    /**
     * Register WP-Cron booking lock cleanup with a 15-minute interval.
     */
    private static function register_booking_lock_cleanup(): void
    {
        \add_filter('cron_schedules', static function (array $schedules): array {
            if (!isset($schedules[self::CRON_INTERVAL_FIFTEEN_MINUTES])) {
                $schedules[self::CRON_INTERVAL_FIFTEEN_MINUTES] = array(
                    'interval' => 900,
                    // Intentionally not translated: cron_schedules fires before init,
                    // so calling __() here triggers _load_textdomain_just_in_time.
                    // The display label is only shown in WP admin cron debug screens.
                    'display' => 'Every fifteen minutes',
                );
            }
            return $schedules;
        });
        \add_action(self::BOOKING_LOCK_CLEANUP_HOOK, array(self::class, 'expire_booking_locks'));
        self::schedule_booking_lock_cleanup();
    }
    /**
     * Schedule the booking lock cleanup cron if not already scheduled.
     */
    private static function schedule_booking_lock_cleanup(): void
    {
        if (\false !== \wp_next_scheduled(self::BOOKING_LOCK_CLEANUP_HOOK)) {
            return;
        }
        \wp_schedule_event(\time(), self::CRON_INTERVAL_FIFTEEN_MINUTES, self::BOOKING_LOCK_CLEANUP_HOOK);
    }
    /**
     * Clear the booking lock cleanup cron schedule.
     */
    private static function clear_booking_lock_cleanup_schedule(): void
    {
        \wp_clear_scheduled_hook(self::BOOKING_LOCK_CLEANUP_HOOK);
    }
    /**
     * Cron callback: delete expired booking locks.
     */
    public static function expire_booking_locks(): void
    {
        try {
            $container = ContainerFactory::get_container();
            $repo = $container->get(\AmeliaStay\Domain\Booking\Repository\BookingLockRepositoryInterface::class);
            $repo->delete_expired();
        } catch (Throwable $exception) {
            \wp_trigger_error(__METHOD__, \__('Amelia Stay: booking lock cleanup failed', 'amelia-stay'));
        }
        try {
            $container = ContainerFactory::get_container();
            $repo = $container->get(\AmeliaStay\Domain\Booking\Repository\ConfirmKeyRepositoryInterface::class);
            $clock = $container->get(\AmeliaStay\Domain\Availability\Port\ClockProviderInterface::class);
            $repo->delete_expired($clock->now());
        } catch (Throwable $exception) {
            \wp_trigger_error(__METHOD__, \__('Amelia Stay: booking confirmation key cleanup failed', 'amelia-stay'));
        }
    }
    /**
     * Execute callback for the current site or all sites on network-wide action.
     *
     * @param bool     $network_wide Whether the action targets all sites in multisite.
     * @param callable $callback     Callback that performs option operations on current blog.
     */
    private static function for_each_target_site(bool $network_wide, callable $callback): void
    {
        if (!$network_wide || !\is_multisite()) {
            $callback();
            return;
        }
        $batch_size = (int) \apply_filters('ameliastay_site_batch_size', self::DEFAULT_SITE_BATCH_SIZE);
        if (1 > $batch_size) {
            $batch_size = self::DEFAULT_SITE_BATCH_SIZE;
        }
        $offset = 0;
        while (\true) {
            $sites = (array) \get_sites(array('fields' => 'ids', 'number' => $batch_size, 'offset' => $offset, 'orderby' => 'id', 'order' => 'ASC'));
            if (array() === $sites) {
                break;
            }
            foreach ($sites as $site_id) {
                \switch_to_blog((int) $site_id);
                ContainerFactory::reset();
                try {
                    $callback();
                } finally {
                    \restore_current_blog();
                    ContainerFactory::reset();
                }
            }
            $processed = \count($sites);
            $offset += $processed;
            if ($processed < $batch_size) {
                break;
            }
        }
    }
    /** Register the global Settings page. */
    private static function register_settings_menu(): void
    {
        \add_submenu_page('ameliastay', \__('Settings', 'amelia-stay'), \__('Settings', 'amelia-stay'), Capabilities::MANAGE_SETTINGS, 'ameliastay-settings', static function (): void {
            echo '<div id="ameliastay-admin"></div>';
        });
    }
    /**
     * Register admin menu root page.
     */
    public static function register_admin_menu(): void
    {
        \add_menu_page(\__('Amelia Stay', 'amelia-stay'), \__('Amelia Stay', 'amelia-stay'), Capabilities::MANAGE_BOOKINGS, 'ameliastay', static function (): void {
            echo '<div id="ameliastay-admin"></div>';
        }, \AMELIA_STAY_URL . 'public/img/amelia-logo-admin-icon.svg', \AmeliaStay\Infrastructure\WP\AdminMenuPosition::after('amelia', 56.1));
        \add_submenu_page('ameliastay', \__('Dashboard', 'amelia-stay'), \__('Dashboard', 'amelia-stay'), Capabilities::MANAGE_BOOKINGS, 'ameliastay-dashboard', static function (): void {
            echo '<div id="ameliastay-admin"></div>';
        });
        \add_submenu_page('ameliastay', \__('Calendar', 'amelia-stay'), \__('Calendar', 'amelia-stay'), Capabilities::MANAGE_BOOKINGS, 'ameliastay-calendar', static function (): void {
            echo '<div id="ameliastay-admin"></div>';
        });
        \add_submenu_page('ameliastay', \__('Bookings', 'amelia-stay'), \__('Bookings', 'amelia-stay'), Capabilities::MANAGE_BOOKINGS, 'ameliastay-bookings', static function (): void {
            echo '<div id="ameliastay-admin"></div>';
        });
        \add_submenu_page('ameliastay', \__('Property', 'amelia-stay'), \__('Property', 'amelia-stay'), Capabilities::MANAGE_PROPERTIES, 'ameliastay-property', static function (): void {
            echo '<div id="ameliastay-admin"></div>';
        });
        \add_submenu_page('ameliastay', \__('Guests', 'amelia-stay'), \__('Guests', 'amelia-stay'), Capabilities::MANAGE_GUESTS, 'ameliastay-guests', static function (): void {
            echo '<div id="ameliastay-admin"></div>';
        });
        \add_submenu_page('ameliastay', \__('Pricing', 'amelia-stay'), \__('Pricing', 'amelia-stay'), Capabilities::MANAGE_RATES, 'ameliastay-pricing', static function (): void {
            echo '<div id="ameliastay-admin"></div>';
        });
        \add_submenu_page('ameliastay', \__('Finance', 'amelia-stay'), \__('Finance', 'amelia-stay'), Capabilities::MANAGE_FINANCE, 'ameliastay-finance', static function (): void {
            echo '<div id="ameliastay-admin"></div>';
        });
        self::register_settings_menu();
        ProModuleBootstrap::register_admin_pages();
        \remove_submenu_page('ameliastay', 'ameliastay');
    }
}
