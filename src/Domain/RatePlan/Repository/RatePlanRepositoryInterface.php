<?php

/**
 * Rate plan persistence contract.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\RatePlan\Repository;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\RatePlan\Entity\RatePlan;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
/**
 * Repository for RatePlan aggregate.
 */
interface RatePlanRepositoryInterface
{
    /**
     * Find by primary key for a non-deleted property and non-deleted rate plan.
     *
     * @param EntityId $id Rate plan id.
     *
     * @return RatePlan|null
     */
    public function find_by_id(EntityId $id): ?RatePlan;
    /**
     * List rate plans for a property (excludes deleted rows).
     *
     * @param EntityId            $property_id Property id.
     * @param RatePlanQueryFilter $filter      Query options.
     *
     * @return RatePlanCollection
     */
    public function find_by_property(EntityId $property_id, \AmeliaStay\Domain\RatePlan\Repository\RatePlanQueryFilter $filter): \AmeliaStay\Domain\RatePlan\Repository\RatePlanCollection;
    /**
     * List rate plans that reference a parent plan (derived plans), scoped to a property.
     *
     * @param EntityId $property_id         Property id.
     * @param EntityId $parent_rate_plan_id Parent rate plan id.
     *
     * @return RatePlanCollection
     */
    public function find_by_parent_for_property(EntityId $property_id, EntityId $parent_rate_plan_id): \AmeliaStay\Domain\RatePlan\Repository\RatePlanCollection;
    /**
     * Insert or update.
     *
     * @param RatePlan $rate_plan Aggregate root.
     *
     * @return void
     */
    public function save(RatePlan $rate_plan): void;
    /**
     * Soft-delete (status = deleted).
     *
     * @param EntityId $id          Rate plan id.
     * @param EntityId $property_id Property id.
     *
     * @return void
     */
    public function soft_delete(EntityId $id, EntityId $property_id): void;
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
}
