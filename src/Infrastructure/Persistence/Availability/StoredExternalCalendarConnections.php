<?php

/**
 * Stored external connection adapter.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Persistence\Availability;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\Persistence\Schema\ModuleTables;
use AmeliaStay\Infrastructure\WP\Options\CalendarSyncStorage;
use AmeliaStay\Domain\Availability\Port\ExternalCalendarConnectionsInterface;
use RuntimeException;
/**
 * Keeps stored connections consistent with their type and room: they are removed with a deleted
 * type or room and follow a room that is deactivated or moves to another type. Never deletes a
 * room's blocks.
 */
final class StoredExternalCalendarConnections implements ExternalCalendarConnectionsInterface
{
    /**
     * @var object
     */
    private object $wpdb;
    /**
     * Constructor.
     *
     * @param object $wpdb WordPress database connection.
     */
    public function __construct(object $wpdb)
    {
        $this->wpdb = $wpdb;
    }
    /**
     * Hard-delete the type's sync log, its blocks and its connections, pooled and fixed. Blocks of
     * those connections that staff moved to another type belong to that type: they stay, without a
     * connection. They are detached before the connections go, because deleting a connection deletes
     * every block that still refers to it.
     *
     * @param int $property_id Property scope.
     * @param int $type_id Accommodation type.
     * @throws RuntimeException When a statement fails.
     */
    public function before_type_delete(int $property_id, int $type_id): void
    {
        $wpdb = $this->wpdb;
        $connections = $this->has_connections();
        foreach ($connections ? array(CalendarSyncStorage::LOG_TABLE, CalendarSyncStorage::BLOCKS_TABLE) : array(CalendarSyncStorage::BLOCKS_TABLE) as $table) {
            $this->assert_written($wpdb->query($wpdb->prepare('DELETE FROM %i WHERE property_id = %d AND accommodation_type_id = %d', $wpdb->prefix . $table, $property_id, $type_id)));
        }
        if (!$connections) {
            return;
        }
        $feeds = $wpdb->prefix . CalendarSyncStorage::FEEDS_TABLE;
        $this->assert_written($wpdb->query($wpdb->prepare('UPDATE %i SET feed_id = NULL, uid = NULL, last_seen_at = NULL, missing_since = NULL WHERE property_id = %d AND feed_id IN (SELECT id FROM %i WHERE property_id = %d AND accommodation_type_id = %d)', $wpdb->prefix . CalendarSyncStorage::BLOCKS_TABLE, $property_id, $feeds, $property_id, $type_id)));
        $this->assert_written($wpdb->query($wpdb->prepare('DELETE FROM %i WHERE property_id = %d AND accommodation_type_id = %d', $feeds, $property_id, $type_id)));
    }
    /**
     * Hard-delete the room's fixed connections with their sync log. Every block of theirs, on this
     * room or moved elsewhere by staff, is kept without a connection (the room lifecycle decides
     * whether the room's own blocks stay with its type or are deleted); pooled connections of any
     * type stay.
     *
     * @param int $property_id Property scope.
     * @param int $accommodation_id Physical room.
     * @throws RuntimeException When a statement fails.
     */
    public function before_room_delete(int $property_id, int $accommodation_id): void
    {
        if (!$this->has_connections()) {
            return;
        }
        $wpdb = $this->wpdb;
        $feeds = $wpdb->prefix . CalendarSyncStorage::FEEDS_TABLE;
        $this->assert_written($wpdb->query($wpdb->prepare('DELETE FROM %i WHERE property_id = %d AND feed_id IN (SELECT id FROM %i WHERE property_id = %d AND accommodation_id = %d)', $wpdb->prefix . CalendarSyncStorage::LOG_TABLE, $property_id, $feeds, $property_id, $accommodation_id)));
        $this->assert_written($wpdb->query($wpdb->prepare('UPDATE %i SET feed_id = NULL, uid = NULL, last_seen_at = NULL, missing_since = NULL WHERE property_id = %d AND feed_id IN (SELECT id FROM %i WHERE property_id = %d AND accommodation_id = %d)', $wpdb->prefix . CalendarSyncStorage::BLOCKS_TABLE, $property_id, $feeds, $property_id, $accommodation_id)));
        $this->assert_written($wpdb->query($wpdb->prepare('DELETE FROM %i WHERE property_id = %d AND accommodation_id = %d', $feeds, $property_id, $accommodation_id)));
    }
    /**
     * Keep the room's fixed connections, with their link to the room's blocks, and give them the
     * type the room has afterwards: a later sync writes its blocks to the connection's type, so a
     * stale type would close dates of a type the room has left. A deactivated room keeps them as
     * they are.
     *
     * @param int $property_id Property scope.
     * @param int $accommodation_id Physical room.
     * @param int $accommodation_type_id Type of the room after the change.
     * @throws RuntimeException When the statement fails.
     */
    public function before_room_change(int $property_id, int $accommodation_id, int $accommodation_type_id): void
    {
        if (!$this->has_connections()) {
            return;
        }
        $wpdb = $this->wpdb;
        $this->assert_written($wpdb->query($wpdb->prepare('UPDATE %i SET accommodation_type_id = %d WHERE property_id = %d AND accommodation_id = %d AND accommodation_type_id <> %d', $wpdb->prefix . CalendarSyncStorage::FEEDS_TABLE, $accommodation_type_id, $property_id, $accommodation_id, $accommodation_type_id)));
    }
    /**
     * Whether the site has the tables of the calendar module. The log is the one created last, so
     * without it no connection was ever stored.
     */
    private function has_connections(): bool
    {
        return ModuleTables::exists($this->wpdb, 'ical_sync_log');
    }
    /**
     * Stop at the first failed statement.
     *
     * @param int|bool $result Result of wpdb::query().
     * @throws RuntimeException When the statement failed.
     */
    private function assert_written($result): void
    {
        if (\false === $result) {
            throw new RuntimeException('Retained calendar connection cleanup failed.');
        }
    }
}
