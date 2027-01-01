<?php

/**
 * Gutenberg dynamic block renderer for the Amelia Stay booking form.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Block\Booking;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\WP\Block\BookingTargetAttributeParser;
use AmeliaStay\Infrastructure\WP\Frontend\BookingShortcode;
/**
 * Renders the `ameliastay/booking` block using the existing server-rendered booking form shell.
 */
final class BookingBlock
{
    /**
     * @var BookingShortcode
     */
    private BookingShortcode $shortcode;
    /**
     * Block name.
     *
     * @var string
     */
    public const NAME = 'ameliastay/booking';
    /**
     * Custom block category slug.
     *
     * @var string
     */
    public const CATEGORY = 'ameliastay';
    /**
     * Constructor.
     *
     * @param BookingShortcode $shortcode Shortcode renderer.
     */
    public function __construct(BookingShortcode $shortcode)
    {
        $this->shortcode = $shortcode;
    }
    /**
     * Directory containing `block.json`.
     */
    public static function metadata_path(): string
    {
        return __DIR__;
    }
    /**
     * Render the block HTML for frontend and Block Editor ServerSideRender previews.
     *
     * @param array<string, mixed> $attributes Block attributes.
     */
    public function render(array $attributes): string
    {
        $shortcode_attributes = self::shortcode_attributes($attributes);
        $html = $this->shortcode->render($shortcode_attributes);
        return BookingTargetAttributeParser::wrap_block_output($html, $attributes);
    }
    /**
     * Map block attributes (including multi-select `accommodationTypeIds` and legacy `accommodationTypeId`) to shortcode attributes.
     *
     * @param array<string, mixed> $attributes Block attributes.
     * @return array<string, string>
     */
    public static function shortcode_attributes(array $attributes): array
    {
        $mapped = array();
        $property_id = BookingTargetAttributeParser::positive_int($attributes['propertyId'] ?? null);
        if (null !== $property_id) {
            $mapped['property'] = (string) $property_id;
        }
        $type_csv = BookingTargetAttributeParser::positive_int_csv($attributes['accommodationTypeIds'] ?? null);
        if (null === $type_csv) {
            $legacy_type_id = BookingTargetAttributeParser::positive_int($attributes['accommodationTypeId'] ?? null);
            if (null !== $legacy_type_id) {
                $type_csv = (string) $legacy_type_id;
            }
        }
        if (null !== $type_csv) {
            $mapped['type'] = $type_csv;
        }
        $rate_plan_id = BookingTargetAttributeParser::positive_int($attributes['ratePlanId'] ?? null);
        if (null !== $rate_plan_id) {
            $mapped['rate_plan'] = (string) $rate_plan_id;
        }
        return $mapped;
    }
}
