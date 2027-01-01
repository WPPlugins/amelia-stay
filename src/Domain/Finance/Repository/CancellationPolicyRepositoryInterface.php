<?php

/**
 * Cancellation policy persistence port.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Finance\Repository;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\FinanceException;
use AmeliaStay\Domain\Finance\Entity\CancellationPolicy;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
/**
 * CRUD for cancellation (booking) policies, nested rules and the per-property default.
 */
interface CancellationPolicyRepositoryInterface
{
    /**
     * Lock the property for policy changes. Requires an active transaction.
     *
     * @param EntityId $property_id Property scope.
     */
    public function lock_property(EntityId $property_id): void;
    /**
     * Read the latest committed default under the property lock.
     *
     * @param EntityId $property_id Property scope.
     */
    public function find_default_for_update(EntityId $property_id): ?CancellationPolicy;
    /**
     * Create a policy and make it default only when no default exists, atomically.
     *
     * @param CancellationPolicy $policy Unsaved policy.
     */
    public function create_with_default(CancellationPolicy $policy): CancellationPolicy;
    /**
     * Find by id scoped to property.
     *
     * @param EntityId $property_id Property scope.
     * @param EntityId $id          Policy id.
     */
    public function find_by_id(EntityId $property_id, EntityId $id): ?CancellationPolicy;
    /**
     * All policies for a property: default first, then by name; rules sorted DESC by days.
     *
     * @param EntityId $property_id Property scope.
     *
     * @return array<int, CancellationPolicy>
     */
    public function find_by_property(EntityId $property_id): array;
    /**
     * The property's default booking policy, or null when the invariant is broken.
     *
     * @param EntityId $property_id Property scope.
     */
    public function find_default(EntityId $property_id): ?CancellationPolicy;
    /**
     * Whether a default or active-rate-plan policy requires a payment at booking.
     *
     * @param EntityId $property_id Property scope.
     */
    public function has_policy_in_use_with_deposit(EntityId $property_id): bool;
    /**
     * Make the policy the property's only default.
     *
     * @param EntityId $property_id Property scope.
     * @param EntityId $policy_id   Policy id.
     *
     * @throws FinanceException When the policy is not found in the property.
     */
    public function set_default(EntityId $property_id, EntityId $policy_id): void;
    /**
     * Non-deleted properties that currently have no default policy.
     *
     * @return list<int>
     */
    public function property_ids_without_default(): array;
    /**
     * Persist create or full replace of rules. Never changes the default flag.
     *
     * @param CancellationPolicy $policy Policy aggregate.
     *
     * @throws FinanceException On persistence failure.
     */
    public function save(CancellationPolicy $policy): CancellationPolicy;
    /**
     * Delete policy row and rules.
     *
     * @param EntityId $property_id Property scope.
     * @param EntityId $id          Policy id.
     *
     * @throws FinanceException When policy is referenced by a rate plan.
     */
    public function delete(EntityId $property_id, EntityId $id): void;
    /**
     * Whether any non-deleted rate plan references the policy.
     *
     * @param EntityId $property_id Property scope.
     * @param EntityId $policy_id   Policy id.
     */
    public function is_referenced_by_rate_plan(EntityId $property_id, EntityId $policy_id): bool;
}
