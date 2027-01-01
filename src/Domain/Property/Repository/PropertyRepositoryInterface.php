<?php

/**
 * Property persistence contract.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Property\Repository;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Property\Entity\Property;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
/**
 * Repository for Property aggregate.
 */
interface PropertyRepositoryInterface
{
    /**
     * Find by primary key (excludes soft-deleted rows).
     *
     * @param EntityId $id Identifier.
     */
    public function find_by_id(EntityId $id): ?Property;
    /**
     * List properties matching filter (excludes soft-deleted by default).
     *
     * @param PropertyQueryFilter $filter Filter DTO.
     */
    public function find_all(\AmeliaStay\Domain\Property\Repository\PropertyQueryFilter $filter): \AmeliaStay\Domain\Property\Repository\PropertyCollection;
    /**
     * Insert or update.
     *
     * @param Property $property Aggregate root.
     */
    public function save(Property $property): void;
    /**
     * Soft-delete (status = deleted).
     *
     * @param EntityId $id Identifier.
     */
    public function soft_delete(EntityId $id): void;
    /**
     * Whether slug exists (among non-deleted rows).
     *
     * @param string        $slug       Slug to check.
     * @param EntityId|null $exclude_id Optional id to exclude (updates).
     */
    public function exists_by_slug(string $slug, ?EntityId $exclude_id = null): bool;
    /**
     * Count non-deleted properties.
     */
    public function count(): int;
}
