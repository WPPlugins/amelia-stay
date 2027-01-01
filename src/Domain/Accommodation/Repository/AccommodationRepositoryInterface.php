<?php

/**
 * Accommodation persistence contract.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Accommodation\Repository;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Accommodation\Entity\Accommodation;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
/**
 * Repository for Accommodation aggregate.
 */
interface AccommodationRepositoryInterface
{
    /**
     * Find by primary key when property and accommodation type are not deleted.
     *
     * @param EntityId $id         Accommodation id.
     * @param bool     $for_update Lock the row inside the running transaction, then read it. A lock
     *                             that fails throws instead of reading as a missing room.
     *
     * @return Accommodation|null
     */
    public function find_by_id(EntityId $id, bool $for_update = \false): ?Accommodation;
    /**
     * List accommodations for an accommodation type (excludes deleted accommodations, property, accommodation type).
     *
     * @param EntityId                 $accommodation_type_id Accommodation type id.
     * @param AccommodationQueryFilter $filter       Query options.
     *
     * @return AccommodationCollection
     */
    public function find_by_accommodation_type(EntityId $accommodation_type_id, \AmeliaStay\Domain\Accommodation\Repository\AccommodationQueryFilter $filter): \AmeliaStay\Domain\Accommodation\Repository\AccommodationCollection;
    /**
     * List accommodations for a property (excludes deleted accommodations, deleted property).
     *
     * @param EntityId                 $property_id Property id.
     * @param AccommodationQueryFilter $filter      Query options.
     *
     * @return AccommodationCollection
     */
    public function find_by_property(EntityId $property_id, \AmeliaStay\Domain\Accommodation\Repository\AccommodationQueryFilter $filter): \AmeliaStay\Domain\Accommodation\Repository\AccommodationCollection;
    /**
     * Insert or update.
     *
     * @param Accommodation $accommodation Aggregate root.
     *
     * @return void
     */
    public function save(Accommodation $accommodation): void;
    /**
     * Soft-delete (status = deleted).
     *
     * @param EntityId $property_id Property that owns the accommodation (scopes the mutation).
     * @param EntityId $id          Accommodation id.
     *
     * @return void
     */
    public function soft_delete(EntityId $property_id, EntityId $id): void;
    /**
     * Whether accommodation number exists for property among non-deleted rows.
     *
     * @param EntityId      $property_id Property id.
     * @param string        $accommodation_number Accommodation number.
     * @param EntityId|null $exclude_id  Optional id to exclude (updates).
     *
     * @return bool
     */
    public function exists_by_accommodation_number(EntityId $property_id, string $accommodation_number, ?EntityId $exclude_id = null): bool;
    /**
     * Count accommodations for an accommodation type. When status is null, counts all non-deleted.
     *
     * @param EntityId    $accommodation_type_id Accommodation type id.
     * @param string|null $status       active|inactive or null for any non-deleted.
     *
     * @return int
     */
    public function count_by_accommodation_type(EntityId $accommodation_type_id, ?string $status = null): int;
    /**
     * Count accommodations for a property. When status is null, counts all non-deleted.
     *
     * @param EntityId    $property_id Property id.
     * @param string|null $status      active|inactive or null for any non-deleted.
     *
     * @return int
     */
    public function count_by_property(EntityId $property_id, ?string $status = null): int;
    /**
     * Batch insert validated accommodations in one transaction.
     *
     * @param array<int, Accommodation> $accommodations Accommodation entities (no ids).
     *
     * @return void
     */
    public function bulk_create(array $accommodations): void;
}
