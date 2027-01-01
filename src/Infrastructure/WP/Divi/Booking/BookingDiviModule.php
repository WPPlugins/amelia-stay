<?php

/**
 * Divi 5 dynamic module renderer for the Amelia Stay booking form.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Divi\Booking;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\WP\Block\BookingTargetAttributeParser;
use AmeliaStay\Infrastructure\WP\Frontend\BookingShortcode;
/**
 * Renders the `ameliastay/divi-booking` module using the existing server-rendered booking form shell.
 */
final class BookingDiviModule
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
    public const NAME = 'ameliastay/divi-booking';
    /**
     * Divi 5 module CSS class name.
     *
     * @var string
     */
    public const MODULE_CLASS_NAME = 'amst_divi_booking';
    /**
     * Divi 5 module icon name.
     *
     * @var string
     */
    public const ICON_NAME = 'ameliastay/booking';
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
     * Map Divi 5 module attributes (including multi-ID `accommodationTypeId`) to canonical shortcode attributes.
     *
     * @param array<string, mixed> $attrs Divi 5 module attributes.
     * @return array<string, string>
     */
    public static function shortcode_attributes(array $attrs): array
    {
        $mapped = array();
        if (\array_key_exists('propertyId', $attrs)) {
            $property_id = BookingTargetAttributeParser::positive_int(BookingTargetAttributeParser::unwrap_divi_attribute($attrs['propertyId']));
            if (null !== $property_id) {
                $mapped['property'] = (string) $property_id;
            }
        }
        if (\array_key_exists('accommodationTypeId', $attrs)) {
            $type_csv = BookingTargetAttributeParser::positive_int_csv(BookingTargetAttributeParser::unwrap_divi_attribute($attrs['accommodationTypeId']));
            if (null !== $type_csv) {
                $mapped['type'] = $type_csv;
            }
        }
        if (\array_key_exists('ratePlanId', $attrs)) {
            $rate_plan_id = BookingTargetAttributeParser::positive_int(BookingTargetAttributeParser::unwrap_divi_attribute($attrs['ratePlanId']));
            if (null !== $rate_plan_id) {
                $mapped['rate_plan'] = (string) $rate_plan_id;
            }
        }
        return $mapped;
    }
    /**
     * Render the module inner booking form HTML.
     *
     * @param array<string, mixed> $attrs Divi 5 module attributes.
     */
    public function render(array $attrs): string
    {
        return $this->shortcode->render(self::shortcode_attributes($attrs));
    }
}
