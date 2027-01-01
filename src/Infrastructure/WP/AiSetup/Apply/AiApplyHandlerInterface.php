<?php

/**
 * One entity's apply operations.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\AiSetup\Apply;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\AiSetup\ValueObject\AiOperationResult;
/**
 * Applies the operations of one apply-plan entity (property, rate_plan, …) through the plugin's
 * own services. The executor dispatches to it and checks its capability first.
 */
interface AiApplyHandlerInterface
{
    /**
     * Capability the current user needs for this entity.
     */
    public function capability(): string;
    /**
     * Whether the handler applies this operation (create, update).
     *
     * @param string $op Operation.
     */
    public function supports(string $op): bool;
    /**
     * Apply the operation.
     *
     * @param string              $op      Operation.
     * @param array<string,mixed> $payload Resolved payload.
     *
     * @throws \Throwable When the operation could not be applied.
     */
    public function execute(string $op, array $payload): AiOperationResult;
}
