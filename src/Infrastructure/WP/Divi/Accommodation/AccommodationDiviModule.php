<?php

/**
 * Divi 5 dynamic module renderer for the Amelia Stay single accommodation page.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Divi\Accommodation;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\WP\Block\BookingTargetAttributeParser;
use AmeliaStay\Infrastructure\WP\Frontend\BookingShortcode;
/**
 * Renders the `ameliastay/divi-accommodation` module using `[ameliastay_accommodation]`.
 */
final class AccommodationDiviModule
{
    /**
     * @var BookingShortcode
     */
    private BookingShortcode $shortcode;
    /**
     * Divi 5 module name.
     *
     * @var string
     */
    public const NAME = 'ameliastay/divi-accommodation';
    /**
     * Divi 5 module CSS class name.
     *
     * @var string
     */
    public const MODULE_CLASS_NAME = 'amst_divi_accommodation';
    /**
     * Divi 5 module icon name.
     *
     * @var string
     */
    public const ICON_NAME = 'ameliastay/accommodation';
    /**
     * Mapping from Divi module attribute names to shortcode attributes.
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
     * Directory containing `module.json`.
     */
    public static function metadata_path(): string
    {
        return __DIR__;
    }
    /**
     * Map Divi 5 module attributes to canonical single-accommodation shortcode attributes.
     *
     * @param array<string, mixed> $attrs Divi 5 module attributes.
     * @return array<string, string>
     */
    public static function shortcode_attributes(array $attrs): array
    {
        $mapped = array();
        foreach (self::ATTRIBUTE_MAP as $module_key => $shortcode_key) {
            if (!\array_key_exists($module_key, $attrs)) {
                continue;
            }
            $raw = BookingTargetAttributeParser::unwrap_divi_attribute($attrs[$module_key]);
            $id = BookingTargetAttributeParser::positive_int($raw);
            if (null !== $id) {
                $mapped[$shortcode_key] = (string) $id;
            }
        }
        return $mapped;
    }
    /**
     * Render the module inner accommodation page HTML.
     *
     * @param array<string, mixed> $attrs Divi 5 module attributes.
     */
    public function render(array $attrs): string
    {
        return $this->shortcode->render(self::shortcode_attributes($attrs), BookingShortcode::ACCOMMODATION_TAG);
    }
}
