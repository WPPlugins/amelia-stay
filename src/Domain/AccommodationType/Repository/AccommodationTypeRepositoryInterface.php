<?php

/**
 * Accommodation type persistence contract.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\AccommodationType\Repository;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\AccommodationType\Entity\AccommodationType;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
/**
 * Repository for AccommodationType aggregate.
 */
interface AccommodationTypeRepositoryInterface
{
    /**
     * Find by primary key for a non-deleted property and non-deleted accommodation type.
     *
     * @param EntityId $property_id Property id.
     * @param EntityId $id          Accommodation type id.
     *
     * @return AccommodationType|null
     */
    public function find_by_id(EntityId $property_id, EntityId $id): ?AccommodationType;
    /**
     * List accommodation types for a property (excludes deleted rows).
     *
     * @param EntityId                     $property_id Property id.
     * @param AccommodationTypeQueryFilter $filter      Query options.
     *
     * @return AccommodationTypeCollection
     */
    public function find_by_property(EntityId $property_id, \AmeliaStay\Domain\AccommodationType\Repository\AccommodationTypeQueryFilter $filter): \AmeliaStay\Domain\AccommodationType\Repository\AccommodationTypeCollection;
    /**
     * Insert or update.
     *
     * @param AccommodationType $accommodation_type Aggregate root.
     *
     * @return void
     */
    public function save(AccommodationType $accommodation_type): void;
    /**
     * Soft-delete by stamping deleted_at.
     *
     * @param EntityId $property_id Property id.
     * @param EntityId $id          Accommodation type id.
     *
     * @return void
     */
    public function soft_delete(EntityId $property_id, EntityId $id): void;
    /**
     * Whether slug exists for property (among non-deleted rows).
     *
     * @param EntityId      $property_id Property id.
     * @param string        $slug        Slug to check.
     * @param EntityId|null $exclude_id  Optional id to exclude (updates).
     *
     * @return bool
     */
    public function exists_by_slug(EntityId $property_id, string $slug, ?EntityId $exclude_id = null): bool;
    /**
     * Count non-deleted accommodation types for property.
     *
     * @param EntityId                          $property_id Property id.
     * @param AccommodationTypeQueryFilter|null $filter      Optional list filters.
     *
     * @return int
     */
    public function count_by_property(EntityId $property_id, ?\AmeliaStay\Domain\AccommodationType\Repository\AccommodationTypeQueryFilter $filter = null): int;
    /**
     * Count non-deleted accommodation units for property accommodation types matching filters.
     *
     * @param EntityId                          $property_id Property id.
     * @param AccommodationTypeQueryFilter|null $filter      Optional list filters.
     *
     * @return int
     */
    public function count_units_by_property(EntityId $property_id, ?\AmeliaStay\Domain\AccommodationType\Repository\AccommodationTypeQueryFilter $filter = null): int;
    /**
     * Bulk update sort_order to match ordered ids (0-based index).
     *
     * @param EntityId $property_id Property id.
     * @param int[]    $ordered_ids Ordered accommodation type ids.
     *
     * @return void
     */
    public function reorder(EntityId $property_id, array $ordered_ids): void;
}
