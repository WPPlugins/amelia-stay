<?php

/**
 * MCP Resource Ability: `ameliastay/resource-conventions`.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Abilities\Resource;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\WP\Abilities\AbilityCategoryRegistrar;
use AmeliaStay\Infrastructure\WP\Abilities\Support\AbstractAbility;
use AmeliaStay\Infrastructure\WP\Access\Capabilities;
/**
 * Exposes Amelia Stay hospitality domain rules and MCP conventions at `ameliastay://conventions`.
 */
final class ConventionsResourceAbility extends AbstractAbility
{
    /**
     * Canonical MCP resource URI.
     */
    public const URI = 'ameliastay://conventions';
    /**
     * {@inheritDoc}
     */
    public function id(): string
    {
        return 'ameliastay/resource-conventions';
    }
    /**
     * {@inheritDoc}
     */
    public function mcp_type(): string
    {
        return self::MCP_TYPE_RESOURCE;
    }
    /**
     * {@inheritDoc}
     */
    protected function label(): string
    {
        return \__('Amelia Stay Domain Conventions', 'amelia-stay');
    }
    /**
     * {@inheritDoc}
     */
    protected function description(): string
    {
        return \__('Reference document for date intervals, timezones, integer minor-unit money fields, restrictions, and safe booking mutation rules.', 'amelia-stay');
    }
    /**
     * {@inheritDoc}
     */
    protected function category(): string
    {
        return AbilityCategoryRegistrar::PORTFOLIO;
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
        return array(Capabilities::VIEW_REPORTS, Capabilities::MANAGE_BOOKINGS, Capabilities::MANAGE_PROPERTIES);
    }
    /**
     * {@inheritDoc}
     */
    protected function extra_mcp_meta(): array
    {
        return array('uri' => self::URI, 'mimeType' => 'text/markdown', 'annotations' => array('audience' => array('assistant'), 'priority' => 0.9));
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
        unset($input);
        $markdown = '# Amelia Stay — AI & MCP Domain Conventions

1. **Contiguous Night Intervals `[check_in, check_out)`**
   - `check_in` is inclusive (first night stayed) and `check_out` is exclusive (departure morning).
   - A reservation is available only when **every single night** in `[check_in, check_out)` is open.

2. **Property Scope & Timezones**
   - Transactional entities (bookings, rooms, rates, restrictions) belong to a `property_id`.
   - When only one active property exists, `property_id` may be omitted; on multi-property portfolios, pass `property_id` explicitly.
   - Dates (`YYYY-MM-DD`) are interpreted in the property\'s local IANA timezone.

3. **Monetary Amounts (`amount_cents`)**
   - Inputs always accept integer minor units (`*_cents`, e.g., `15000` for `$150.00`).
   - Outputs include `{ amount_cents, currency, formatted }` so you never have to guess decimal precision.

4. **Length-of-Stay & Arrival/Departure Restrictions**
   - `min_stay` / `max_stay` are **arrival-date-based**: a guest checking in on an unrestricted night may stay through restricted nights.
   - `cta` (Closed to Arrival) blocks check-in on that date; `ctd` (Closed to Departure) blocks check-out on that date.
   - `stop_sell` closes a specific `accommodation_type_id` + `rate_plan_id` pair.

5. **Portfolio-Scoped Guests**
   - Guest profiles are shared across all properties (`amst_guests` has no `property_id`). Email addresses are unique portfolio-wide.

6. **Safe Mutation Workflow**
   - Before `ameliastay-create-booking`, run `ameliastay-preview-booking-quote` and confirm dates, room type, rate plan, and total with the user.
   - Before `ameliastay-cancel-booking` or `ameliastay-mark-booking-no-show`, run `ameliastay-preview-booking-settlement` and pass `expected_*_cents` when committing.';
        return array(array('uri' => self::URI, 'mimeType' => 'text/markdown', 'text' => $markdown));
    }
}
