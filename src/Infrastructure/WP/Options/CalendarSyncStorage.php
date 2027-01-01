<?php

/**
 * Persisted WordPress names for retained calendar connections.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Options;

defined( 'ABSPATH' ) || exit;

/** Shared by scheduling, deactivation and uninstall. */
final class CalendarSyncStorage
{
    /** Settings key of the module these names belong to. */
    public const FEATURE = 'CALENDAR_SYNC';
    public const BLOCKS_TABLE = 'amst_ical_blocks';
    public const FEEDS_TABLE = 'amst_ical_feeds';
    public const LOG_TABLE = 'amst_ical_sync_log';
    public const HOOK_SYNC_FEED = 'ameliastay_ical_sync_feed';
    /** Sync hook name of 1.2.0 and earlier; migration 8 removes its events. */
    public const LEGACY_HOOK_SYNC_FEED = 'amelia_stay_ical_sync_feed';
    /** Retired before 1.0.0: nothing schedules it, but deactivation and uninstall still clear it. */
    public const LEGACY_HOOK_STALE_CLEANUP = 'amelia_stay_ical_stale_block_cleanup';
    public const RECONCILED_TRANSIENT = 'ameliastay_ical_schedule_reconciled';
}
