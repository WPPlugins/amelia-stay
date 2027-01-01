<?php

/**
 * Loads the AMST-21 scheduled task registry.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Bootstrap;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\Container\ContainerFactory;
use AmeliaStay\Infrastructure\WP\Options\CalendarSyncStorage;
use AmeliaStay\Infrastructure\Scheduler\TaskRegistry;
/**
 * Thin facade so {@see \AmeliaStay\Infrastructure\WP\Plugin} stays readable.
 */
final class SchedulerBootstrap
{
    /**
     * Registers cron schedules and task callbacks.
     */
    public static function register_hooks(): void
    {
        TaskRegistry::register_hooks();
    }
    /**
     * Ensures each registry task and every calendar connection of a registered module is scheduled.
     *
     * @param bool $force Re-check every connection even if reconciled recently (activation).
     */
    public static function schedule_all(bool $force = \false): void
    {
        TaskRegistry::schedule_all();
        if (!\in_array(CalendarSyncStorage::FEATURE, ContainerFactory::get_module_registry()->features(), \true)) {
            self::clear_external_sync();
            return;
        }
        self::clear_legacy_sync();
        if ($force) {
            \delete_transient(CalendarSyncStorage::RECONCILED_TRANSIENT);
            \AmeliaStay\Infrastructure\WP\Bootstrap\ProModuleBootstrap::boot(ContainerFactory::get_container(), CalendarSyncStorage::FEATURE);
        }
    }
    /**
     * Clears all Amelia Stay task cron events.
     */
    public static function unschedule_all(): void
    {
        TaskRegistry::unschedule_all();
        self::clear_external_sync();
    }
    /** Remove all connection-specific events, including orphaned hook arguments. */
    private static function clear_external_sync(): void
    {
        \wp_unschedule_hook(CalendarSyncStorage::HOOK_SYNC_FEED);
        self::clear_legacy_sync();
        \delete_transient(CalendarSyncStorage::RECONCILED_TRANSIENT);
    }
    /**
     * Remove events of the retired hook names. Schema migration 8 removes them once; this repeats it
     * on every request until WordPress could save the cron list. Nothing is written without such events.
     */
    private static function clear_legacy_sync(): void
    {
        \wp_unschedule_hook(CalendarSyncStorage::LEGACY_HOOK_SYNC_FEED);
        \wp_unschedule_hook(CalendarSyncStorage::LEGACY_HOOK_STALE_CLEANUP);
    }
}
