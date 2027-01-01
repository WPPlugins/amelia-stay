<?php

/**
 * WordPress $wpdb implementation of AccommodationRepositoryInterface.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\Persistence\Accommodation;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\AccommodationException;
use AmeliaStay\Domain\Accommodation\Entity\Accommodation;
use AmeliaStay\Domain\Accommodation\Repository\AccommodationCollection;
use AmeliaStay\Domain\Accommodation\Repository\AccommodationQueryFilter;
use AmeliaStay\Domain\Accommodation\Repository\AccommodationRepositoryInterface;
use AmeliaStay\Domain\Accommodation\Service\AccommodationValidation;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
use AmeliaStay\Domain\Shared\ValueObject\LifecycleStatus;
use AmeliaStay\Infrastructure\Persistence\Availability\WpdbAvailabilityRepository;
use AmeliaStay\Infrastructure\Persistence\WpdbLockedRead;
/**
 * Persists accommodations to `amst_accommodations`.
 */
final class WpdbAccommodationRepository implements AccommodationRepositoryInterface
{
    /**
     * Per-column wpdb format map for accommodation row writes.
     *
     * @var array<string, string>
     */
    private const DB_FORMAT_BY_COLUMN = array('property_id' => '%d', 'accommodation_type_id' => '%d', 'accommodation_number' => '%s', 'floor' => '%s', 'housekeeping_status' => '%s', 'notes' => '%s', 'sort_order' => '%d', 'status' => '%s', 'created_at' => '%s', 'updated_at' => '%s');
    /**
     * WordPress database abstraction (or test double).
     *
     * @var object
     */
    private $wpdb;
    /**
     * Constructor.
     *
     * @param object $wpdb Database object.
     */
    public function __construct(object $wpdb)
    {
        $this->wpdb = $wpdb;
    }
    /**
     * Find a non-deleted accommodation when its property and accommodation type are not deleted.
     *
     * @param EntityId $id         Accommodation id.
     * @param bool     $for_update Lock the row inside the running transaction, then read it.
     *
     * @return Accommodation|null
     *
     * @throws \RuntimeException When the row could not be locked.
     */
    public function find_by_id(EntityId $id, bool $for_update = \false): ?Accommodation
    {
        $wpdb = $this->wpdb;
        $r = $this->accommodations_table();
        if ($for_update) {
            // Its own statement: the joined read below would also lock the type and the property.
            $locked = $wpdb->get_row($wpdb->prepare('SELECT id FROM %i WHERE id = %d FOR UPDATE', $r, $id->to_int()), \ARRAY_A);
            if (null === WpdbLockedRead::row_or_fail($wpdb, $locked, 'Accommodation')) {
                return null;
            }
        }
        $rt = $this->accommodation_types_table();
        $props = $this->properties_table();
        $row = $wpdb->get_row($wpdb->prepare('SELECT r.*, rt.name AS accommodation_type_name FROM %i r INNER JOIN %i rt ON rt.id = r.accommodation_type_id INNER JOIN %i p ON p.id = r.property_id WHERE r.id = %d AND r.status != %s AND rt.deleted_at IS NULL AND rt.status != %s AND p.status != %s', $r, $rt, $props, $id->to_int(), LifecycleStatus::Deleted()->value, LifecycleStatus::Deleted()->value, LifecycleStatus::Deleted()->value), \ARRAY_A);
        if (!\is_array($row)) {
            return null;
        }
        return Accommodation::reconstitute($row);
    }
    /**
     * List accommodations for an accommodation type.
     *
     * @param EntityId                 $accommodation_type_id Accommodation type id.
     * @param AccommodationQueryFilter $filter       Query options.
     *
     * @return AccommodationCollection
     */
    public function find_by_accommodation_type(EntityId $accommodation_type_id, AccommodationQueryFilter $filter): AccommodationCollection
    {
        return $this->find_with_joins($accommodation_type_id->to_int(), null, $filter);
    }
    /**
     * List accommodations for a property.
     *
     * @param EntityId                 $property_id Property id.
     * @param AccommodationQueryFilter $filter      Query options.
     *
     * @return AccommodationCollection
     */
    public function find_by_property(EntityId $property_id, AccommodationQueryFilter $filter): AccommodationCollection
    {
        return $this->find_with_joins(null, $property_id->to_int(), $filter);
    }
    /**
     * Shared listing query with joins and filters.
     *
     * @param int|null                 $fixed_accommodation_type_id When set, restrict to this accommodation type id.
     * @param int|null                 $fixed_property_id   When set, restrict to this property id.
     * @param AccommodationQueryFilter $filter       Filters.
     *
     * @return AccommodationCollection
     */
    private function find_with_joins(?int $fixed_accommodation_type_id, ?int $fixed_property_id, AccommodationQueryFilter $filter): AccommodationCollection
    {
        $query = new \AmeliaStay\Infrastructure\Persistence\Accommodation\WpdbAccommodationListQuery($this->wpdb, $this->accommodations_table(), $this->accommodation_types_table(), $this->properties_table());
        return $query->fetch($fixed_accommodation_type_id, $fixed_property_id, $filter);
    }
    /**
     * Insert or update an accommodation row.
     *
     * @param Accommodation $accommodation Aggregate root.
     *
     * @return void
     *
     * @throws AccommodationException When persistence fails.
     */
    public function save(Accommodation $accommodation): void
    {
        $row = $accommodation->to_array();
        $now = \current_time('mysql', \true);
        $id = $accommodation->id();
        if (null === $id) {
            $this->insert_row($accommodation, $row, $now);
            return;
        }
        $this->update_row($accommodation, $row, $id, $now);
    }
    /**
     * Soft-delete an accommodation row.
     *
     * @param EntityId $property_id Property that owns the accommodation (scopes the mutation).
     * @param EntityId $id          Accommodation id.
     *
     * @return void
     *
     * @throws AccommodationException When not found or update fails.
     */
    public function soft_delete(EntityId $property_id, EntityId $id): void
    {
        $wpdb = $this->wpdb;
        $table = $this->accommodations_table();
        $found = $wpdb->get_row($wpdb->prepare('SELECT id, property_id, accommodation_type_id FROM %i WHERE id = %d AND property_id = %d AND status != %s', $table, $id->to_int(), $property_id->to_int(), LifecycleStatus::Deleted()->value), \ARRAY_A);
        if (!\is_array($found)) {
            throw new AccommodationException('Accommodation not found.', 'ameliastay_accommodation_not_found', 404);
        }
        $updated = $wpdb->update($table, array('status' => LifecycleStatus::Deleted()->value, 'updated_at' => \current_time('mysql', \true)), array('id' => $id->to_int(), 'property_id' => $property_id->to_int()), array('%s', '%s'), array('%d', '%d'));
        if (\false === $updated) {
            throw new AccommodationException('Could not delete accommodation.', 'ameliastay_accommodation_invalid_field', 500);
        }
        WpdbAvailabilityRepository::invalidate_active_accommodation_count_cache((int) ($found['property_id'] ?? 0), (int) ($found['accommodation_type_id'] ?? 0));
    }
    /**
     * Whether accommodation number exists for the property among non-deleted rows.
     *
     * @param EntityId      $property_id Property id.
     * @param string        $accommodation_number Accommodation number.
     * @param EntityId|null $exclude_id  Optional id to ignore on update.
     *
     * @return bool
     */
    public function exists_by_accommodation_number(EntityId $property_id, string $accommodation_number, ?EntityId $exclude_id = null): bool
    {
        $wpdb = $this->wpdb;
        $table = $this->accommodations_table();
        if (null === $exclude_id) {
            $count = $wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM %i WHERE property_id = %d AND accommodation_number = %s AND status != %s', $table, $property_id->to_int(), $accommodation_number, LifecycleStatus::Deleted()->value));
        } else {
            $count = $wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM %i WHERE property_id = %d AND accommodation_number = %s AND status != %s AND id != %d', $table, $property_id->to_int(), $accommodation_number, LifecycleStatus::Deleted()->value, $exclude_id->to_int()));
        }
        return (int) $count > 0;
    }
    /**
     * Count accommodations for an accommodation type.
     *
     * @param EntityId    $accommodation_type_id Accommodation type id.
     * @param string|null $status       active|inactive or null for any non-deleted.
     *
     * @return int
     */
    public function count_by_accommodation_type(EntityId $accommodation_type_id, ?string $status = null): int
    {
        $wpdb = $this->wpdb;
        $r = $this->accommodations_table();
        $rt = $this->accommodation_types_table();
        $props = $this->properties_table();
        if (LifecycleStatus::Deleted()->value === $status) {
            return 0;
        }
        if (null === $status) {
            $count = $wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM %i r INNER JOIN %i rt ON rt.id = r.accommodation_type_id INNER JOIN %i p ON p.id = r.property_id WHERE r.accommodation_type_id = %d AND r.status != %s AND rt.deleted_at IS NULL AND rt.status != %s AND p.status != %s', $r, $rt, $props, $accommodation_type_id->to_int(), LifecycleStatus::Deleted()->value, LifecycleStatus::Deleted()->value, LifecycleStatus::Deleted()->value));
        } else {
            $count = $wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM %i r INNER JOIN %i rt ON rt.id = r.accommodation_type_id INNER JOIN %i p ON p.id = r.property_id WHERE r.accommodation_type_id = %d AND r.status = %s AND r.status != %s AND rt.deleted_at IS NULL AND rt.status != %s AND p.status != %s', $r, $rt, $props, $accommodation_type_id->to_int(), $status, LifecycleStatus::Deleted()->value, LifecycleStatus::Deleted()->value, LifecycleStatus::Deleted()->value));
        }
        return (int) $count;
    }
    /**
     * Count accommodations for a property.
     *
     * @param EntityId    $property_id Property id.
     * @param string|null $status      active|inactive or null for any non-deleted.
     *
     * @return int
     */
    public function count_by_property(EntityId $property_id, ?string $status = null): int
    {
        $wpdb = $this->wpdb;
        $r = $this->accommodations_table();
        $props = $this->properties_table();
        if (LifecycleStatus::Deleted()->value === $status) {
            return 0;
        }
        if (null === $status) {
            $count = $wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM %i r INNER JOIN %i p ON p.id = r.property_id WHERE r.property_id = %d AND r.status != %s AND p.status != %s', $r, $props, $property_id->to_int(), LifecycleStatus::Deleted()->value, LifecycleStatus::Deleted()->value));
        } else {
            $count = $wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM %i r INNER JOIN %i p ON p.id = r.property_id WHERE r.property_id = %d AND r.status = %s AND r.status != %s AND p.status != %s', $r, $props, $property_id->to_int(), $status, LifecycleStatus::Deleted()->value, LifecycleStatus::Deleted()->value));
        }
        return (int) $count;
    }
    /**
     * Batch insert validated accommodations in one transaction.
     *
     * @param array<int, Accommodation> $accommodations Accommodation entities (no ids).
     *
     * @return void
     *
     * @throws AccommodationException When validation or persistence fails.
     */
    public function bulk_create(array $accommodations): void
    {
        if (array() === $accommodations) {
            throw new AccommodationException('Bulk create requires at least one accommodation.', 'ameliastay_accommodation_invalid_field', 422, array('field' => 'accommodations'));
        }
        list($property_id, $numbers) = \AmeliaStay\Infrastructure\Persistence\Accommodation\WpdbAccommodationBulkValidator::property_id_and_accommodation_numbers($accommodations);
        AccommodationValidation::assert_bulk_accommodation_numbers_unique_in_list($numbers);
        $conflicts = $this->find_conflicting_accommodation_numbers(new EntityId((int) $property_id), $numbers);
        AccommodationValidation::assert_bulk_accommodation_numbers_not_conflicting_with_existing($conflicts);
        $this->persist_bulk_accommodations_transaction($accommodations, new EntityId((int) $property_id), $numbers);
    }
    /**
     * Insert all accommodations inside a single DB transaction.
     *
     * @param array<int, Accommodation> $accommodations              Entities without ids.
     * @param EntityId                  $bulk_property_id   Property id shared by the batch.
     * @param array<int, string>        $bulk_accommodation_numbers Accommodation numbers in the batch (conflict recheck + duplicate handling).
     *
     * @return void
     *
     * @throws AccommodationException When persistence fails.
     */
    private function persist_bulk_accommodations_transaction(array $accommodations, EntityId $bulk_property_id, array $bulk_accommodation_numbers): void
    {
        $table = $this->accommodations_table();
        $pairs_to_invalidate = array();
        \AmeliaStay\Infrastructure\Persistence\Accommodation\WpdbAccommodationBulkTransaction::run($this->wpdb, $accommodations, function (Accommodation $accommodation, string $now) use ($table, $bulk_property_id, $bulk_accommodation_numbers, &$pairs_to_invalidate): void {
            $row = $accommodation->to_array();
            unset($row['id']);
            $row['created_at'] = $now;
            $row['updated_at'] = $now;
            $data = $this->build_db_row($row);
            $result = $this->wpdb->insert($table, $data, self::db_formats_for_row($data));
            if (\false === $result) {
                \AmeliaStay\Infrastructure\Persistence\Accommodation\WpdbAccommodationInsertDuplicateHandler::throw_if_duplicate_accommodation_number($this->wpdb, fn(EntityId $p, array $n): array => $this->find_conflicting_accommodation_numbers($p, $n), $bulk_property_id, $bulk_accommodation_numbers);
                throw new AccommodationException('Could not persist accommodation batch.', 'ameliastay_accommodation_invalid_field', 500);
            }
            $new_id = (int) $this->wpdb->insert_id;
            if ($new_id < 1) {
                throw new AccommodationException('Could not determine new accommodation id.', 'ameliastay_accommodation_invalid_field', 500);
            }
            $accommodation->assign_id_after_insert($new_id);
            $accommodation->stamp_timestamps($now, $now);
            $pairs_to_invalidate[(int) $row['property_id'] . ':' . (int) $row['accommodation_type_id']] = array((int) $row['property_id'], (int) $row['accommodation_type_id']);
        }, function () use ($bulk_property_id, $bulk_accommodation_numbers): void {
            $conflicts = $this->find_conflicting_accommodation_numbers($bulk_property_id, $bulk_accommodation_numbers);
            AccommodationValidation::assert_bulk_accommodation_numbers_not_conflicting_with_existing($conflicts);
        });
        foreach ($pairs_to_invalidate as $pair) {
            WpdbAvailabilityRepository::invalidate_active_accommodation_count_cache($pair[0], $pair[1]);
        }
    }
    /**
     * Find accommodation numbers that already exist for the property.
     *
     * @param EntityId           $property_id Property id.
     * @param array<int, string> $candidates  Candidate numbers.
     *
     * @return array<int, string>
     */
    private function find_conflicting_accommodation_numbers(EntityId $property_id, array $candidates): array
    {
        if (array() === $candidates) {
            return array();
        }
        $wpdb = $this->wpdb;
        $table = $this->accommodations_table();
        $list = \array_values($candidates);
        $prepare_args = \array_merge(array($table, $property_id->to_int(), LifecycleStatus::Deleted()->value), $list);
        $rows = $wpdb->get_col($wpdb->prepare('SELECT accommodation_number FROM %i WHERE property_id = %d AND status != %s AND accommodation_number IN (' . \implode(',', \array_fill(0, \count($list), '%s')) . ')', $prepare_args));
        if (!\is_array($rows)) {
            return array();
        }
        $conflicts = array();
        foreach ($rows as $row) {
            if (null !== $row && '' !== (string) $row) {
                $conflicts[] = (string) $row;
            }
        }
        \sort($conflicts);
        return $conflicts;
    }
    /**
     * Insert a new accommodation row.
     *
     * @param Accommodation        $accommodation  Entity.
     * @param array<string, mixed> $row   Row data.
     * @param string               $now   UTC mysql datetime.
     *
     * @return void
     *
     * @throws AccommodationException When insert fails or number conflicts.
     */
    private function insert_row(Accommodation $accommodation, array $row, string $now): void
    {
        $property_id = new EntityId((int) $row['property_id']);
        if ($this->exists_by_accommodation_number($property_id, (string) $row['accommodation_number'], null)) {
            throw new AccommodationException('Accommodation number is already in use for this property.', 'ameliastay_accommodation_number_conflict', 422, array('field' => 'accommodation_number'));
        }
        unset($row['id']);
        $row['created_at'] = $now;
        $row['updated_at'] = $now;
        $data = $this->build_db_row($row);
        $result = $this->wpdb->insert($this->accommodations_table(), $data, self::db_formats_for_row($data));
        if (\false === $result) {
            \AmeliaStay\Infrastructure\Persistence\Accommodation\WpdbAccommodationInsertDuplicateHandler::throw_if_duplicate_accommodation_number($this->wpdb, fn(EntityId $p, array $n): array => $this->find_conflicting_accommodation_numbers($p, $n), null, null);
            throw new AccommodationException('Could not persist accommodation.', 'ameliastay_accommodation_invalid_field', 500);
        }
        $new_id = (int) $this->wpdb->insert_id;
        if ($new_id < 1) {
            throw new AccommodationException('Could not determine new accommodation id.', 'ameliastay_accommodation_invalid_field', 500);
        }
        $accommodation->assign_id_after_insert($new_id);
        $accommodation->stamp_timestamps($now, $now);
        WpdbAvailabilityRepository::invalidate_active_accommodation_count_cache((int) $row['property_id'], (int) $row['accommodation_type_id']);
    }
    /**
     * Update an existing accommodation row.
     *
     * @param Accommodation        $accommodation  Entity.
     * @param array<string, mixed> $row   Row data.
     * @param int                  $id    Persisted id.
     * @param string               $now   UTC mysql datetime.
     *
     * @return void
     *
     * @throws AccommodationException When update fails or number conflicts.
     */
    private function update_row(Accommodation $accommodation, array $row, int $id, string $now): void
    {
        $entity_id = new EntityId($id);
        $property_id = new EntityId((int) $row['property_id']);
        if ($this->exists_by_accommodation_number($property_id, (string) $row['accommodation_number'], $entity_id)) {
            throw new AccommodationException('Accommodation number is already in use for this property.', 'ameliastay_accommodation_number_conflict', 422, array('field' => 'accommodation_number'));
        }
        $before_create = (string) ($row['created_at'] ?? '');
        $row['updated_at'] = $now;
        $update_id = $id;
        unset($row['id']);
        $data = $this->build_db_row($row);
        $table_name = $this->accommodations_table();
        $existing = $this->find_by_id(new EntityId($update_id));
        if (null === $existing) {
            throw new AccommodationException('Could not update accommodation.', 'ameliastay_accommodation_not_found', 404);
        }
        $result = $this->wpdb->update($table_name, $data, array('id' => $update_id), self::db_formats_for_row($data), array('%d'));
        if (\false === $result) {
            \AmeliaStay\Infrastructure\Persistence\Accommodation\WpdbAccommodationInsertDuplicateHandler::throw_if_duplicate_accommodation_number($this->wpdb, fn(EntityId $p, array $n): array => $this->find_conflicting_accommodation_numbers($p, $n), null, null);
            throw new AccommodationException('Could not persist accommodation.', 'ameliastay_accommodation_invalid_field', 500);
        }
        $accommodation->stamp_timestamps($before_create, $now);
        $existing_row = $existing->to_array();
        $new_property_id = (int) $row['property_id'];
        $new_accommodation_type_id = (int) $row['accommodation_type_id'];
        $old_property_id = (int) $existing_row['property_id'];
        $old_accommodation_type_id = (int) $existing_row['accommodation_type_id'];
        WpdbAvailabilityRepository::invalidate_active_accommodation_count_cache($new_property_id, $new_accommodation_type_id);
        if ($old_property_id !== $new_property_id || $old_accommodation_type_id !== $new_accommodation_type_id) {
            WpdbAvailabilityRepository::invalidate_active_accommodation_count_cache($old_property_id, $old_accommodation_type_id);
        }
    }
    /**
     * Build persistable row for wpdb.
     *
     * @param array<string, mixed> $row Source row.
     *
     * @return array<string, mixed>
     */
    private function build_db_row(array $row): array
    {
        return array('property_id' => (int) $row['property_id'], 'accommodation_type_id' => (int) $row['accommodation_type_id'], 'accommodation_number' => (string) $row['accommodation_number'], 'floor' => $row['floor'], 'housekeeping_status' => (string) $row['housekeeping_status'], 'notes' => $row['notes'], 'sort_order' => (int) $row['sort_order'], 'status' => (string) $row['status'], 'created_at' => (string) $row['created_at'], 'updated_at' => (string) $row['updated_at']);
    }
    /**
     * Build wpdb format specifiers matching row keys.
     *
     * @param array<string, mixed> $row Persistable row.
     *
     * @return string[]
     */
    private static function db_formats_for_row(array $row): array
    {
        $formats = array();
        foreach (\array_keys($row) as $column) {
            $formats[] = self::DB_FORMAT_BY_COLUMN[$column] ?? '%s';
        }
        return $formats;
    }
    /**
     * Accommodations table name.
     */
    private function accommodations_table(): string
    {
        return $this->wpdb->prefix . 'amst_accommodations';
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
}
