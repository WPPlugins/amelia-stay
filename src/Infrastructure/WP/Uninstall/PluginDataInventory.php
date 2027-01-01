<?php

/**
 * Names of everything the plugin stores outside its own tables.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Uninstall;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\Logger\Storage\WordPressUploadsLogPathResolver;
use AmeliaStay\Infrastructure\Persistence\Payment\TransactionActionLock;
use AmeliaStay\Infrastructure\Persistence\Schema\SchemaManager;
use AmeliaStay\Infrastructure\Scheduler\AbstractScheduledTask;
use AmeliaStay\Infrastructure\WP\Options\CalendarSyncStorage;
use AmeliaStay\Infrastructure\Scheduler\TaskRegistry;
use AmeliaStay\Infrastructure\WP\Bootstrap\ModuleSchemaBootstrap;
use AmeliaStay\Infrastructure\WP\Bootstrap\SchemaMigrationBootstrap;
use AmeliaStay\Infrastructure\WP\Lock\WPTransientLockManager;
use AmeliaStay\Infrastructure\WP\AiSetup\WpAiApplyLock;
use AmeliaStay\Infrastructure\WP\Options\OptInUsageCollector;
use AmeliaStay\Infrastructure\WP\Plugin;
use AmeliaStay\Infrastructure\WP\UserOptions\WpDismissedNoticeStore;
use AmeliaStayVendor\Melograno\UsageTracker\Collectors\BaseCollector;
use AmeliaStay\Infrastructure\WP\Rest\Middleware\RateLimiter;
/**
 * Side-effect-free lists used by uninstall.
 *
 * "Runtime" entries are coordination state (locks, rate-limiter buckets,
 * transients, cron events) that is safe to lose at any moment and is removed
 * on every uninstall. "Owned" prefixes cover every option of the base plugin
 * and of Amelia Stay Pro and are swept only when the site opted into data
 * deletion. Names
 * come from the class that writes them, so a renamed option cannot be left
 * behind silently.
 */
final class PluginDataInventory
{
    /** Options of early versions outside the owned prefixes: the calendar export range, before it moved to `ameliastay_settings`. */
    public const RETIRED_OPTIONS = array('amst_ical_export_lookahead_days');
    /**
     * Every WP-Cron hook the plugin schedules, whatever the event arguments.
     *
     * @return list<string>
     */
    public static function cron_hooks(): array
    {
        $hooks = array();
        foreach (TaskRegistry::all_tasks() as $task) {
            $hooks[] = $task->get_hook();
        }
        return \array_merge($hooks, TaskRegistry::container_task_hooks(), TaskRegistry::RETIRED_TASK_HOOKS, array(
            Plugin::LOG_CLEANUP_HOOK,
            Plugin::BOOKING_LOCK_CLEANUP_HOOK,
            CalendarSyncStorage::HOOK_SYNC_FEED,
            CalendarSyncStorage::LEGACY_HOOK_SYNC_FEED,
            CalendarSyncStorage::LEGACY_HOOK_STALE_CLEANUP,
            BaseCollector::cronHookNameForPrefix(OptInUsageCollector::CRON_HOOK_PREFIX),
            // The same send's name up to 1.3.0, on a site that never booted a newer version.
            BaseCollector::cronHookNameForSlug('ameliastay'),
        ));
    }
    /**
     * Runtime options with a fixed name.
     *
     * @return list<string>
     */
    public static function runtime_option_keys(): array
    {
        return array(SchemaManager::LOCK_KEY, WpAiApplyLock::OPTION);
    }
    /**
     * Name prefixes of runtime options: every lock family, the rate limiter and the records of refunds
     * that were removed from the store after its gateway paid them.
     *
     * @return list<string>
     */
    public static function runtime_option_prefixes(): array
    {
        return array(AbstractScheduledTask::LOCK_OPTION_PREFIX, WPTransientLockManager::FORMER_OPTION_PREFIX, TransactionActionLock::OPTION_PREFIX, \AmeliaStay\Infrastructure\Persistence\Payment\StorePaymentKeys::REFUND_LOCK_PREFIX, \AmeliaStay\Infrastructure\Persistence\Payment\StorePaymentKeys::REMOVED_REFUND_PREFIX, WordPressUploadsLogPathResolver::APPEND_LOCK_OPTION_PREFIX, RateLimiter::OPTION_PREFIX);
    }
    /**
     * Transients with a fixed name, deleted through the transient API so a
     * persistent object cache is covered too.
     *
     * @return list<string>
     */
    public static function runtime_transients(): array
    {
        return array(SchemaMigrationBootstrap::FAILURE_BACKOFF_KEY, ModuleSchemaBootstrap::FAILURE_BACKOFF_KEY, CalendarSyncStorage::RECONCILED_TRANSIENT);
    }
    /**
     * Option-row prefixes of the plugin's transients and their timeouts.
     *
     * @return list<string>
     */
    public static function transient_row_prefixes(): array
    {
        return array('_transient_ameliastay_', '_transient_timeout_ameliastay_');
    }
    /**
     * Option-row prefixes of Amelia Stay Pro's transients. The runtime sweep
     * skips them: while data is kept, uninstall touches nothing of Pro.
     *
     * @return list<string>
     */
    public static function foreign_transient_row_prefixes(): array
    {
        return array('_transient_ameliastay_pro_', '_transient_timeout_ameliastay_pro_');
    }
    /**
     * Object cache groups holding runtime state.
     *
     * @return list<string>
     */
    public static function object_cache_groups(): array
    {
        return array(WPTransientLockManager::CACHE_GROUP);
    }
    /**
     * Prefixes of every option name of the product: the base plugin's options
     * and, under `ameliastay_pro_`, those of Amelia Stay Pro. Opting
     * into data deletion removes all of them.
     *
     * The short `amst_` is the prefix of the tables, not of the options: the only options that ever
     * started with it are the locks below and {@see self::RETIRED_OPTIONS}. Another plugin may use it
     * for its own, so only these are removed.
     *
     * @return list<string>
     */
    public static function owned_option_prefixes(): array
    {
        return array('ameliastay_', WPTransientLockManager::FORMER_OPTION_PREFIX);
    }
    /**
     * Site-scoped user option keys removed for every user on opted-in uninstall.
     *
     * @return list<string>
     */
    public static function owned_user_option_keys(): array
    {
        return array(WpDismissedNoticeStore::OPTION_KEY);
    }
    /**
     * Amelia Stay Pro's transients, deleted through the transient API when the
     * site opted into data deletion so a persistent object cache is covered too.
     * The name is repeated here because Pro may not be installed.
     *
     * @return list<string>
     */
    public static function pro_transients(): array
    {
        return array('ameliastay_pro_license_status');
    }
}
