<?php

/**
 * AI apply executor port.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\AiSetup\Port;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\AiSetup\ValueObject\AiOperationResult;
/**
 * Executes one operation of an apply plan against this site, on top of the plugin's own services.
 * The runner (ordering, `$ref` resolution, reporting) stays testable with a fake.
 */
interface AiApplyExecutorInterface
{
    /**
     * Start a run: forget what an earlier run in this request left behind (the property it
     * created), so no operation attaches to a property another run made.
     */
    public function begin_run(): void;
    /**
     * The run was rolled back: drop whatever it left outside the transaction (cached values of
     * rows that are no longer there), so nothing reads what was never committed.
     */
    public function discard_run(): void;
    /**
     * Whether the executor knows this entity at all.
     *
     * @param string $entity Entity, e.g. property or rate_plan.
     */
    public function knows(string $entity): bool;
    /**
     * Whether this entity / op pair is one the executor applies.
     *
     * @param string $entity Entity, e.g. property or rate_plan.
     * @param string $op     create, update or toggle.
     */
    public function supports(string $entity, string $op): bool;
    /**
     * Apply one operation.
     *
     * @param string              $entity  Entity.
     * @param string              $op      create, update or toggle.
     * @param array<string,mixed> $payload Already resolved: no `$ref` placeholders left.
     *
     * @throws \Throwable When the operation could not be applied; the message is reported.
     */
    public function execute(string $entity, string $op, array $payload): AiOperationResult;
    /**
     * Whether the site already has a (non-deleted) property: one setup per site.
     */
    public function has_property(): bool;
}
