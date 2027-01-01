<?php

/**
 * Registers scheduled tasks with WP-Cron and WordPress hooks.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Scheduler;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\Container\ContainerFactory;
use AmeliaStay\Infrastructure\Scheduler\Tasks\EmailQueueTask;
use AmeliaStay\Infrastructure\Scheduler\Tasks\PendingBookingPaymentCleanupTask;
use AmeliaStay\Infrastructure\Scheduler\Tasks\PendingRefundReconciliationTask;
use AmeliaStay\Infrastructure\Scheduler\Tasks\RateLimitCleanupTask;
use AmeliaStay\Infrastructure\Scheduler\Tasks\StaleBookingCleanupTask;
use AmeliaStay\Infrastructure\Scheduler\Tasks\TentativeBookingExpiryTask;
/**
 * Central registry for Amelia Stay background tasks.
 *
 * {@see schedule_all()} / {@see unschedule_all()} are safe from {@see register_activation_hook}
 * (before {@see plugins_loaded}): {@see all_tasks()} must not require the DI container at construction time.
 *
 * We intentionally register a sub-10-minute cron interval for the email queue:
 * transaction emails must be sent promptly to avoid guest-facing delays. This
 * increases cron wakeups and should be monitored on low-resource hosts.
 */
final class TaskRegistry
{
    /**
     * Custom cron schedule: every five minutes for low-latency background work.
     */
    public const CRON_INTERVAL_FIVE_MINUTES = 'ameliastay_five_minutes';
    /**
     * Custom cron schedule: every thirty minutes for payment cleanup.
     */
    public const CRON_INTERVAL_THIRTY_MINUTES = 'ameliastay_thirty_minutes';
    /**
     * Hooks of tasks built by the DI container.
     *
     * @var string[]
     */
    private const CONTAINER_TASK_HOOKS = array('ameliastay_task_pending_payment_cleanup', PendingRefundReconciliationTask::HOOK);
    /**
     * Hooks of tasks an earlier version scheduled; their event and options are only removed.
     *
     * @var string[]
     */
    public const RETIRED_TASK_HOOKS = array('ameliastay_task_night_audit');
    /**
     * Whether the five-minute cron schedule filter was already attached.
     *
     * @var bool
     */
    private static bool $cron_schedules_registered = \false;
    /**
     * Returns concrete task instances (safe before {@see plugins_loaded}).
     *
     * @return AbstractScheduledTask[]
     */
    public static function all_tasks(): array
    {
        return array(new EmailQueueTask(), new StaleBookingCleanupTask(), new TentativeBookingExpiryTask(), new RateLimitCleanupTask());
    }
    /**
     * Classes of the tasks built by the DI container, in admin display order.
     *
     * Module contributions affect scheduling only. Their persisted hook names must
     * also remain in the core cleanup inventories so removal works without Pro.
     *
     * @return list<class-string<AbstractScheduledTask>>
     */
    public static function container_task_classes(): array
    {
        $classes = array(PendingBookingPaymentCleanupTask::class, PendingRefundReconciliationTask::class);
        foreach (ContainerFactory::get_module_registry()->all() as $module) {
            $classes = \array_merge($classes, $module->container_tasks());
        }
        return $classes;
    }
    /**
     * Hooks of the tasks built by the DI container (readable without building them).
     *
     * @return list<string>
     */
    public static function container_task_hooks(): array
    {
        return self::CONTAINER_TASK_HOOKS;
    }
    /**
     * Lists wp_options keys used for logs, enable flags, and locks.
     *
     * @return string[]
     */
    public static function scheduler_option_keys(): array
    {
        $keys = array();
        foreach (self::all_tasks() as $task) {
            $hook = $task->get_hook();
            $keys[] = 'ameliastay_task_enabled_' . $hook;
            $keys[] = 'ameliastay_task_log_' . $hook;
            $keys[] = \AmeliaStay\Infrastructure\Scheduler\AbstractScheduledTask::LOCK_OPTION_PREFIX . $hook;
        }
        // Container-built tasks are registered separately (they need DI) but their
        // options are listed here too: uninstall keeps the enabled flag and the log
        // unless the site opted into data deletion, and always removes the lock.
        foreach (\array_merge(self::CONTAINER_TASK_HOOKS, self::RETIRED_TASK_HOOKS) as $hook) {
            $keys[] = 'ameliastay_task_enabled_' . $hook;
            $keys[] = 'ameliastay_task_log_' . $hook;
            $keys[] = \AmeliaStay\Infrastructure\Scheduler\AbstractScheduledTask::LOCK_OPTION_PREFIX . $hook;
        }
        return $keys;
    }
    /**
     * Attaches cron schedules and per-task WP actions.
     */
    public static function register_hooks(): void
    {
        self::register_cron_schedules_filter();
        foreach (self::all_tasks() as $task) {
            \add_action($task->get_hook(), array($task, 'execute'));
        }
    }
    /**
     * Ensures each registered task has a future WP-Cron event.
     */
    public static function schedule_all(): void
    {
        self::unschedule_retired_tasks();
        foreach (self::all_tasks() as $task) {
            if ($task instanceof TentativeBookingExpiryTask && \false !== \wp_next_scheduled($task->get_hook()) && \wp_get_schedule($task->get_hook()) !== $task->get_schedule()) {
                \wp_clear_scheduled_hook($task->get_hook());
            }
            if (\false !== \wp_next_scheduled($task->get_hook())) {
                continue;
            }
            \wp_schedule_event($task->get_first_scheduled_timestamp(), $task->get_schedule(), $task->get_hook());
        }
    }
    /**
     * Removes all scheduled events for known tasks.
     */
    public static function unschedule_all(): void
    {
        foreach (self::all_tasks() as $task) {
            \wp_clear_scheduled_hook($task->get_hook());
        }
        self::unschedule_retired_tasks();
    }
    /**
     * Removes the events of retired tasks; nothing is written without such an event.
     */
    private static function unschedule_retired_tasks(): void
    {
        foreach (self::RETIRED_TASK_HOOKS as $hook) {
            if (\false !== \wp_next_scheduled($hook)) {
                \wp_clear_scheduled_hook($hook);
            }
        }
    }
    /**
     * Deletes scheduler-owned options (logs, flags, locks).
     */
    public static function delete_all_task_options(): void
    {
        foreach (self::scheduler_option_keys() as $key) {
            \delete_option($key);
        }
    }
    /**
     * Register a scheduled task that is built by the DI container.
     *
     * Called from Plugin::init() after the container is ready so the task can
     * be constructed with its dependencies (payment cleanup, refund checks).
     *
     * @param AbstractScheduledTask $task Task instance from DI container.
     */
    public static function register_container_task(\AmeliaStay\Infrastructure\Scheduler\AbstractScheduledTask $task): void
    {
        \add_action($task->get_hook(), array($task, 'execute'));
        if (\false === \wp_next_scheduled($task->get_hook())) {
            \wp_schedule_event(\time(), $task->get_schedule(), $task->get_hook());
        }
    }
    /**
     * Unschedule the container-built tasks on plugin deactivation.
     *
     * Uninstall clears the same hooks through {@see container_task_hooks()}.
     */
    public static function unschedule_container_tasks(): void
    {
        foreach (self::CONTAINER_TASK_HOOKS as $hook) {
            \wp_clear_scheduled_hook($hook);
        }
    }
    /**
     * Registers the custom five-minute and thirty-minute recurrences with WordPress.
     */
    private static function register_cron_schedules_filter(): void
    {
        if (self::$cron_schedules_registered) {
            return;
        }
        self::$cron_schedules_registered = \true;
        \add_filter('cron_schedules', static function (array $schedules): array {
            if (!isset($schedules[self::CRON_INTERVAL_FIVE_MINUTES])) {
                $schedules[self::CRON_INTERVAL_FIVE_MINUTES] = array(
                    'interval' => 300,
                    // Intentionally not translated: cron_schedules fires before init,
                    // so __() here triggers _load_textdomain_just_in_time too early.
                    'display' => 'Every five minutes',
                );
            }
            if (!isset($schedules[self::CRON_INTERVAL_THIRTY_MINUTES])) {
                $schedules[self::CRON_INTERVAL_THIRTY_MINUTES] = array(
                    'interval' => 1800,
                    // Intentionally not translated: same reason as above.
                    'display' => 'Every thirty minutes',
                );
            }
            return $schedules;
        });
    }
}
