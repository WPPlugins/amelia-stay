<?php

/**
 * Stored blocks.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Persistence\Availability;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Availability\Entity\AvailabilityBlock;
use AmeliaStay\Domain\Availability\Repository\AvailabilityBlockRepositoryInterface;
use AmeliaStay\Infrastructure\WP\Options\CalendarSyncStorage;
use RuntimeException;
/**
 * Reads and writes the block columns only. Calendar connection columns (`feed_id`, `uid`,
 * `last_seen_at`, `missing_since`) are neither read nor changed here; a calendar sync that owns a
 * row may restore its dates later.
 */
final class WpdbAvailabilityBlockRepository implements AvailabilityBlockRepositoryInterface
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
     * {@inheritDoc}
     *
     * @param int  $property_id Property scope.
     * @param int  $id Block id.
     * @param bool $for_update Lock the row.
     * @throws RuntimeException When the read fails.
     */
    public function find(int $property_id, int $id, bool $for_update = \false): ?AvailabilityBlock
    {
        $wpdb = $this->wpdb;
        $row = $for_update ? $wpdb->get_row($wpdb->prepare('SELECT id, property_id, accommodation_type_id, accommodation_id, external_check_in, external_check_out, notes, source, created_by, updated_at FROM %i WHERE property_id = %d AND id = %d FOR UPDATE', $this->table(), $property_id, $id), \ARRAY_A) : $wpdb->get_row($wpdb->prepare('SELECT id, property_id, accommodation_type_id, accommodation_id, external_check_in, external_check_out, notes, source, created_by, updated_at FROM %i WHERE property_id = %d AND id = %d', $this->table(), $property_id, $id), \ARRAY_A);
        $this->assert_ok('Block lookup failed.');
        return \is_array($row) ? AvailabilityBlock::from_row($row) : null;
    }
    /**
     * {@inheritDoc}
     *
     * @param AvailabilityBlock $block New block.
     * @throws RuntimeException When the insert fails.
     */
    public function insert(AvailabilityBlock $block): int
    {
        $wpdb = $this->wpdb;
        $result = $wpdb->query($wpdb->prepare('INSERT INTO %i (property_id, feed_id, accommodation_type_id, accommodation_id, uid, external_check_in, external_check_out, last_seen_at, source, notes, created_by, created_at, updated_at)
				VALUES (%d, NULL, %d, NULLIF(%d, 0), NULL, %s, %s, NULL, %s, NULLIF(%s, \'\'), %d, UTC_TIMESTAMP(), %s)', $this->table(), $block->property_id, $block->placement()->accommodation_type_id, (int) $block->placement()->accommodation_id, $block->placement()->check_in->format('Y-m-d'), $block->placement()->check_out->format('Y-m-d'), $block->source, (string) $block->notes(), $block->created_by, (string) $block->updated_at()));
        if (\false === $result || '' !== (string) $wpdb->last_error) {
            throw new RuntimeException('Block insert failed.');
        }
        return (int) $wpdb->insert_id;
    }
    /**
     * {@inheritDoc}
     *
     * @param AvailabilityBlock $block Stored block.
     * @throws RuntimeException When the update fails.
     */
    public function update(AvailabilityBlock $block): void
    {
        $wpdb = $this->wpdb;
        $result = $wpdb->query($wpdb->prepare('UPDATE %i SET accommodation_type_id = %d, accommodation_id = NULLIF(%d, 0), external_check_in = %s, external_check_out = %s, notes = NULLIF(%s, \'\'), updated_at = %s WHERE property_id = %d AND id = %d', $this->table(), $block->placement()->accommodation_type_id, (int) $block->placement()->accommodation_id, $block->placement()->check_in->format('Y-m-d'), $block->placement()->check_out->format('Y-m-d'), (string) $block->notes(), (string) $block->updated_at(), $block->property_id, (int) $block->id));
        if (\false === $result || '' !== (string) $wpdb->last_error) {
            throw new RuntimeException('Block update failed.');
        }
    }
    /**
     * {@inheritDoc}
     *
     * @param int $property_id Property scope.
     * @param int $id Block id.
     * @throws RuntimeException When the delete fails.
     */
    public function delete(int $property_id, int $id): void
    {
        $wpdb = $this->wpdb;
        if (\false === $wpdb->query($wpdb->prepare('DELETE FROM %i WHERE property_id = %d AND id = %d', $this->table(), $property_id, $id))) {
            throw new RuntimeException('Block delete failed.');
        }
    }
    /**
     * {@inheritDoc}
     *
     * @param int $property_id Property scope.
     * @param int $accommodation_id Room.
     * @throws RuntimeException When the read fails.
     */
    public function count_for_room(int $property_id, int $accommodation_id): int
    {
        $wpdb = $this->wpdb;
        $count = $wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM %i WHERE property_id = %d AND accommodation_id = %d', $this->table(), $property_id, $accommodation_id));
        $this->assert_ok('Room block count failed.');
        return (int) $count;
    }
    /**
     * {@inheritDoc}
     *
     * @param int $property_id Property scope.
     * @param int $accommodation_id Room.
     * @param int $accommodation_type_id Type afterwards.
     * @throws RuntimeException When the update fails.
     */
    public function move_room_blocks_to_type(int $property_id, int $accommodation_id, int $accommodation_type_id): int
    {
        $wpdb = $this->wpdb;
        $result = $wpdb->query($wpdb->prepare('UPDATE %i SET accommodation_id = NULL, accommodation_type_id = %d, updated_at = UTC_TIMESTAMP() WHERE property_id = %d AND accommodation_id = %d', $this->table(), $accommodation_type_id, $property_id, $accommodation_id));
        if (\false === $result) {
            throw new RuntimeException('Room blocks could not be moved.');
        }
        return (int) $result;
    }
    /**
     * {@inheritDoc}
     *
     * @param int $property_id Property scope.
     * @param int $accommodation_id Room.
     * @param int $accommodation_type_id Type afterwards.
     * @throws RuntimeException When the update fails.
     */
    public function move_room_blocks_with_room(int $property_id, int $accommodation_id, int $accommodation_type_id): int
    {
        $wpdb = $this->wpdb;
        $result = $wpdb->query($wpdb->prepare('UPDATE %i SET accommodation_type_id = %d, updated_at = UTC_TIMESTAMP() WHERE property_id = %d AND accommodation_id = %d', $this->table(), $accommodation_type_id, $property_id, $accommodation_id));
        if (\false === $result) {
            throw new RuntimeException('Room blocks could not follow the room.');
        }
        return (int) $result;
    }
    /**
     * {@inheritDoc}
     *
     * @param int $property_id Property scope.
     * @param int $accommodation_id Room.
     * @throws RuntimeException When the delete fails.
     */
    public function delete_room_blocks(int $property_id, int $accommodation_id): int
    {
        $wpdb = $this->wpdb;
        $result = $wpdb->query($wpdb->prepare('DELETE FROM %i WHERE property_id = %d AND accommodation_id = %d', $this->table(), $property_id, $accommodation_id));
        if (\false === $result) {
            throw new RuntimeException('Room blocks could not be deleted.');
        }
        return (int) $result;
    }
    /** Blocks table of the current blog. */
    private function table(): string
    {
        return $this->wpdb->prefix . CalendarSyncStorage::BLOCKS_TABLE;
    }
    /**
     * Tell a failed read apart from no rows.
     *
     * @param string $message Error message.
     * @throws RuntimeException When the last statement failed.
     */
    private function assert_ok(string $message): void
    {
        if ('' !== (string) ($this->wpdb->last_error ?? '')) {
            throw new RuntimeException(\esc_html($message));
        }
    }
}
