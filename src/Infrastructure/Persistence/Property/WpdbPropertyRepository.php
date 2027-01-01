<?php

/**
 * WordPress $wpdb implementation of PropertyRepositoryInterface.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\Persistence\Property;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\PropertyException;
use AmeliaStay\Domain\Property\Entity\Property;
use AmeliaStay\Domain\Property\Repository\PropertyCollection;
use AmeliaStay\Domain\Property\Repository\PropertyQueryFilter;
use AmeliaStay\Domain\Property\Repository\PropertyRepositoryInterface;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
use AmeliaStay\Domain\Shared\ValueObject\LifecycleStatus;
/**
 * Persists properties to `amst_properties`.
 */
final class WpdbPropertyRepository implements PropertyRepositoryInterface
{
    /**
     * Per-column wpdb format map for property row writes.
     *
     * @var array<string, string>
     */
    private const DB_FORMAT_BY_COLUMN = array('name' => '%s', 'slug' => '%s', 'type' => '%s', 'description' => '%s', 'star_rating' => '%d', 'address_line_1' => '%s', 'address_line_2' => '%s', 'city' => '%s', 'state_province' => '%s', 'postal_code' => '%s', 'country_code' => '%s', 'latitude' => '%f', 'longitude' => '%f', 'timezone' => '%s', 'base_currency' => '%s', 'check_in_time' => '%s', 'check_out_time' => '%s', 'settings' => '%s', 'status' => '%s', 'created_at' => '%s', 'updated_at' => '%s');
    /**
     * WordPress database abstraction (or test double).
     *
     * @var object
     */
    private $wpdb;
    /**
     * Constructor.
     *
     * Accepts `object` so PHPUnit can pass lightweight stubs; production passes `wpdb`.
     *
     * @param object $wpdb Database object.
     */
    public function __construct(object $wpdb)
    {
        $this->wpdb = $wpdb;
    }
    /**
     * Columns of the property itself. A column of a payment method or of another owner is not selected.
     *
     * @return list<string>
     */
    private static function columns(): array
    {
        return \array_merge(array('id'), \array_keys(self::DB_FORMAT_BY_COLUMN));
    }
    /**
     * Find a non-deleted property by id.
     *
     * @param EntityId $id Property id.
     *
     * @return Property|null
     */
    public function find_by_id(EntityId $id): ?Property
    {
        $wpdb = $this->wpdb;
        $table = $this->table_name();
        $row = $wpdb->get_row('SELECT ' . \esc_sql(\implode(', ', self::columns())) . $wpdb->prepare(' FROM %i WHERE id = %d AND status != %s', $table, $id->to_int(), LifecycleStatus::Deleted()->value), \ARRAY_A);
        if (!\is_array($row)) {
            return null;
        }
        return Property::reconstitute($row);
    }
    /**
     * List properties matching the filter (excluding deleted rows).
     *
     * @param PropertyQueryFilter $filter Query options.
     *
     * @return PropertyCollection
     */
    public function find_all(PropertyQueryFilter $filter): PropertyCollection
    {
        $wpdb = $this->wpdb;
        $table = $this->table_name();
        $limit = \max(1, $filter->limit());
        $offset = \max(0, $filter->offset());
        $has_status_filter = null !== $filter->status() ? 1 : 0;
        $status_filter = (string) ($filter->status() ?? '');
        $has_type_filter = null !== $filter->type() ? 1 : 0;
        $type_filter = (string) ($filter->type() ?? '');
        $has_country_filter = null !== $filter->country_code() ? 1 : 0;
        $country_filter = null === $filter->country_code() ? '' : \strtoupper($filter->country_code());
        $rows = $wpdb->get_results('SELECT ' . \esc_sql(\implode(', ', self::columns())) . $wpdb->prepare(' FROM %i WHERE status != %s AND (%d = 0 OR status = %s) AND (%d = 0 OR type = %s) AND (%d = 0 OR country_code = %s) ORDER BY id ASC LIMIT %d OFFSET %d', $table, LifecycleStatus::Deleted()->value, $has_status_filter, $status_filter, $has_type_filter, $type_filter, $has_country_filter, $country_filter, $limit, $offset), \ARRAY_A);
        if (!\is_array($rows)) {
            return new PropertyCollection(array());
        }
        return new PropertyCollection($this->reconstitute_rows($rows));
    }
    /**
     * Reconstitute domain entities from raw query rows.
     *
     * @param mixed $rows Raw result set from `wpdb::get_results`.
     *
     * @return array<int, Property>
     */
    private function reconstitute_rows($rows): array
    {
        $items = array();
        foreach ($rows as $row) {
            if (\is_array($row)) {
                $items[] = Property::reconstitute($row);
            }
        }
        return $items;
    }
    /**
     * Insert or update a property row.
     *
     * @param Property $property Entity to persist.
     *
     * @return void
     *
     * @throws PropertyException On validation, slug conflict, or DB failure.
     */
    public function save(Property $property): void
    {
        $row = $property->to_array();
        $settings_json = \wp_json_encode($row['settings'] ?? array());
        $row['settings'] = \false !== $settings_json ? $settings_json : '{}';
        $now = \current_time('mysql', \true);
        $id = $property->id();
        if (null === $id) {
            $this->insert_property_row($property, $row, $now);
            return;
        }
        $this->update_property_row($property, $row, $id, $now);
    }
    /**
     * Insert a new property row and assign generated id/timestamps.
     *
     * @param Property             $property Target entity.
     * @param array<string, mixed> $row      Database row payload.
     * @param string               $now      Current GMT mysql datetime.
     *
     * @return void
     *
     * @throws PropertyException When insert preconditions or write fail.
     */
    private function insert_property_row(Property $property, array $row, string $now): void
    {
        if ($this->exists_by_slug((string) $row['slug'], null)) {
            throw new PropertyException('Property slug is already in use.', 'ameliastay_property_slug_conflict', 422, array('field' => 'slug'));
        }
        unset($row['id']);
        $row['created_at'] = $now;
        $row['updated_at'] = $now;
        $data = $this->build_db_row($row);
        $result = $this->wpdb->insert($this->table_name(), $data, $this->db_formats_for_row($data));
        if (\false === $result) {
            $this->throw_if_duplicate_slug();
            throw new PropertyException('Could not persist property.', 'ameliastay_property_persistence_error', 500);
        }
        $new_id = (int) $this->wpdb->insert_id;
        if ($new_id < 1) {
            throw new PropertyException('Could not determine new property id.', 'ameliastay_property_invalid_field', 500);
        }
        $property->assign_id_after_insert($new_id);
        $property->stamp_timestamps($now, $now);
    }
    /**
     * Update an existing row while guarding against deleted-state races.
     *
     * @param Property             $property Entity to update.
     * @param array<string, mixed> $row      Database row payload.
     * @param int                  $id       Persisted entity id.
     * @param string               $now      Current GMT mysql datetime.
     *
     * @return void
     *
     * @throws PropertyException When update preconditions or write fail.
     */
    private function update_property_row(Property $property, array $row, int $id, string $now): void
    {
        $entity_id = new EntityId($id);
        if ($this->exists_by_slug((string) $row['slug'], $entity_id)) {
            throw new PropertyException('Property slug is already in use.', 'ameliastay_property_slug_conflict', 422, array('field' => 'slug'));
        }
        $before_create = (string) ($row['created_at'] ?? '');
        $row['updated_at'] = $now;
        $update_id = $id;
        unset($row['id']);
        $data = $this->build_db_row($row);
        $table_name = $this->table_name();
        $existing = $this->find_by_id(new EntityId($update_id));
        $existing_array = null !== $existing ? $existing->to_array() : null;
        $existing_status = \is_array($existing_array) && isset($existing_array['status']) ? (string) $existing_array['status'] : '';
        if (null === $existing || LifecycleStatus::Deleted()->value === $existing_status) {
            throw new PropertyException('Could not update property.', 'ameliastay_property_invalid_field', 422);
        }
        $result = $this->wpdb->update($table_name, $data, array('id' => $update_id, 'status' => $existing_status), $this->db_formats_for_row($data), array('%d', '%s'));
        if (\false === $result) {
            $this->throw_if_duplicate_slug();
            throw new PropertyException('Could not persist property.', 'ameliastay_property_persistence_error', 500);
        }
        $property->stamp_timestamps($before_create, $now);
    }
    /**
     * Mark a property as deleted.
     *
     * @param EntityId $id Property id.
     *
     * @return void
     *
     * @throws PropertyException When not found or update fails.
     */
    public function soft_delete(EntityId $id): void
    {
        $wpdb = $this->wpdb;
        $table = $this->table_name();
        $found = $wpdb->get_var($wpdb->prepare('SELECT id FROM %i WHERE id = %d AND status != %s', $table, $id->to_int(), LifecycleStatus::Deleted()->value));
        if (null === $found || '' === $found) {
            throw new PropertyException('Property not found.', 'ameliastay_property_not_found', 404);
        }
        $updated = $wpdb->update($table, array('status' => LifecycleStatus::Deleted()->value, 'updated_at' => \current_time('mysql', \true)), array('id' => $id->to_int()), array('%s', '%s'), array('%d'));
        if (\false === $updated) {
            throw new PropertyException('Could not delete property.', 'ameliastay_property_persistence_error', 500);
        }
    }
    /**
     * Whether a slug is taken by a non-deleted property.
     *
     * @param string        $slug        Slug to check.
     * @param EntityId|null $exclude_id Optional id to ignore (updates).
     *
     * @return bool
     */
    public function exists_by_slug(string $slug, ?EntityId $exclude_id = null): bool
    {
        $wpdb = $this->wpdb;
        $table = $this->table_name();
        $found = null;
        if (null !== $exclude_id) {
            $found = $wpdb->get_var($wpdb->prepare('SELECT id FROM %i WHERE slug = %s AND status != %s AND id != %d LIMIT 1', $table, $slug, LifecycleStatus::Deleted()->value, $exclude_id->to_int()));
        } else {
            $found = $wpdb->get_var($wpdb->prepare('SELECT id FROM %i WHERE slug = %s AND status != %s LIMIT 1', $table, $slug, LifecycleStatus::Deleted()->value));
        }
        return null !== $found && '' !== $found;
    }
    /**
     * Count non-deleted properties.
     *
     * @return int
     */
    public function count(): int
    {
        $wpdb = $this->wpdb;
        $table = $this->table_name();
        $count = $wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM %i WHERE status != %s', $table, LifecycleStatus::Deleted()->value));
        return (int) $count;
    }
    /**
     * Full table name.
     */
    private function table_name(): string
    {
        return $this->wpdb->prefix . 'amst_properties';
    }
    /**
     * Column order matches {@see self::db_formats()}.
     *
     * @param array<string, mixed> $row Row including settings JSON string.
     *
     * @return array<string, mixed>
     */
    private function build_db_row(array $row): array
    {
        $star = $row['star_rating'] ?? null;
        $lat = $row['latitude'] ?? null;
        $lng = $row['longitude'] ?? null;
        return array('name' => $row['name'], 'slug' => $row['slug'], 'type' => $row['type'], 'description' => $row['description'], 'star_rating' => null === $star ? null : (int) $star, 'address_line_1' => $row['address_line_1'], 'address_line_2' => $row['address_line_2'], 'city' => $row['city'], 'state_province' => $row['state_province'], 'postal_code' => $row['postal_code'], 'country_code' => $row['country_code'], 'latitude' => null === $lat ? null : (float) $lat, 'longitude' => null === $lng ? null : (float) $lng, 'timezone' => $row['timezone'], 'base_currency' => $row['base_currency'], 'check_in_time' => $row['check_in_time'], 'check_out_time' => $row['check_out_time'], 'settings' => $row['settings'], 'status' => $row['status'], 'created_at' => $row['created_at'], 'updated_at' => $row['updated_at']);
    }
    /**
     * Build wpdb format specifiers matching row width.
     *
     * Row values are normalized to strings in build_db_row(); wpdb handles
     * null values as SQL NULL regardless of format.
     *
     * @param array<string, mixed> $row Persistable row.
     *
     * @return string[]
     */
    private function db_formats_for_row(array $row): array
    {
        $formats = array();
        foreach (\array_keys($row) as $column) {
            $formats[] = self::DB_FORMAT_BY_COLUMN[$column] ?? '%s';
        }
        return $formats;
    }
    /**
     * Throw slug conflict when last DB error indicates duplicate key.
     *
     * @return void
     *
     * @throws PropertyException When duplicate slug is detected.
     */
    private function throw_if_duplicate_slug(): void
    {
        $err = (string) $this->wpdb->last_error;
        if ('' === $err) {
            return;
        }
        if (\false !== \stripos($err, 'duplicate') && \false !== \stripos($err, 'slug')) {
            throw new PropertyException('Property slug is already in use.', 'ameliastay_property_slug_conflict', 422, array('field' => 'slug'));
        }
    }
}
