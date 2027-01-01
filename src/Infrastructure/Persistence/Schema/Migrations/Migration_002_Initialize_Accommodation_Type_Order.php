<?php

/**
 * Initialize legacy all-zero accommodation type ordering.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\Persistence\Schema\Migrations;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Shared\ValueObject\LifecycleStatus;
use AmeliaStay\Infrastructure\Persistence\AccommodationType\AccommodationTypeSortOrder;
use AmeliaStay\Infrastructure\Persistence\Schema\AbstractMigration;
use AmeliaStay\Infrastructure\Persistence\WpdbLocalTransaction;
/** Preserve every property with an existing positive/custom order. */
final class Migration_002_Initialize_Accommodation_Type_Order extends AbstractMigration
{
    /** Migration version. */
    public function get_version(): int
    {
        return 2;
    }
    /** Migration description. */
    public function get_description(): string
    {
        return 'Initialize accommodation type order for properties with only unassigned positions';
    }
    /** Repair each property's existing id-ascending tie order once. */
    public function up(): void
    {
        $wpdb = $this->wpdb;
        $properties = $wpdb->get_col($wpdb->prepare('SELECT t.property_id FROM %i t INNER JOIN %i p ON p.id = t.property_id WHERE t.deleted_at IS NULL AND t.status != %s AND p.status != %s GROUP BY t.property_id HAVING MAX(t.sort_order) = 0', $this->table('accommodation_types'), $this->table('properties'), LifecycleStatus::Deleted()->value, LifecycleStatus::Deleted()->value));
        $this->assert_query_succeeded();
        foreach ($properties as $property_id) {
            $this->repair_property((int) $property_id);
        }
    }
    /** Data repair is intentionally retained when rolling back plugin code. */
    public function down(): void
    {
        // Restoring duplicate zero positions would discard the repaired order.
    }
    /**
     * Lock and recheck before changing a property: concurrent positive orders win.
     *
     * @param int $property_id Property id.
     * @throws \RuntimeException When the transaction fails.
     * @throws \Throwable When an order cannot be repaired.
     */
    private function repair_property(int $property_id): void
    {
        $transaction = new WpdbLocalTransaction($this->wpdb);
        if (!$transaction->begin()) {
            throw new \RuntimeException('Could not start accommodation type order repair.');
        }
        try {
            AccommodationTypeSortOrder::lock_property($this->wpdb, $property_id);
            $this->repair_locked_rows($property_id);
            if (!$transaction->commit()) {
                throw new \RuntimeException('Could not commit accommodation type order repair.');
            }
        } catch (\Throwable $exception) {
            $transaction->rollback();
            throw $exception;
        }
    }
    /**
     * Repair only a still entirely unassigned live list.
     *
     * @param int $property_id Locked property id.
     */
    private function repair_locked_rows(int $property_id): void
    {
        $wpdb = $this->wpdb;
        $rows = $wpdb->get_results($wpdb->prepare('SELECT id, sort_order FROM %i WHERE property_id = %d AND deleted_at IS NULL AND status != %s ORDER BY id ASC FOR UPDATE', $this->table('accommodation_types'), $property_id, LifecycleStatus::Deleted()->value), \ARRAY_A);
        $this->assert_query_succeeded();
        if (array_filter($rows, static fn(array $row): bool => 0 !== (int) $row['sort_order'])) {
            return;
        }
        foreach ($rows as $index => $row) {
            $wpdb->update($this->table('accommodation_types'), array('sort_order' => $index + 1), array('id' => (int) $row['id'], 'property_id' => $property_id, 'sort_order' => 0), array('%d'), array('%d', '%d', '%d'));
            $this->assert_query_succeeded();
        }
    }
    /**
     * Do not advance the version after a failed read or write.
     *
     * @throws \RuntimeException When the last database query failed.
     */
    private function assert_query_succeeded(): void
    {
        if ('' !== $this->wpdb->last_error) {
            throw new \RuntimeException('Could not repair accommodation type ordering.');
        }
    }
}
