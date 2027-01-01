<?php

/**
 * AI setup storage port.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\AiSetup\Port;

defined( 'ABSPATH' ) || exit;

/**
 * Server-side state of the AI setup (installation id, consent, credential, pending challenge)
 * and the confirmed apply plans waiting to be applied.
 */
interface AiSetupStorageInterface
{
    /**
     * Load the whole AI setup state.
     *
     * @return array<string,mixed>
     */
    public function load_state(): array;
    /**
     * Persist the whole AI setup state.
     *
     * @param array<string,mixed> $state State.
     */
    public function save_state(array $state): void;
    /**
     * Keep a confirmed plan record.
     *
     * @param string              $plan_id     Plan id.
     * @param array<string,mixed> $record      Record.
     * @param int                 $ttl_seconds Lifetime.
     */
    public function store_plan(string $plan_id, array $record, int $ttl_seconds): void;
    /**
     * A confirmed plan record, or null when unknown or expired.
     *
     * @param string $plan_id Plan id.
     *
     * @return array<string,mixed>|null
     */
    public function get_plan(string $plan_id): ?array;
    /**
     * Forget a confirmed plan record (nothing happens when there is none).
     *
     * @param string $plan_id Plan id.
     */
    public function delete_plan(string $plan_id): void;
}
