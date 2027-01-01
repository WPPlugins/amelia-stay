<?php

/**
 * Builds validated accommodation type parts from payloads and database rows.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\AccommodationType\Entity;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\AccommodationTypeException;
use AmeliaStay\Domain\AccommodationType\Service\AccommodationTypeValidation;
use AmeliaStay\Domain\AccommodationType\ValueObject\AccommodationTypeCode;
use AmeliaStay\Domain\Amenity\ValueObject\AmenityAssignments;
use AmeliaStay\Domain\AccommodationType\ValueObject\BedConfigurations;
use AmeliaStay\Domain\AccommodationType\ValueObject\BufferNightsWindow;
use AmeliaStay\Domain\AccommodationType\ValueObject\Occupancy;
use AmeliaStay\Domain\AccommodationType\ValueObject\Photos;
use AmeliaStay\Domain\AccommodationType\ValueObject\AccommodationTypeDescriptions;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
use AmeliaStay\Domain\Shared\ValueObject\LifecycleStatus;
use AmeliaStay\Domain\Shared\ValueObject\UtcTimestamps;
/**
 * Heavy validation for AccommodationType named constructors (keeps aggregate complexity low).
 */
final class AccommodationTypeAssembly
{
    /**
     * Normalized components for a new accommodation type.
     *
     * @param array<string, mixed> $data Input payload.
     *
     * @return array{
     *   property_id: EntityId,
     *   name: string,
     *   slug: string,
     *   code: AccommodationTypeCode,
     *   descriptions: AccommodationTypeDescriptions,
     *   occupancy: Occupancy,
     *   size_sqm: string|null,
     *   bed_configurations: BedConfigurations,
     *   amenity_assignments: AmenityAssignments,
     *   photos: Photos,
     *   buffer_nights_window: BufferNightsWindow,
     *   sort_order: int,
     *   status: LifecycleStatus,
     *   property_id_int: int,
     *   slug_value: string
     * }
     *
     * @throws AccommodationTypeException When validation fails.
     */
    public static function parts_for_create(array $data): array
    {
        $pid = AccommodationTypeValidation::assert_property_id($data['property_id'] ?? 0);
        $name = AccommodationTypeValidation::assert_name((string) ($data['name'] ?? ''));
        $slug = AccommodationTypeValidation::assert_slug((string) ($data['slug'] ?? ''));
        $code = new AccommodationTypeCode($data['code'] ?? null);
        $max_children = isset($data['max_children']) ? (int) $data['max_children'] : 0;
        $occupancy = new Occupancy((int) ($data['base_occupancy'] ?? 0), (int) ($data['max_occupancy'] ?? 0), (int) ($data['max_adults'] ?? 0), $max_children);
        $descriptions = AccommodationTypeDescriptions::from_raw($data['description'] ?? null, $data['short_description'] ?? null);
        $size_sqm = AccommodationTypeValidation::normalize_size_sqm($data['size_sqm'] ?? null);
        $bed_configurations = new BedConfigurations($data['bed_configurations'] ?? array());
        $amenity_assignments = new AmenityAssignments((array) ($data['amenity_assignments'] ?? $data['amenity_ids'] ?? array()));
        $photos = new Photos($data['photos'] ?? null);
        $buffer_nights_window = new BufferNightsWindow((int) ($data['buffer_nights_before'] ?? 0), (int) ($data['buffer_nights_after'] ?? 0));
        $sort_order = isset($data['sort_order']) ? AccommodationTypeValidation::assert_sort_order((int) $data['sort_order']) : 0;
        $status = isset($data['status']) ? AccommodationTypeValidation::assert_status((string) $data['status']) : LifecycleStatus::Active();
        if (LifecycleStatus::Deleted() === $status) {
            throw new AccommodationTypeException('Cannot create an accommodation type with deleted status.', 'ameliastay_accommodation_type_invalid_field', 422, array('field' => 'status'));
        }
        return array('property_id' => new EntityId($pid), 'name' => $name, 'slug' => $slug, 'code' => $code, 'descriptions' => $descriptions, 'occupancy' => $occupancy, 'size_sqm' => $size_sqm, 'bed_configurations' => $bed_configurations, 'amenity_assignments' => $amenity_assignments, 'photos' => $photos, 'buffer_nights_window' => $buffer_nights_window, 'sort_order' => $sort_order, 'status' => $status, 'property_id_int' => $pid, 'slug_value' => $slug);
    }
    /**
     * Normalized components from a database row.
     *
     * @param array<string, mixed> $row Database row.
     *
     * @return array{
     *   id: EntityId,
     *   property_id: EntityId,
     *   name: string,
     *   slug: string,
     *   code: AccommodationTypeCode,
     *   descriptions: AccommodationTypeDescriptions,
     *   occupancy: Occupancy,
     *   size_sqm: string|null,
     *   bed_configurations: BedConfigurations,
     *   amenity_assignments: AmenityAssignments,
     *   photos: Photos,
     *   buffer_nights_window: BufferNightsWindow,
     *   sort_order: int,
     *   status: LifecycleStatus,
     *   timestamps: UtcTimestamps
     * }
     *
     * @throws AccommodationTypeException When id or property_id is invalid.
     */
    public static function parts_for_row(array $row): array
    {
        [$id_value, $property_id] = self::assert_row_entity_ids($row);
        $name = AccommodationTypeValidation::assert_name((string) ($row['name'] ?? ''));
        $slug = AccommodationTypeValidation::assert_slug((string) ($row['slug'] ?? ''));
        $code = new AccommodationTypeCode($row['code'] ?? null);
        $descriptions = AccommodationTypeDescriptions::from_raw($row['description'] ?? null, $row['short_description'] ?? null);
        $timestamps = (new UtcTimestamps())->stamp((string) ($row['created_at'] ?? ''), (string) ($row['updated_at'] ?? ''));
        return array('id' => new EntityId($id_value), 'property_id' => new EntityId($property_id), 'name' => $name, 'slug' => $slug, 'code' => $code, 'descriptions' => $descriptions, 'occupancy' => self::occupancy_from_row($row), 'size_sqm' => self::size_sqm_from_row($row), 'bed_configurations' => self::bed_configurations_from_row($row), 'amenity_assignments' => new AmenityAssignments((array) ($row['amenity_assignments'] ?? array())), 'photos' => self::photos_from_row($row), 'buffer_nights_window' => new BufferNightsWindow((int) ($row['buffer_nights_before'] ?? 0), (int) ($row['buffer_nights_after'] ?? 0)), 'sort_order' => AccommodationTypeValidation::assert_sort_order((int) ($row['sort_order'] ?? 0)), 'status' => AccommodationTypeValidation::assert_status((string) ($row['status'] ?? 'active')), 'timestamps' => $timestamps);
    }
    /**
     * Validate id and property_id columns.
     *
     * @param array<string, mixed> $row Database row.
     *
     * @return array{0: int, 1: int}
     *
     * @throws AccommodationTypeException When invalid.
     */
    private static function assert_row_entity_ids(array $row): array
    {
        $id_value = isset($row['id']) ? (int) $row['id'] : 0;
        if ($id_value < 1) {
            throw new AccommodationTypeException('Cannot reconstitute accommodation type without a valid id.', 'ameliastay_accommodation_type_invalid_field', 422, array('field' => 'id'));
        }
        $property_id = isset($row['property_id']) ? (int) $row['property_id'] : 0;
        if ($property_id < 1) {
            throw new AccommodationTypeException('Cannot reconstitute accommodation type without a valid property_id.', 'ameliastay_accommodation_type_invalid_field', 422, array('field' => 'property_id'));
        }
        return array($id_value, $property_id);
    }
    /**
     * Build occupancy from row scalars.
     *
     * @param array<string, mixed> $row Database row.
     */
    private static function occupancy_from_row(array $row): Occupancy
    {
        return new Occupancy((int) ($row['base_occupancy'] ?? 0), (int) ($row['max_occupancy'] ?? 0), (int) ($row['max_adults'] ?? 0), (int) ($row['max_children'] ?? 0));
    }
    /**
     * Normalize size_sqm column.
     *
     * @param array<string, mixed> $row Database row.
     *
     * @return string|null
     */
    private static function size_sqm_from_row(array $row): ?string
    {
        $size_raw = $row['size_sqm'] ?? null;
        if (null === $size_raw || '' === $size_raw) {
            return null;
        }
        return AccommodationTypeValidation::normalize_size_sqm($size_raw);
    }
    /**
     * Bed configurations from JSON column.
     *
     * @param array<string, mixed> $row Database row.
     */
    private static function bed_configurations_from_row(array $row): BedConfigurations
    {
        $beds_raw = self::decode_json_column($row['bed_configurations'] ?? '[]');
        return new BedConfigurations(null === $beds_raw ? array() : $beds_raw);
    }
    /**
     * Photos from JSON column.
     *
     * @param array<string, mixed> $row Database row.
     */
    private static function photos_from_row(array $row): Photos
    {
        $decoded = self::decode_json_column($row['photos'] ?? null);
        return new Photos(null === $decoded ? null : $decoded);
    }
    /**
     * Decode JSON column value to array or null.
     *
     * @param mixed $value Raw DB value.
     *
     * @return array<string,mixed>|list<mixed>|null
     */
    private static function decode_json_column($value): ?array
    {
        if (null === $value || '' === $value) {
            return null;
        }
        if (\is_array($value)) {
            return $value;
        }
        if (!\is_string($value)) {
            return null;
        }
        $decoded = \json_decode($value, \true);
        return \is_array($decoded) ? $decoded : null;
    }
}
