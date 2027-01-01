<?php

/**
 * MCP Prompt Ability: `ameliastay/prompt-guided-reservation`.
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
 * Guides an AI assistant through safe phone/walk-in reservation lookup, quote preview, and confirmation.
 */
final class GuidedReservationPromptAbility extends AbstractAbility
{
    /**
     * {@inheritDoc}
     */
    public function id(): string
    {
        return 'ameliastay/prompt-guided-reservation';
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
        return \__('Guided Phone / Walk-In Reservation', 'amelia-stay');
    }
    /**
     * {@inheritDoc}
     */
    protected function description(): string
    {
        return \__('Step-by-step assistant workflow to search availability, preview itemized quote totals, match or create the guest, and confirm before booking.', 'amelia-stay');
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
        return array(Capabilities::MANAGE_BOOKINGS);
    }
    /**
     * {@inheritDoc}
     */
    protected function input_schema(): array
    {
        return self::object_input_schema(array('check_in' => array('type' => 'string', 'description' => \__('Desired arrival date (YYYY-MM-DD).', 'amelia-stay')), 'check_out' => array('type' => 'string', 'description' => \__('Desired departure date (YYYY-MM-DD).', 'amelia-stay')), 'guests' => array('type' => 'string', 'description' => \__('Party summary (for example "2 adults, 1 child").', 'amelia-stay'))));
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
        $check_in = AbilityInputReader::optional_string($input, 'check_in') ?? '(ask user)';
        $check_out = AbilityInputReader::optional_string($input, 'check_out') ?? '(ask user)';
        $guests = AbilityInputReader::optional_string($input, 'guests') ?? '2 adults';
        $prompt = \sprintf("Help staff create a manual/phone reservation for check_in=%s, check_out=%s, party=%s.\n\n" . "Follow this strict hospitality safety flow (use the direct `ameliastay-*` tool on `ameliastay-mcp-server`, or `mcp-adapter-execute-ability` with the `ameliastay/*` ability name on `mcp-adapter-default-server`):\n" . "1. Run `ameliastay-search-stays` (`ameliastay/search-stays`) to check open room types, restrictions, and rate plans for `[check_in, check_out)`.\n" . "2. Once the staff selects a room type and rate plan (or custom nightly rate), run `ameliastay-preview-booking-quote` (`ameliastay/preview-booking-quote`) to show the exact subtotal, taxes, fees, deposit, and cancellation policy BEFORE asking to finalize.\n" . "3. Search existing portfolio guests with `ameliastay-list-guests` (`ameliastay/list-guests`) by email or name so duplicate guest profiles are avoided.\n" . '4. Present a clear confirmation summary (Property, Room Type, Dates, Nights, Guest Name & Email, Total, Deposit) and wait for explicit staff approval before running `ameliastay-create-booking` (`ameliastay/create-booking`).', $check_in, $check_out, $guests);
        return array('description' => $this->description(), 'messages' => array(array('role' => 'user', 'content' => array('type' => 'text', 'text' => $prompt))));
    }
}
