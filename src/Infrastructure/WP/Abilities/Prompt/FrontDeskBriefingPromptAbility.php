<?php

/**
 * MCP Prompt Ability: `ameliastay/prompt-front-desk-briefing`.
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
 * Generates a structured morning front-desk briefing workflow prompt.
 */
final class FrontDeskBriefingPromptAbility extends AbstractAbility
{
    /**
     * {@inheritDoc}
     */
    public function id(): string
    {
        return 'ameliastay/prompt-front-desk-briefing';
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
        return \__('Front Desk Daily Briefing', 'amelia-stay');
    }
    /**
     * {@inheritDoc}
     */
    protected function description(): string
    {
        return \__('Prepares a daily operations briefing covering arrivals, departures, in-house occupancy, unassigned rooms, and tentative holds.', 'amelia-stay');
    }
    /**
     * {@inheritDoc}
     */
    protected function category(): string
    {
        return AbilityCategoryRegistrar::BOOKINGS;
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
        return array(Capabilities::VIEW_REPORTS, Capabilities::MANAGE_BOOKINGS);
    }
    /**
     * {@inheritDoc}
     */
    protected function input_schema(): array
    {
        return self::object_input_schema(array('property_id' => array('type' => 'string', 'description' => \__('Optional property ID to brief (omit when only one property is active).', 'amelia-stay')), 'date' => array('type' => 'string', 'description' => \__('Optional target date in YYYY-MM-DD (defaults to today in property timezone).', 'amelia-stay'))));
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
        $property_hint = AbilityInputReader::optional_string($input, 'property_id');
        $date_hint = AbilityInputReader::optional_string($input, 'date');
        $scope_clause = null !== $property_hint ? \sprintf('for property_id=%s', $property_hint) : 'for the active property (call `ameliastay-list-properties` or execute `ameliastay/list-properties` via `mcp-adapter-execute-ability` first if multiple properties exist)';
        $date_clause = null !== $date_hint ? \sprintf('on date %s', $date_hint) : 'for today in the property local timezone';
        $prompt = \sprintf("Prepare a concise Front Desk Daily Briefing %s %s.\n\n" . "Follow these steps (use the direct `ameliastay-*` tool on `ameliastay-mcp-server`, or `mcp-adapter-execute-ability` with the `ameliastay/*` ability name on `mcp-adapter-default-server`):\n" . "1. Run `ameliastay-get-property-overview` (`ameliastay/get-property-overview`) with `property_id` (when provided) to inspect the property timezone, currency, and current operational snapshot.\n" . "2. Run `ameliastay-list-bookings` (`ameliastay/list-bookings`) twice with `property_id` (when provided): once for arrivals (`date_type` = \"check_in\", `date_from` = target date, `date_to` = target date) and once for departures (`date_type` = \"check_out\", `date_from` = target date, `date_to` = target date).\n" . "3. Highlight:\n" . "   - Occupancy snapshot (active rooms, in-house guests, rooms out of service).\n" . "   - Arrivals for the target date, flagging any booking without an assigned physical room (`accommodation_id` is null) or unpaid balance.\n" . "   - Departures for the target date and any tentative holds expiring soon.\n" . '%s' . 'Do not perform check-ins, room assignments, or cancellations unless explicitly instructed.', $scope_clause, $date_clause, \AmeliaStay\Infrastructure\WP\Abilities\Prompt\PromptExtraSteps::text($this->id()));
        return array('description' => $this->description(), 'messages' => array(array('role' => 'user', 'content' => array('type' => 'text', 'text' => $prompt))));
    }
}
