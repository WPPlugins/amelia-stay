<?php

/**
 * Server-side renderer for the Amelia Stay Elementor single accommodation page widget.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Elementor\Accommodation;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\AccommodationType\Repository\AccommodationTypeRepositoryInterface;
use AmeliaStay\Domain\Property\Repository\PropertyRepositoryInterface;
use AmeliaStay\Infrastructure\WP\Block\BookingTargetAttributeParser;
use AmeliaStay\Infrastructure\WP\Elementor\Booking\BookingElementorPreview;
use AmeliaStay\Infrastructure\WP\Frontend\BookingShortcode;
use AmeliaStay\Infrastructure\WP\Translations\Block\BookingBlockLabels;
/**
 * Renders the `ameliastay_accommodation` Elementor widget using `[ameliastay_accommodation]`.
 */
final class AccommodationElementorRenderer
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
    public const NAME = 'ameliastay_accommodation';
    /**
     * Canonical widget setting to shortcode attribute mapping.
     *
     * @var array<string, string>
     */
    private const SETTING_MAP = array('property_id' => 'property', 'accommodation_type_id' => 'type', 'rate_plan_id' => 'rate_plan');
    /**
     * Canonical setting to camelCase alias mapping.
     *
     * @var array<string, string>
     */
    private const ALIAS_MAP = array('property_id' => 'propertyId', 'accommodation_type_id' => 'accommodationTypeId', 'rate_plan_id' => 'ratePlanId');
    /**
     * Preview wrapper helper.
     *
     * @var BookingElementorPreview
     */
    private BookingElementorPreview $preview;
    /**
     * Constructor.
     *
     * @param BookingShortcode                     $shortcode           Booking shortcode renderer.
     * @param PropertyRepositoryInterface          $properties          Properties repository.
     * @param AccommodationTypeRepositoryInterface $accommodation_types Accommodation types repository.
     */
    public function __construct(BookingShortcode $shortcode, PropertyRepositoryInterface $properties, AccommodationTypeRepositoryInterface $accommodation_types)
    {
        $this->shortcode = $shortcode;
        $this->preview = new BookingElementorPreview($properties, $accommodation_types);
    }
    /**
     * Render the Elementor accommodation widget HTML for frontend or Elementor editor preview.
     *
     * @param array<string, mixed> $settings     Widget settings.
     * @param bool                 $is_edit_mode Whether rendering inside the Elementor editor preview.
     */
    public function render(array $settings, bool $is_edit_mode = \false): string
    {
        $shortcode_attributes = self::shortcode_attributes($settings);
        $html = $this->shortcode->render($shortcode_attributes, BookingShortcode::ACCOMMODATION_TAG);
        if ('' === $html || !$is_edit_mode) {
            return $html;
        }
        $property_id = isset($shortcode_attributes['property']) ? (int) $shortcode_attributes['property'] : 0;
        $type_ids = isset($shortcode_attributes['type']) ? array((int) $shortcode_attributes['type']) : array();
        return $this->preview->wrap($html, BookingBlockLabels::all()['accommodationBlockTitle'], $property_id, $type_ids, \true);
    }
    /**
     * Map Elementor widget settings to canonical single-accommodation shortcode attributes.
     *
     * @param array<string, mixed> $settings Raw Elementor widget settings.
     * @return array<string, string>
     */
    public static function shortcode_attributes(array $settings): array
    {
        $mapped = array();
        foreach (self::SETTING_MAP as $setting_key => $shortcode_key) {
            $alias_key = self::ALIAS_MAP[$setting_key];
            $raw = \array_key_exists($setting_key, $settings) ? $settings[$setting_key] : $settings[$alias_key] ?? null;
            $id = BookingTargetAttributeParser::positive_int($raw);
            if (null !== $id) {
                $mapped[$shortcode_key] = (string) $id;
            }
        }
        return $mapped;
    }
    /**
     * Build plain `[ameliastay_accommodation]` shortcode representation for Elementor `post_content` persistence.
     *
     * @param array<string, mixed> $settings Raw Elementor widget settings.
     */
    public static function plain_shortcode(array $settings): string
    {
        $attributes = self::shortcode_attributes($settings);
        if (array() === $attributes) {
            return '[' . BookingShortcode::ACCOMMODATION_TAG . ']';
        }
        $parts = array();
        foreach (array('property', 'type', 'rate_plan') as $key) {
            if (isset($attributes[$key])) {
                $parts[] = $key . '="' . $attributes[$key] . '"';
            }
        }
        return '[' . BookingShortcode::ACCOMMODATION_TAG . ' ' . \implode(' ', $parts) . ']';
    }
}
