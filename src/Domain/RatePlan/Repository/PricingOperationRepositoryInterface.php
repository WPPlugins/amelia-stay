<?php

/**
 * Pricing transaction coordination and durable receipts.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\RatePlan\Repository;

defined( 'ABSPATH' ) || exit;

/**
 * One row per operation; its retry result answers a repeated request.
 */
interface PricingOperationRepositoryInterface
{
    /**
     * Serialize property pricing writers before any source reads.
     *
     * @param int $property_id Property scope.
     */
    public function lock(int $property_id): void;
    /**
     * Find a committed operation receipt.
     *
     * @param int    $property_id Property scope.
     * @param string $operation_id Request identity.
     * @return array<string, mixed>|null
     */
    public function receipt(int $property_id, string $operation_id): ?array;
    /**
     * Save the operation and its retry result in the caller transaction.
     *
     * An operation without a request identity gets a generated one.
     *
     * @param array<string, mixed> $operation    Operation metadata and result.
     * @param int                  $change_count Number of recorded changes.
     * @return int Row id of the operation.
     */
    public function append(array $operation, int $change_count): int;
}
