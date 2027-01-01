<?php

/**
 * WordPress $wpdb implementation of AccommodationTypeRepositoryInterface.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\Persistence\AccommodationType;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\AccommodationTypeException;
use AmeliaStay\Domain\AccommodationType\Entity\AccommodationType;
use AmeliaStay\Domain\AccommodationType\Repository\AccommodationTypeCollection;
use AmeliaStay\Domain\AccommodationType\Repository\AccommodationTypeQueryFilter;
use AmeliaStay\Domain\AccommodationType\Repository\AccommodationTypeRepositoryInterface;
use AmeliaStay\Domain\Amenity\ValueObject\AmenityAssignments;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
use AmeliaStay\Domain\Shared\ValueObject\LifecycleStatus;
use AmeliaStay\Infrastructure\Persistence\Amenity\WpdbAccommodationTypeAmenityLinks;
use AmeliaStay\Infrastructure\Persistence\WpdbLocalTransaction;
/**
 * Persists accommodation types to `amst_accommodation_types`.
 */
final class WpdbAccommodationTypeRepository implements AccommodationTypeRepositoryInterface
{
    /**
     * Per-column wpdb format map for accommodation type row writes.
     *
     * @var array<string, string>
     */
    private const DB_FORMAT_BY_COLUMN = array('property_id' => '%d', 'name' => '%s', 'slug' => '%s', 'code' => '%s', 'description' => '%s', 'short_description' => '%s', 'base_occupancy' => '%d', 'max_occupancy' => '%d', 'max_adults' => '%d', 'max_children' => '%d', 'size_sqm' => '%s', 'bed_configurations' => '%s', 'photos' => '%s', 'buffer_nights_before' => '%d', 'buffer_nights_after' => '%d', 'sort_order' => '%d', 'status' => '%s', 'created_at' => '%s', 'updated_at' => '%s', 'deleted_at' => '%s');
    /**
     * WordPress database abstraction (or test double).
     *
     * @var object
     */
    private $wpdb;
    /**
     * Amenity assignment persistence.
     *
     * @var WpdbAccommodationTypeAmenityLinks
     */
    private WpdbAccommodationTypeAmenityLinks $amenity_links;
    /**
     * Constructor.
     *
     * @param object                                 $wpdb          Database object.
     * @param WpdbAccommodationTypeAmenityLinks|null $amenity_links Optional assignment persistence.
     */
    public function __construct(object $wpdb, ?WpdbAccommodationTypeAmenityLinks $amenity_links = null)
    {
        $this->wpdb = $wpdb;
        $this->amenity_links = $amenity_links ?? new WpdbAccommodationTypeAmenityLinks($wpdb);
    }
    /**
     * Find a non-deleted accommodation type when its property is not deleted.
     *
     * @param EntityId $property_id Property id.
     * @param EntityId $id          Accommodation type id.
     *
     * @return AccommodationType|null
     */
    public function find_by_id(EntityId $property_id, EntityId $id): ?AccommodationType
    {
        $wpdb = $this->wpdb;
        $rt = $this->accommodation_types_table();
        $props = $this->properties_table();
        $row = $wpdb->get_row($wpdb->prepare('SELECT rt.* FROM %i rt INNER JOIN %i p ON p.id = rt.property_id WHERE rt.property_id = %d AND rt.id = %d AND rt.deleted_at IS NULL AND rt.status != %s AND p.status != %s', $rt, $props, $property_id->to_int(), $id->to_int(), LifecycleStatus::Deleted()->value, LifecycleStatus::Deleted()->value), \ARRAY_A);
        if (!\is_array($row)) {
            return null;
        }
        $row['amenity_assignments'] = $this->amenity_links->load_one($property_id->to_int(), $id->to_int());
        return AccommodationType::reconstitute($row);
    }
    /**
     * List accommodation types for a property (excludes deleted accommodation types and properties).
     *
     * @param EntityId                     $property_id Property id.
     * @param AccommodationTypeQueryFilter $filter      Filters and pagination.
     *
     * @return AccommodationTypeCollection
     */
    public function find_by_property(EntityId $property_id, AccommodationTypeQueryFilter $filter): AccommodationTypeCollection
    {
        $rows = (new \AmeliaStay\Infrastructure\Persistence\AccommodationType\WpdbAccommodationTypeListQuery($this->wpdb))->find_rows($property_id, $filter);
        if (!\is_array($rows)) {
            return new AccommodationTypeCollection(array());
        }
        $type_ids = array_map(static fn(array $row): int => (int) ($row['id'] ?? 0), $rows);
        $assignments = $this->amenity_links->load_batch($property_id->to_int(), $type_ids);
        $items = array();
        foreach ($rows as $row) {
            if (\is_array($row)) {
                $row['amenity_assignments'] = $assignments[(int) ($row['id'] ?? 0)] ?? array();
                $items[] = AccommodationType::reconstitute($row);
            }
        }
        return new AccommodationTypeCollection($items);
    }
    /**
     * Insert or update an accommodation type row.
     *
     * @param AccommodationType $accommodation_type Aggregate root.
     *
     * @return void
     *
     * @throws AccommodationTypeException When the transaction cannot start or commit.
     * @throws \Throwable                 When persistence or the transaction fails.
     */
    public function save(AccommodationType $accommodation_type): void
    {
        $row = $accommodation_type->to_array();
        $original_sort_order = $row['sort_order'];
        $amenity_assignments = new AmenityAssignments((array) ($row['amenity_assignments'] ?? array()));
        $row['bed_configurations'] = \AmeliaStay\Infrastructure\Persistence\AccommodationType\AccommodationTypeRowEncoder::encode_json($row['bed_configurations'] ?? array());
        $row['photos'] = \AmeliaStay\Infrastructure\Persistence\AccommodationType\AccommodationTypeRowEncoder::encode_optional_json($row['photos'] ?? array());
        $now = \current_time('mysql', \true);
        $id = $accommodation_type->id();
        $is_new = null === $id;
        $transaction = new WpdbLocalTransaction($this->wpdb);
        if (!$transaction->begin()) {
            throw new AccommodationTypeException(\esc_html__('Could not start the accommodation type transaction.', 'amelia-stay'), 'ameliastay_accommodation_type_persistence_failed', 500);
        }
        $this->amenity_links->transaction_started();
        try {
            if ($is_new) {
                \AmeliaStay\Infrastructure\Persistence\AccommodationType\AccommodationTypeSortOrder::assign($this->wpdb, $accommodation_type);
                $row['sort_order'] = $accommodation_type->to_array()['sort_order'];
                $this->insert_row($accommodation_type, $row, $now);
            } else {
                $this->update_row($accommodation_type, $row, (int) $id, $now);
            }
            $this->amenity_links->replace($accommodation_type->property_id(), (int) $accommodation_type->id(), $amenity_assignments);
            if (!$transaction->commit()) {
                throw new AccommodationTypeException(\esc_html__('Could not commit the accommodation type transaction.', 'amelia-stay'), 'ameliastay_accommodation_type_persistence_failed', 500);
            }
            $this->amenity_links->transaction_finished();
        } catch (\Throwable $exception) {
            $this->amenity_links->transaction_finished();
            $transaction->rollback();
            if ($is_new) {
                $accommodation_type->clear_id_after_failed_insert();
                $accommodation_type->apply_update(array('sort_order' => $original_sort_order));
            }
            throw $exception;
        }
    }
    /**
     * Soft-delete an accommodation type row.
     *
     * @param EntityId $property_id Property id.
     * @param EntityId $id          Accommodation type id.
     *
     * @return void
     *
     * @throws AccommodationTypeException When not found or update fails.
     */
    public function soft_delete(EntityId $property_id, EntityId $id): void
    {
        $wpdb = $this->wpdb;
        $table = $this->accommodation_types_table();
        $found = $wpdb->get_var($wpdb->prepare('SELECT id FROM %i WHERE property_id = %d AND id = %d AND deleted_at IS NULL AND status != %s', $table, $property_id->to_int(), $id->to_int(), LifecycleStatus::Deleted()->value));
        if (null === $found || '' === $found) {
            throw new AccommodationTypeException('Accommodation type not found.', 'ameliastay_accommodation_type_not_found', 404);
        }
        $now = \current_time('mysql', \true);
        $updated = $wpdb->update($table, array('deleted_at' => $now, 'updated_at' => $now), array('property_id' => $property_id->to_int(), 'id' => $id->to_int()), array('%s', '%s'), array('%d', '%d'));
        if (\false === $updated) {
            throw new AccommodationTypeException('Could not delete accommodation type.', 'ameliastay_accommodation_type_invalid_field', 500);
        }
    }
    /**
     * Whether slug exists for the property among non-deleted rows.
     *
     * @param EntityId      $property_id Property id.
     * @param string        $slug        Slug.
     * @param EntityId|null $exclude_id  Optional id to ignore on update.
     *
     * @return bool
     */
    public function exists_by_slug(EntityId $property_id, string $slug, ?EntityId $exclude_id = null): bool
    {
        return \AmeliaStay\Infrastructure\Persistence\AccommodationType\WpdbAccommodationTypeSlugLookup::slug_exists($this->wpdb, $this->accommodation_types_table(), $property_id, $slug, $exclude_id);
    }
    /**
     * Whether code exists for the property among non-deleted rows.
     *
     * @param EntityId      $property_id Property id.
     * @param string|null   $code        Optional short code.
     * @param EntityId|null $exclude_id  Optional id to ignore on update.
     *
     * @return bool
     */
    private function exists_by_code(EntityId $property_id, ?string $code, ?EntityId $exclude_id = null): bool
    {
        if (null === $code || '' === $code) {
            return \false;
        }
        $wpdb = $this->wpdb;
        $table = $this->accommodation_types_table();
        if (null === $exclude_id) {
            $count = $wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM %i WHERE property_id = %d AND code = %s AND deleted_at IS NULL AND status != %s', $table, $property_id->to_int(), $code, LifecycleStatus::Deleted()->value));
        } else {
            $count = $wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM %i WHERE property_id = %d AND code = %s AND deleted_at IS NULL AND status != %s AND id != %d', $table, $property_id->to_int(), $code, LifecycleStatus::Deleted()->value, $exclude_id->to_int()));
        }
        return (int) $count > 0;
    }
    /**
     * Count non-deleted accommodation types for a property.
     *
     * @param EntityId                          $property_id Property id.
     * @param AccommodationTypeQueryFilter|null $filter      Optional filters.
     *
     * @return int
     */
    public function count_by_property(EntityId $property_id, ?AccommodationTypeQueryFilter $filter = null): int
    {
        return (new \AmeliaStay\Infrastructure\Persistence\AccommodationType\WpdbAccommodationTypeListQuery($this->wpdb))->count_types($property_id, $filter ?? new AccommodationTypeQueryFilter());
    }
    /**
     * Count non-deleted units for accommodation types matching the list filters.
     *
     * @param EntityId                          $property_id Property id.
     * @param AccommodationTypeQueryFilter|null $filter      Optional filters.
     *
     * @return int
     */
    public function count_units_by_property(EntityId $property_id, ?AccommodationTypeQueryFilter $filter = null): int
    {
        return (new \AmeliaStay\Infrastructure\Persistence\AccommodationType\WpdbAccommodationTypeListQuery($this->wpdb))->count_units($property_id, $filter ?? new AccommodationTypeQueryFilter());
    }
    /**
     * Bulk update sort_order for the given ids (transactional).
     *
     * @param EntityId $property_id Property id.
     * @param int[]    $ordered_ids Accommodation type ids in desired order.
     *
     * @return void
     *
     * @throws AccommodationTypeException When ids are invalid, not owned by the property, or the database update fails.
     */
    public function reorder(EntityId $property_id, array $ordered_ids): void
    {
        \AmeliaStay\Infrastructure\Persistence\AccommodationType\AccommodationTypeReorder::apply($this->wpdb, $this->accommodation_types_table(), $property_id, $ordered_ids);
    }
    /**
     * Insert a new accommodation type row.
     *
     * @param AccommodationType    $accommodation_type Entity.
     * @param array<string, mixed> $row       Row with JSON strings.
     * @param string               $now       UTC mysql datetime.
     *
     * @return void
     *
     * @throws AccommodationTypeException When insert fails or slug conflicts.
     */
    private function insert_row(AccommodationType $accommodation_type, array $row, string $now): void
    {
        $property_id = new EntityId((int) $row['property_id']);
        if ($this->exists_by_slug($property_id, (string) $row['slug'], null)) {
            throw new AccommodationTypeException('Accommodation type slug is already in use for this property.', 'ameliastay_accommodation_type_slug_conflict', 422, array('field' => 'slug'));
        }
        if ($this->exists_by_code($property_id, isset($row['code']) ? (string) $row['code'] : null, null)) {
            $this->throw_code_conflict();
        }
        unset($row['id']);
        $row['created_at'] = $now;
        $row['updated_at'] = $now;
        $data = \AmeliaStay\Infrastructure\Persistence\AccommodationType\AccommodationTypeRowEncoder::build_db_row($row);
        $result = $this->wpdb->insert($this->accommodation_types_table(), $data, \AmeliaStay\Infrastructure\Persistence\AccommodationType\AccommodationTypeRowEncoder::db_formats_for_row($data, self::DB_FORMAT_BY_COLUMN));
        if (\false === $result) {
            $this->throw_if_duplicate_slug();
            throw new AccommodationTypeException('Could not persist accommodation type.', 'ameliastay_accommodation_type_invalid_field', 500);
        }
        $new_id = (int) $this->wpdb->insert_id;
        if ($new_id < 1) {
            throw new AccommodationTypeException('Could not determine new accommodation type id.', 'ameliastay_accommodation_type_invalid_field', 500);
        }
        $accommodation_type->assign_id_after_insert($new_id);
        $accommodation_type->stamp_timestamps($now, $now);
    }
    /**
     * Update an existing accommodation type row.
     *
     * @param AccommodationType    $accommodation_type Entity.
     * @param array<string, mixed> $row       Row with JSON strings.
     * @param int                  $id        Persisted id.
     * @param string               $now       UTC mysql datetime.
     *
     * @return void
     *
     * @throws AccommodationTypeException When update fails or slug conflicts.
     */
    private function update_row(AccommodationType $accommodation_type, array $row, int $id, string $now): void
    {
        $entity_id = new EntityId($id);
        $property_id = new EntityId((int) $row['property_id']);
        if ($this->exists_by_slug($property_id, (string) $row['slug'], $entity_id)) {
            throw new AccommodationTypeException('Accommodation type slug is already in use for this property.', 'ameliastay_accommodation_type_slug_conflict', 422, array('field' => 'slug'));
        }
        if ($this->exists_by_code($property_id, isset($row['code']) ? (string) $row['code'] : null, $entity_id)) {
            $this->throw_code_conflict();
        }
        $before_create = (string) ($row['created_at'] ?? '');
        $row['updated_at'] = $now;
        $update_id = $id;
        unset($row['id']);
        $data = \AmeliaStay\Infrastructure\Persistence\AccommodationType\AccommodationTypeRowEncoder::build_db_row($row);
        $table_name = $this->accommodation_types_table();
        if (!(new \AmeliaStay\Infrastructure\Persistence\AccommodationType\WpdbAccommodationTypeExistenceQuery($this->wpdb))->lock_active($property_id, new EntityId($update_id))) {
            throw new AccommodationTypeException('Could not update accommodation type.', 'ameliastay_accommodation_type_not_found', 404);
        }
        $result = $this->wpdb->update($table_name, $data, array('id' => $update_id, 'property_id' => $property_id->to_int()), \AmeliaStay\Infrastructure\Persistence\AccommodationType\AccommodationTypeRowEncoder::db_formats_for_row($data, self::DB_FORMAT_BY_COLUMN), array('%d', '%d'));
        // Zero rows is a second save of the same values within one second, for example amenities only.
        if (\false === $result) {
            $this->throw_if_duplicate_slug();
            throw new AccommodationTypeException('Could not persist accommodation type.', 'ameliastay_accommodation_type_invalid_field', 500);
        }
        $accommodation_type->stamp_timestamps($before_create, $now);
    }
    /**
     * Accommodation types table name.
     */
    private function accommodation_types_table(): string
    {
        return $this->wpdb->prefix . 'amst_accommodation_types';
    }
    /**
     * Properties table name.
     */
    private function properties_table(): string
    {
        return $this->wpdb->prefix . 'amst_properties';
    }
    /**
     * Throw slug conflict when last DB error indicates duplicate key.
     *
     * @return void
     *
     * @throws AccommodationTypeException When duplicate slug is detected.
     */
    private function throw_if_duplicate_slug(): void
    {
        $err = (string) $this->wpdb->last_error;
        if ('' === $err) {
            return;
        }
        if (\false !== \stripos($err, 'duplicate') && \false !== \stripos($err, 'slug')) {
            throw new AccommodationTypeException('Accommodation type slug is already in use for this property.', 'ameliastay_accommodation_type_slug_conflict', 422, array('field' => 'slug'));
        }
    }
    /**
     * Throw code conflict.
     *
     * @return void
     *
     * @throws AccommodationTypeException Always.
     */
    private function throw_code_conflict(): void
    {
        throw new AccommodationTypeException(\esc_html__('Accommodation type code is already in use for this property.', 'amelia-stay'), 'ameliastay_accommodation_type_code_conflict', 422, array('field' => 'code'));
    }
}
