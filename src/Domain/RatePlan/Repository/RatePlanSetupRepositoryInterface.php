<?php

/**
 * Durable initial-price setup records.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\RatePlan\Repository;

defined( 'ABSPATH' ) || exit;

/** Property-owned setup input survives browser and administrator changes. */
interface RatePlanSetupRepositoryInterface
{
    /**
     * Read a plan's setup.
     *
     * @param int $property_id Property scope.
     * @param int $plan_id Plan identifier.
     * @return array<string, mixed>|null
     */
    public function find(int $property_id, int $plan_id): ?array;
    /**
     * Persist inside the caller's pricing transaction.
     *
     * @param int                  $property_id Property scope.
     * @param int                  $plan_id Plan identifier.
     * @param array<string, mixed> $setup Validated state.
     */
    public function save(int $property_id, int $plan_id, array $setup): void;
    /**
     * List lightweight setup status for the property.
     *
     * @param int $property_id Property scope.
     * @return list<array<string, mixed>>
     */
    public function summaries(int $property_id): array;
}
