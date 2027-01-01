<?php

/**
 * Stale booking cleanup scaffold (AMST-21).
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Scheduler\Tasks;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\Scheduler\AbstractScheduledTask;
use RuntimeException;
use Throwable;
/**
 * Twice-daily cleanup for abandoned or stale booking records.
 */
final class StaleBookingCleanupTask extends AbstractScheduledTask
{
    /**
     * Default age threshold (seconds) for pending bookings considered stale.
     */
    private const DEFAULT_STALE_THRESHOLD_SECONDS = 21600;
    /**
     * Returns the stale booking cleanup cron hook name.
     */
    public function get_hook(): string
    {
        return 'ameliastay_task_stale_booking_cleanup';
    }
    /**
     * Returns the twice-daily recurrence key.
     */
    public function get_schedule(): string
    {
        return 'twicedaily';
    }
    /**
     * Returns the lock stale threshold in seconds.
     */
    public function get_lock_ttl(): int
    {
        return 120;
    }
    /**
     * Returns the admin-facing task title.
     */
    public function get_label(): string
    {
        return \__('Stale booking cleanup', 'amelia-stay');
    }
    /**
     * Returns the admin-facing task description.
     */
    public function get_description(): string
    {
        return \__('Remove or expire stale provisional bookings and related artifacts.', 'amelia-stay');
    }
    /**
     * Expires old pending bookings inside a transaction and emits cleanup events.
     *
     * @throws RuntimeException When wpdb is unavailable or SQL execution fails.
     * @throws Throwable When DB operations fail.
     */
    public function run(): void
    {
        $wpdb = $this->get_wpdb();
        $table = $wpdb->prefix . 'amst_bookings';
        $stale_before = \gmdate('Y-m-d H:i:s', \time() - $this->stale_threshold_seconds());
        $result = $this->expire_stale_pending_bookings($wpdb, $table, $stale_before);
        $this->emit_cleanup_events($result['expired_ids'], $result['expired_count'], $stale_before);
    }
    /**
     * Configurable age threshold for pending bookings (seconds).
     */
    private function stale_threshold_seconds(): int
    {
        $threshold = (int) \apply_filters('ameliastay_stale_booking_threshold_seconds', self::DEFAULT_STALE_THRESHOLD_SECONDS);
        return $threshold > 0 ? $threshold : self::DEFAULT_STALE_THRESHOLD_SECONDS;
    }
    /**
     * Resolve and validate the global wpdb instance.
     *
     * @throws RuntimeException When wpdb is unavailable.
     */
    private function get_wpdb(): object
    {
        global $wpdb;
        if (!\is_object($wpdb) || !isset($wpdb->prefix)) {
            throw new RuntimeException('wpdb is unavailable for stale booking cleanup.');
        }
        return $wpdb;
    }
    /**
     * Expire stale pending bookings inside a DB transaction.
     *
     * @param object $wpdb         WordPress DB object.
     * @param string $table        Fully-qualified bookings table.
     * @param string $stale_before UTC cutoff datetime.
     *
     * @return array{expired_ids: int[], expired_count: int}
     *
     * @throws Throwable When DB operations fail.
     */
    private function expire_stale_pending_bookings(object $wpdb, string $table, string $stale_before): array
    {
        try {
            $this->begin_transaction($wpdb);
            $expired_ids = $this->select_stale_pending_booking_ids($wpdb, $table, $stale_before);
            $expired_count = $this->mark_stale_bookings_cancelled($wpdb, $table, $stale_before, $expired_ids);
            $this->commit_transaction($wpdb);
            return array('expired_ids' => $expired_ids, 'expired_count' => $expired_count);
        } catch (Throwable $exception) {
            $wpdb->query('ROLLBACK');
            \wp_trigger_error(__METHOD__, \__('Amelia Stay: stale booking cleanup failed', 'amelia-stay'));
            throw $exception;
        }
    }
    /**
     * Begin DB transaction for cleanup work.
     *
     * @param object $wpdb WordPress DB object.
     *
     * @throws RuntimeException When transaction start fails.
     */
    private function begin_transaction(object $wpdb): void
    {
        if (\false === $wpdb->query('START TRANSACTION')) {
            throw new RuntimeException('Failed to start stale booking cleanup transaction.');
        }
    }
    /**
     * Commit DB transaction for cleanup work.
     *
     * @param object $wpdb WordPress DB object.
     *
     * @throws RuntimeException When commit fails.
     */
    private function commit_transaction(object $wpdb): void
    {
        if (\false === $wpdb->query('COMMIT')) {
            throw new RuntimeException('Failed to commit stale booking cleanup transaction.');
        }
    }
    /**
     * Fetch stale pending booking IDs.
     *
     * @param object $wpdb         WordPress DB object.
     * @param string $table        Fully-qualified bookings table.
     * @param string $stale_before UTC cutoff datetime.
     *
     * @return int[]
     *
     * @throws RuntimeException When select query fails.
     */
    private function select_stale_pending_booking_ids(object $wpdb, string $table, string $stale_before): array
    {
        $expired_ids = $wpdb->get_col($wpdb->prepare('SELECT b.id FROM %i b WHERE b.deleted_at IS NULL AND b.status = %s AND b.created_at <= %s
				AND NOT EXISTS ( SELECT 1 FROM %i p WHERE p.booking_id = b.id AND p.property_id = b.property_id
				AND p.kind = %s AND p.status = %s AND p.deleted_at IS NULL )', $table, 'pending', $stale_before, $wpdb->prefix . 'amst_payments', 'payment', 'succeeded'));
        if (!\is_array($expired_ids)) {
            throw new RuntimeException('Failed to query stale pending bookings.');
        }
        return array_values(array_filter(array_map('intval', $expired_ids), static fn(int $id): bool => $id > 0));
    }
    /**
     * Mark matching stale bookings as cancelled.
     *
     * @param object $wpdb         WordPress DB object.
     * @param string $table        Fully-qualified bookings table.
     * @param string $stale_before UTC cutoff datetime.
     * @param int[]  $expired_ids  IDs selected as stale candidates.
     *
     * @return int Number of rows updated.
     *
     * @throws RuntimeException When update query fails.
     */
    private function mark_stale_bookings_cancelled(object $wpdb, string $table, string $stale_before, array $expired_ids): int
    {
        if (array() === $expired_ids) {
            return 0;
        }
        $updated = $wpdb->query($wpdb->prepare('UPDATE %i b SET status = %s, cancelled_at = COALESCE(cancelled_at, UTC_TIMESTAMP()), updated_at = UTC_TIMESTAMP()
				WHERE b.deleted_at IS NULL AND b.status = %s AND b.created_at <= %s
				AND NOT EXISTS ( SELECT 1 FROM %i p WHERE p.booking_id = b.id AND p.property_id = b.property_id
				AND p.kind = %s AND p.status = %s AND p.deleted_at IS NULL )
				AND b.id IN (' . implode(', ', array_fill(0, count($expired_ids), '%d')) . ')', array_merge(array($table, 'cancelled', 'pending', $stale_before, $wpdb->prefix . 'amst_payments', 'payment', 'succeeded'), $expired_ids)));
        if (\false === $updated) {
            throw new RuntimeException('Failed to expire stale bookings.');
        }
        return (int) $updated;
    }
    /**
     * Emit completion and per-booking expiration events.
     *
     * @param int[]  $expired_ids   Booking IDs expired by cleanup.
     * @param int    $expired_count Number of rows expired.
     * @param string $stale_before  UTC cutoff datetime.
     */
    private function emit_cleanup_events(array $expired_ids, int $expired_count, string $stale_before): void
    {
        if ($expired_count > 0) {
            foreach ($expired_ids as $booking_id) {
                \do_action('ameliastay_booking_expired', $booking_id, 'stale_cleanup');
            }
        }
        \do_action('ameliastay_stale_booking_cleanup_completed', array('expired_count' => $expired_count, 'stale_before_utc' => $stale_before));
    }
}
