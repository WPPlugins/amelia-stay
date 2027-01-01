<?php

/**
 * Gutenberg dynamic block renderer for the Amelia Stay single accommodation page.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Block\Accommodation;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\WP\Block\BookingTargetAttributeParser;
use AmeliaStay\Infrastructure\WP\Frontend\BookingShortcode;
/**
 * Renders the `ameliastay/accommodation` block using `[ameliastay_accommodation]`.
 */
final class AccommodationBlock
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
    public const NAME = 'ameliastay/accommodation';
    /**
     * Custom block category slug.
     *
     * @var string
     */
    public const CATEGORY = 'ameliastay';
    /**
     * Mapping from block attribute names to shortcode attributes.
     *
     * @var array<string, string>
     */
    private const ATTRIBUTE_MAP = array('propertyId' => 'property', 'accommodationTypeId' => 'type', 'ratePlanId' => 'rate_plan');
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
        $shortcode_attributes = array();
        foreach (self::ATTRIBUTE_MAP as $block_key => $shortcode_key) {
            $id = BookingTargetAttributeParser::positive_int($attributes[$block_key] ?? null);
            if (null !== $id) {
                $shortcode_attributes[$shortcode_key] = (string) $id;
            }
        }
        $html = $this->shortcode->render($shortcode_attributes, BookingShortcode::ACCOMMODATION_TAG);
        return BookingTargetAttributeParser::wrap_block_output($html, $attributes);
    }
}
