<?php

/**
 * Accommodation type amenity link persistence.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\Persistence\Amenity;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Amenity\ValueObject\AmenityApplicability;
use AmeliaStay\Domain\Amenity\ValueObject\AmenityAssignments;
use AmeliaStay\Domain\Exception\AmenityException;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
use AmeliaStay\Infrastructure\Persistence\AccommodationType\WpdbAccommodationTypeExistenceQuery;
/**
 * Batch-loads and synchronizes property-scoped amenity assignments.
 */
final class WpdbAccommodationTypeAmenityLinks
{
    /**
     * @var object
     * @readonly
     */
    private object $wpdb;
    /**
     * Whether this repository is participating in an active transaction.
     *
     * @var bool
     */
    private bool $transaction_active = \false;
    /**
     * Constructor.
     *
     * @param object $wpdb WordPress database adapter.
     */
    public function __construct(object $wpdb)
    {
        $this->wpdb = $wpdb;
    }
    /**
     * Load one accommodation type's ordered assignments.
     *
     * @param int $property_id Property id.
     * @param int $accommodation_type_id Accommodation type id.
     * @return array<int, array<string, mixed>>
     */
    public function load_one(int $property_id, int $accommodation_type_id): array
    {
        $all = $this->load_batch($property_id, array($accommodation_type_id));
        return $all[$accommodation_type_id] ?? array();
    }
    /**
     * Load assignments for multiple accommodation types in one query.
     *
     * @param int   $property_id            Property id.
     * @param int[] $accommodation_type_ids Accommodation type ids.
     *
     * @return array<int, array<int, array<string, mixed>>>
     */
    public function load_batch(int $property_id, array $accommodation_type_ids): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $accommodation_type_ids))));
        if (array() === $ids) {
            return array();
        }
        $wpdb = $this->wpdb;
        $prepare_args = array_merge(array($this->table(), $this->amenities_table(), $property_id), $ids);
        $rows = $wpdb->get_results($wpdb->prepare('SELECT ata.accommodation_type_id, ata.amenity_id, ata.is_featured, ata.sort_order, a.slug
			FROM %i ata INNER JOIN %i a ON a.id = ata.amenity_id
			WHERE ata.property_id = %d AND ata.accommodation_type_id IN (' . implode(', ', array_fill(0, count($ids), '%d')) . ')
			ORDER BY ata.accommodation_type_id ASC, ata.sort_order ASC, ata.amenity_id ASC', $prepare_args), \ARRAY_A);
        $this->assert_read_succeeded();
        $result = array_fill_keys($ids, array());
        foreach (is_array($rows) ? $rows : array() as $row) {
            $type_id = (int) $row['accommodation_type_id'];
            if (!in_array($type_id, $ids, \true)) {
                continue;
            }
            $result[$type_id][] = array('amenity_id' => (int) $row['amenity_id'], 'is_featured' => (bool) $row['is_featured'], 'sort_order' => (int) $row['sort_order'], 'slug' => (string) $row['slug']);
        }
        return $result;
    }
    /**
     * Replace assignments within a transaction.
     *
     * @param int                $property_id Property id.
     * @param int                $accommodation_type_id Accommodation type id.
     * @param AmenityAssignments $assignments Ordered assignments.
     * @throws AmenityException When the transaction cannot start or commit.
     * @throws \Throwable       When persistence fails.
     */
    public function transactional_replace(int $property_id, int $accommodation_type_id, AmenityAssignments $assignments): void
    {
        if (\false === $this->wpdb->query('START TRANSACTION')) {
            throw new AmenityException(\esc_html__('Could not start the amenity assignment transaction.', 'amelia-stay'), 'ameliastay_amenity_persistence_failed', 500);
        }
        $this->transaction_started();
        try {
            $this->replace($property_id, $accommodation_type_id, $assignments);
            if (\false === $this->wpdb->query('COMMIT')) {
                throw new AmenityException(\esc_html__('Could not commit the amenity assignment transaction.', 'amelia-stay'), 'ameliastay_amenity_persistence_failed', 500);
            }
            $this->transaction_finished();
        } catch (\Throwable $exception) {
            $this->transaction_finished();
            $this->wpdb->query('ROLLBACK');
            throw $exception;
        }
    }
    /** Mark a successfully started caller-managed transaction as active. */
    public function transaction_started(): void
    {
        $this->transaction_active = \true;
    }
    /** Clear the caller-managed transaction state after commit or rollback. */
    public function transaction_finished(): void
    {
        $this->transaction_active = \false;
    }
    /**
     * Replace assignments in the caller's transaction.
     *
     * @param int                $property_id Property id.
     * @param int                $accommodation_type_id Accommodation type id.
     * @param AmenityAssignments $assignments Ordered assignments.
     * @throws AmenityException When persistence fails.
     */
    public function replace(int $property_id, int $accommodation_type_id, AmenityAssignments $assignments): void
    {
        $this->assert_transaction_active();
        $this->lock_accommodation_type($property_id, $accommodation_type_id);
        $this->replace_after_parent_lock($property_id, $accommodation_type_id, $assignments);
    }
    /**
     * Replace assignments after the property-scoped parent row is locked.
     *
     * @param int                $property_id          Property id.
     * @param int                $accommodation_type_id Accommodation type id.
     * @param AmenityAssignments $assignments          Ordered assignments.
     * @throws AmenityException When persistence fails.
     */
    private function replace_after_parent_lock(int $property_id, int $accommodation_type_id, AmenityAssignments $assignments): void
    {
        $this->assert_all_exist_and_lock($assignments->ids());
        $deleted = $this->wpdb->delete($this->table(), array('property_id' => $property_id, 'accommodation_type_id' => $accommodation_type_id), array('%d', '%d'));
        if (\false === $deleted) {
            throw new AmenityException(\esc_html__('Could not replace amenity assignments.', 'amelia-stay'), 'ameliastay_amenity_persistence_failed', 500);
        }
        foreach ($assignments->all() as $item) {
            $inserted = $this->wpdb->insert($this->table(), array('property_id' => $property_id, 'accommodation_type_id' => $accommodation_type_id, 'amenity_id' => $item['amenity_id'], 'is_featured' => $item['is_featured'] ? 1 : 0, 'sort_order' => $item['sort_order']), array('%d', '%d', '%d', '%d', '%d'));
            if (\false === $inserted) {
                throw new AmenityException(\esc_html__('Could not save amenity assignment.', 'amelia-stay'), 'ameliastay_amenity_persistence_failed', 500);
            }
        }
    }
    /**
     * Replace IDs while retaining featured flags for retained assignments.
     *
     * @param int   $property_id          Property id.
     * @param int   $accommodation_type_id Accommodation type id.
     * @param int[] $amenity_ids          Ordered amenity ids.
     */
    public function replace_preserving_featured(int $property_id, int $accommodation_type_id, array $amenity_ids): void
    {
        $this->assert_transaction_active();
        $this->lock_accommodation_type($property_id, $accommodation_type_id);
        $current = $this->load_one($property_id, $accommodation_type_id);
        $featured = array();
        foreach ($current as $item) {
            $featured[(int) $item['amenity_id']] = (bool) $item['is_featured'];
        }
        $items = array_map(static fn(int $id): array => array('amenity_id' => $id, 'is_featured' => $featured[$id] ?? \false), array_map('intval', $amenity_ids));
        $this->replace_after_parent_lock($property_id, $accommodation_type_id, new AmenityAssignments($items));
    }
    /**
     * Lock the property-scoped accommodation type before reading or replacing links.
     *
     * @param int $property_id           Property id.
     * @param int $accommodation_type_id Accommodation type id.
     * @throws AmenityException When no active accommodation type is found.
     */
    private function lock_accommodation_type(int $property_id, int $accommodation_type_id): void
    {
        $exists = (new WpdbAccommodationTypeExistenceQuery($this->wpdb))->lock_active(new EntityId($property_id), new EntityId($accommodation_type_id));
        if (!$exists) {
            throw new AmenityException(\esc_html__('Accommodation type not found.', 'amelia-stay'), 'ameliastay_accommodation_type_not_found', 404);
        }
    }
    /**
     * Require a caller-managed database transaction for row locks and replacement.
     *
     * @throws AmenityException When no transaction is active.
     */
    private function assert_transaction_active(): void
    {
        if ($this->transaction_active) {
            return;
        }
        throw new AmenityException(\esc_html__('Amenity assignments must be replaced within a transaction.', 'amelia-stay'), 'ameliastay_amenity_persistence_failed', 500);
    }
    /**
     * Assert every referenced amenity exists and is assignable to accommodation types.
     *
     * @param int[] $ids Amenity ids.
     * @throws AmenityException When an id is unknown.
     */
    private function assert_all_exist_and_lock(array $ids): void
    {
        if (array() === $ids) {
            return;
        }
        $wpdb = $this->wpdb;
        $prepare_args = array_merge(array($this->amenities_table()), $ids);
        $rows = $wpdb->get_results($wpdb->prepare('SELECT id, applicability FROM %i WHERE id IN (' . implode(', ', array_fill(0, count($ids), '%d')) . ') FOR UPDATE', $prepare_args), \ARRAY_A);
        $this->assert_read_succeeded();
        $existing = array_map('intval', array_column((array) $rows, 'id'));
        if (count($ids) !== count(array_intersect($ids, $existing))) {
            throw new AmenityException(\esc_html__('One or more amenity ids do not exist.', 'amelia-stay'), 'ameliastay_amenity_not_found', 422, array('field' => 'amenity_ids'));
        }
        $not_assignable = array_map('intval', array_column(array_filter((array) $rows, static fn(array $row): bool => !in_array((string) ($row['applicability'] ?? ''), array(AmenityApplicability::ACCOMMODATION_TYPE, AmenityApplicability::BOTH), \true)), 'id'));
        if (array() !== $not_assignable) {
            throw new AmenityException(\esc_html__('One or more amenities cannot be assigned to an accommodation type.', 'amelia-stay'), 'ameliastay_amenity_not_assignable', 422, array('field' => 'amenity_ids', 'amenity_ids' => array_map('absint', $not_assignable)));
        }
    }
    /**
     * Reject database read failures before interpreting their result.
     *
     * @throws AmenityException When the last database read failed.
     */
    private function assert_read_succeeded(): void
    {
        if ('' === trim((string) $this->wpdb->last_error)) {
            return;
        }
        throw new AmenityException(\esc_html__('Could not read amenity assignment data.', 'amelia-stay'), 'ameliastay_amenity_persistence_failed', 500);
    }
    /**
     * Assignment table name.
     */
    private function table(): string
    {
        return $this->wpdb->prefix . 'amst_accommodation_type_amenities';
    }
    /**
     * Amenity table name.
     */
    private function amenities_table(): string
    {
        return $this->wpdb->prefix . 'amst_amenities';
    }
}
