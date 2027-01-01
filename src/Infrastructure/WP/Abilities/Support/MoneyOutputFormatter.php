<?php

/**
 * Standardized money payload formatter for abilities and MCP tools.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Abilities\Support;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Shared\Service\PriceFormatter;
use AmeliaStay\Infrastructure\WP\Options\PluginSettings;
/**
 * Formats integer cents together with ISO currency and human-readable display string
 * so AI clients never confuse minor units (cents) with major currency units.
 */
final class MoneyOutputFormatter
{
    /**
     * Format an integer minor-unit amount for ability output.
     *
     * @param int    $amount_cents Signed amount in minor units (cents).
     * @param string $currency     Three-letter ISO 4217 currency code.
     *
     * @return array{amount_cents: int, currency: string, formatted: string}
     */
    public static function format(int $amount_cents, string $currency): array
    {
        $iso = \strtoupper(\trim($currency));
        $format = PluginSettings::load()->price_format();
        return array('amount_cents' => $amount_cents, 'currency' => $iso, 'formatted' => PriceFormatter::format($amount_cents, $iso, $format));
    }
    /**
     * Reusable JSON Schema fragment for formatted money objects.
     *
     * @param string $description Field description.
     *
     * @return array<string, mixed>
     */
    public static function schema(string $description): array
    {
        return array('type' => 'object', 'description' => $description, 'properties' => array('amount_cents' => array('type' => 'integer', 'description' => \__('Amount in smallest currency unit (cents).', 'amelia-stay')), 'currency' => array('type' => 'string', 'description' => \__('Three-letter ISO 4217 currency code.', 'amelia-stay')), 'formatted' => array('type' => 'string', 'description' => \__('Human-readable formatted amount.', 'amelia-stay'))));
    }
}
