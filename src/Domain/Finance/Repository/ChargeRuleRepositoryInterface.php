<?php

/**
 * Tax rule persistence contract.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Finance\Repository;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Finance\Entity\ChargeRule;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
/**
 * Property-scoped tax rules ordered by `sort_order` ascending.
 */
interface ChargeRuleRepositoryInterface
{
    /**
     * List rules for a property.
     *
     * @param EntityId $property_id Property scope.
     * @param bool     $active_only When true, only active rules.
     *
     * @return list<ChargeRule>
     */
    public function find_by_property(EntityId $property_id, bool $active_only = \true): array;
    /**
     * Find a rule by id scoped to property.
     *
     * @param EntityId $property_id Property scope.
     * @param EntityId $id          Rule id.
     */
    public function find_by_id(EntityId $property_id, EntityId $id): ?ChargeRule;
    /**
     * Insert or update a rule.
     *
     * @param ChargeRule $rule Rule aggregate.
     */
    public function save(ChargeRule $rule): ChargeRule;
    /**
     * Delete a rule.
     *
     * @param EntityId $property_id Property scope.
     * @param EntityId $id          Rule id.
     */
    public function delete(EntityId $property_id, EntityId $id): void;
    /**
     * Bulk update sort_order to match the given id list.
     *
     * @param EntityId $property_id Property scope.
     * @param array    $ordered_ids Rule ids in desired order.
     */
    public function reorder(EntityId $property_id, array $ordered_ids): void;
}
