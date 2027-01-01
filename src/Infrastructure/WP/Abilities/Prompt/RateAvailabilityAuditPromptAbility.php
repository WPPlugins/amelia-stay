<?php

/**
 * MCP Prompt Ability: `ameliastay/prompt-rate-availability-audit`.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Abilities\Prompt;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\WP\Abilities\AbilityCategoryRegistrar;
use AmeliaStay\Infrastructure\WP\Abilities\Support\AbilityInputReader;
use AmeliaStay\Infrastructure\WP\Abilities\Support\AbstractAbility;
use AmeliaStay\Infrastructure\WP\Access\Capabilities;
/**
 * Audits nightly rates, cost floors, stop-sells, and unpriced dates over a upcoming window.
 */
final class RateAvailabilityAuditPromptAbility extends AbstractAbility
{
    /**
     * {@inheritDoc}
     */
    public function id(): string
    {
        return 'ameliastay/prompt-rate-availability-audit';
    }
    /**
     * {@inheritDoc}
     */
    public function mcp_type(): string
    {
        return self::MCP_TYPE_PROMPT;
    }
    /**
     * {@inheritDoc}
     */
    protected function label(): string
    {
        return \__('Rate & Availability Audit', 'amelia-stay');
    }
    /**
     * {@inheritDoc}
     */
    protected function description(): string
    {
        return \__('Audits an upcoming date range for missing base rates, stop-sell blocks, CTA/CTD anomalies, and high-occupancy compression nights.', 'amelia-stay');
    }
    /**
     * {@inheritDoc}
     */
    protected function category(): string
    {
        return AbilityCategoryRegistrar::AVAILABILITY;
    }
    /**
     * {@inheritDoc}
     */
    protected function annotations(): array
    {
        return array('readonly' => \true, 'destructive' => \false, 'idempotent' => \true);
    }
    /**
     * {@inheritDoc}
     */
    protected function required_capabilities(): array
    {
        return array(Capabilities::MANAGE_RATES, Capabilities::VIEW_REPORTS);
    }
    /**
     * {@inheritDoc}
     */
    protected function input_schema(): array
    {
        return self::object_input_schema(array('property_id' => array('type' => 'string', 'description' => \__('Optional property ID to audit.', 'amelia-stay')), 'from' => array('type' => 'string', 'description' => \__('Optional start date (YYYY-MM-DD).', 'amelia-stay')), 'to' => array('type' => 'string', 'description' => \__('Optional end date (YYYY-MM-DD, up to 90 days from start).', 'amelia-stay'))));
    }
    /**
     * Execute the ability with normalized input.
     *
     * @param array<string, mixed> $input Normalized input.
     *
     * @return mixed
     */
    protected function handle(array $input)
    {
        $property_id = AbilityInputReader::optional_string($input, 'property_id') ?? 'default active property';
        $from = AbilityInputReader::optional_string($input, 'from') ?? 'today';
        $to = AbilityInputReader::optional_string($input, 'to') ?? '+30 days';
        $prompt = \sprintf("Run a Rate & Availability Revenue Audit for property=%s over [%s, %s).\n\n" . "Steps (use the direct `ameliastay-*` tool on `ameliastay-mcp-server`, or `mcp-adapter-execute-ability` with the `ameliastay/*` ability name on `mcp-adapter-default-server`):\n" . "1. Run `ameliastay-list-rate-plans` (`ameliastay/list-rate-plans`). Then run `ameliastay-get-availability-calendar` (`ameliastay/get-availability-calendar`) for the requested window once per active public root rate plan (`is_derived` is false and `is_public` is true), passing that plan's `id` as `rate_plan_id`.\n" . "2. Identify any nights with:\n" . "   - Missing nightly base rates (`daily_statistics[*].base_nightly_rate` is null; when set, inspect `base_nightly_rate.amount_cents`) on active public root rate plans.\n" . "   - Unexpected arrival or departure closures in `dates[*]` (`closed_to_arrival`, `closed_to_departure`, `reason`).\n" . "   - High occupancy compression (`daily_statistics[*].rooms_left` <= 1) where rates have not been adjusted.\n" . "   - Derived rate plans whose `cost_floor.amount_cents` (when `cost_floor` is non-null) could clamp discounts.\n" . "3. Present findings grouped by severity. Ask for explicit confirmation before changing anything:\n" . "   - Restrictions: `ameliastay-update-restrictions` (`ameliastay/update-restrictions`).\n" . '%s', $property_id, $from, $to, \AmeliaStay\Infrastructure\WP\Abilities\Prompt\PromptExtraSteps::text($this->id()));
        return array('description' => $this->description(), 'messages' => array(array('role' => 'user', 'content' => array('type' => 'text', 'text' => $prompt))));
    }
}
