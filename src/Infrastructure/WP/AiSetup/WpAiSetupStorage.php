<?php

/**
 * AI setup storage in WordPress options and transients.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\AiSetup;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\AiSetup\Port\AiSetupStorageInterface;
/**
 * AI setup state in its own, non-autoloaded option `ameliastay_ai`; confirmed apply plans in
 * transients (large and short-lived).
 *
 * The state holds the installation token and plan signing secret, so it deliberately lives outside
 * `ameliastay_settings`: no settings read, write or export path can leak it to the browser.
 */
final class WpAiSetupStorage implements AiSetupStorageInterface
{
    public const OPTION = 'ameliastay_ai';
    private const PLAN_TRANSIENT_PREFIX = 'ameliastay_ai_plan_';
    private const MIN_PLAN_TTL_SECONDS = 60;
    /**
     * {@inheritDoc}
     *
     * @return array<string,mixed>
     */
    public function load_state(): array
    {
        $state = \get_option(self::OPTION, array());
        return \is_array($state) ? $state : array();
    }
    /**
     * {@inheritDoc}
     *
     * @param array<string,mixed> $state State.
     */
    public function save_state(array $state): void
    {
        \update_option(self::OPTION, $state, \false);
    }
    /**
     * {@inheritDoc}
     *
     * @param string              $plan_id     Plan id.
     * @param array<string,mixed> $record      Record.
     * @param int                 $ttl_seconds Lifetime.
     */
    public function store_plan(string $plan_id, array $record, int $ttl_seconds): void
    {
        \set_transient(self::transient_key($plan_id), $record, max(self::MIN_PLAN_TTL_SECONDS, $ttl_seconds));
    }
    /**
     * {@inheritDoc}
     *
     * @param string $plan_id Plan id.
     *
     * @return array<string,mixed>|null
     */
    public function get_plan(string $plan_id): ?array
    {
        $record = \get_transient(self::transient_key($plan_id));
        return \is_array($record) ? $record : null;
    }
    /**
     * {@inheritDoc}
     *
     * @param string $plan_id Plan id.
     */
    public function delete_plan(string $plan_id): void
    {
        \delete_transient(self::transient_key($plan_id));
    }
    /**
     * Transient key for a plan id (fixed length, whatever the id looks like).
     *
     * @param string $plan_id Plan id.
     */
    private static function transient_key(string $plan_id): string
    {
        return self::PLAN_TRANSIENT_PREFIX . md5($plan_id);
    }
}
