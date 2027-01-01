<?php

/**
 * Plans one pricing editor command.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\RatePlan\Port;

defined( 'ABSPATH' ) || exit;

/**
 * A pure planner: the same sources and command give the same rates, restrictions and skipped overrides,
 * for the preview and again inside the commit lock.
 */
interface PricingEditPlannerInterface
{
    /**
     * Plan the writes of one command.
     *
     * @param array<string, mixed> $snapshot Sources.
     * @param array<string, mixed> $command  Normalized command.
     * @param string               $today    Property-local today.
     * @return array<string, mixed> `rates`, `restrictions`, `skipped`, `calculation` and optionally `selected_cells` and `selected_dates`.
     */
    public function plan(array $snapshot, array $command, string $today): array;
}
