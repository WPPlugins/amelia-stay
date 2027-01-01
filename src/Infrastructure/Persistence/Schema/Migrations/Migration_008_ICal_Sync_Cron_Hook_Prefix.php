<?php

/**
 * Move iCal sync cron events to the `ameliastay_` hook name.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\Persistence\Schema\Migrations;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\Persistence\Schema\AbstractMigration;
use AmeliaStay\Infrastructure\WP\Bootstrap\SchedulerBootstrap;
use AmeliaStay\Infrastructure\WP\Options\CalendarSyncStorage;
/**
 * Until 1.2.0 each iCal connection synced through an `amelia_stay_ical_sync_feed` event. Those
 * events and the retired stale-block cleanup hook are removed. The add-on that owns calendar sync
 * schedules its connections again under {@see CalendarSyncStorage::HOOK_SYNC_FEED} on the next
 * request, because the reconciliation transient is cleared here.
 *
 * No table changes, and this migration never fails: wp_unschedule_hook() answers false when the
 * cron list could not be saved (0 means nothing was scheduled). A leftover event runs no code, so
 * it must not pause the plugin; {@see SchedulerBootstrap::schedule_all()} removes it on a later
 * request.
 */
final class Migration_008_ICal_Sync_Cron_Hook_Prefix extends AbstractMigration
{
    /** Incremental schema version. */
    public function get_version(): int
    {
        return 8;
    }
    /** Migration description. */
    public function get_description(): string
    {
        return 'Remove the legacy iCal sync cron hooks';
    }
    /** Clear the legacy hooks; a retry finds nothing left to remove. */
    public function up(): void
    {
        \wp_unschedule_hook(CalendarSyncStorage::LEGACY_HOOK_SYNC_FEED);
        \wp_unschedule_hook(CalendarSyncStorage::LEGACY_HOOK_STALE_CLEANUP);
        // Let the next request compare cron with the stored connections.
        \delete_transient(CalendarSyncStorage::RECONCILED_TRANSIENT);
    }
    /** Cron events are not restored under the old name: code of that version reconciles them itself. */
    public function down(): void
    {
    }
}
