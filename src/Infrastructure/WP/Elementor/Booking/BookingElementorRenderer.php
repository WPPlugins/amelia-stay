<?php

/**
 * Server-side renderer for the Amelia Stay Elementor booking widget.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Elementor\Booking;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\AccommodationType\Repository\AccommodationTypeRepositoryInterface;
use AmeliaStay\Domain\Property\Repository\PropertyRepositoryInterface;
use AmeliaStay\Infrastructure\WP\Block\BookingTargetAttributeParser;
use AmeliaStay\Infrastructure\WP\Frontend\BookingShortcode;
use AmeliaStay\Infrastructure\WP\Translations\Block\BookingBlockLabels;
/**
 * Renders the `ameliastay_booking` Elementor widget using the shared booking shortcode shell.
 */
final class BookingElementorRenderer
{
    /**
     * @var BookingShortcode
     */
    private BookingShortcode $shortcode;
    /**
     * Elementor widget name.
     *
     * @var string
     */
    public const NAME = 'ameliastay_booking';
    /**
     * Elementor widget category slug.
     *
     * @var string
     */
    public const CATEGORY = 'ameliastay';
    /**
     * Elementor editor widget icon class.
     *
     * @var string
     */
    public const ICON = 'amst-elementor-icon';
    /**
     * Preview wrapper helper.
     *
     * @var BookingElementorPreview
     */
    private \AmeliaStay\Infrastructure\WP\Elementor\Booking\BookingElementorPreview $preview;
    /**
     * Constructor.
     *
     * @param BookingShortcode                     $shortcode           Booking form shortcode renderer.
     * @param PropertyRepositoryInterface          $properties          Properties repository.
     * @param AccommodationTypeRepositoryInterface $accommodation_types Accommodation types repository.
     */
    public function __construct(BookingShortcode $shortcode, PropertyRepositoryInterface $properties, AccommodationTypeRepositoryInterface $accommodation_types)
    {
        $this->shortcode = $shortcode;
        $this->preview = new \AmeliaStay\Infrastructure\WP\Elementor\Booking\BookingElementorPreview($properties, $accommodation_types);
    }
    /**
     * Render the Elementor widget HTML for frontend or Elementor editor preview.
     *
     * @param array<string, mixed> $settings     Widget settings.
     * @param bool                 $is_edit_mode Whether rendering inside the Elementor editor preview.
     */
    public function render(array $settings, bool $is_edit_mode = \false): string
    {
        $shortcode_attributes = self::shortcode_attributes($settings);
        $html = $this->shortcode->render($shortcode_attributes);
        if ('' === $html || !$is_edit_mode) {
            return $html;
        }
        $property_id = isset($shortcode_attributes['property']) ? (int) $shortcode_attributes['property'] : 0;
        $type_ids = isset($shortcode_attributes['type']) ? BookingTargetAttributeParser::positive_int_list($shortcode_attributes['type']) : array();
        return $this->preview->wrap($html, BookingBlockLabels::all()['blockTitle'], $property_id, $type_ids, \false);
    }
    /**
     * Map Elementor widget settings to canonical shortcode attributes.
     *
     * @param array<string, mixed> $settings Raw Elementor widget settings.
     * @return array<string, string>
     */
    public static function shortcode_attributes(array $settings): array
    {
        $mapped = array();
        $raw_property = \array_key_exists('property_id', $settings) ? $settings['property_id'] : $settings['propertyId'] ?? null;
        $property_id = BookingTargetAttributeParser::positive_int($raw_property);
        if (null !== $property_id) {
            $mapped['property'] = (string) $property_id;
        }
        $type_csv = BookingTargetAttributeParser::positive_int_csv(self::raw_type_setting($settings));
        if (null !== $type_csv) {
            $mapped['type'] = $type_csv;
        }
        $raw_plan = \array_key_exists('rate_plan_id', $settings) ? $settings['rate_plan_id'] : $settings['ratePlanId'] ?? null;
        $rate_plan_id = BookingTargetAttributeParser::positive_int($raw_plan);
        if (null !== $rate_plan_id) {
            $mapped['rate_plan'] = (string) $rate_plan_id;
        }
        return $mapped;
    }
    /**
     * Build plain shortcode representation for Elementor post_content persistence.
     *
     * @param array<string, mixed> $settings Raw Elementor widget settings.
     */
    public static function plain_shortcode(array $settings): string
    {
        $attributes = self::shortcode_attributes($settings);
        if (array() === $attributes) {
            return '[' . BookingShortcode::TAG . ']';
        }
        $parts = array();
        foreach (array('property', 'type', 'rate_plan') as $key) {
            if (isset($attributes[$key])) {
                $parts[] = $key . '="' . $attributes[$key] . '"';
            }
        }
        return '[' . BookingShortcode::TAG . ' ' . \implode(' ', $parts) . ']';
    }
    /**
     * Resolve the raw type setting giving canonical keys priority over camelCase aliases.
     *
     * @param array<string, mixed> $settings Raw Elementor widget settings.
     * @return mixed
     */
    private static function raw_type_setting(array $settings)
    {
        foreach (array('accommodation_type_id', 'accommodation_type_ids', 'accommodationTypeIds', 'accommodationTypeId') as $key) {
            if (\array_key_exists($key, $settings)) {
                return $settings[$key];
            }
        }
        return null;
    }
}
