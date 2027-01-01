<?php

/**
 * Shared Elementor editor preview bar and target scope summary builder.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Elementor\Booking;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\AccommodationType\Repository\AccommodationTypeRepositoryInterface;
use AmeliaStay\Domain\Property\Entity\Property;
use AmeliaStay\Domain\Property\Repository\PropertyQueryFilter;
use AmeliaStay\Domain\Property\Repository\PropertyRepositoryInterface;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
use AmeliaStay\Domain\Shared\ValueObject\LifecycleStatus;
use AmeliaStay\Infrastructure\WP\Translations\Block\BookingBlockLabels;
/**
 * Formats non-interactive Elementor editor preview chrome for Booking Form and Accommodation Page widgets.
 */
final class BookingElementorPreview
{
    /**
     * @var PropertyRepositoryInterface
     */
    private PropertyRepositoryInterface $properties;
    /**
     * @var AccommodationTypeRepositoryInterface
     */
    private AccommodationTypeRepositoryInterface $accommodation_types;
    /**
     * Constructor.
     *
     * @param PropertyRepositoryInterface          $properties          Properties repository.
     * @param AccommodationTypeRepositoryInterface $accommodation_types Accommodation types repository.
     */
    public function __construct(PropertyRepositoryInterface $properties, AccommodationTypeRepositoryInterface $accommodation_types)
    {
        $this->properties = $properties;
        $this->accommodation_types = $accommodation_types;
    }
    /**
     * Wrap rendered booking/accommodation HTML inside Elementor's non-interactive preview bar.
     *
     * @param string $html        Rendered shortcode HTML.
     * @param string $title       Widget identity title.
     * @param int    $property_id Requested property ID (`0` = default).
     * @param int[]  $type_ids    Requested accommodation type IDs.
     * @param bool   $single      Whether single accommodation selection is required.
     */
    public function wrap(string $html, string $title, int $property_id, array $type_ids, bool $single = \false): string
    {
        $labels = BookingBlockLabels::all();
        $summary = $this->scope_summary($property_id, $type_ids, $single, $labels);
        $icon = self::brand_icon_svg();
        return '<div class="amst-booking-elementor">' . '<div class="amst-booking-elementor__bar">' . '<span class="amst-booking-elementor__identity">' . $icon . '<span>' . \esc_html($title) . '</span></span>' . '<span class="amst-booking-elementor__scope">' . \esc_html($summary) . '</span>' . '</div>' . '<div class="amst-booking-elementor__preview" inert>' . $html . '</div>' . '</div>';
    }
    /**
     * Build the `Property · Accommodation type(s)` scope summary for the preview bar.
     *
     * @param int                   $property_id Requested property ID (`0` = default).
     * @param int[]                 $type_ids    Requested accommodation type IDs.
     * @param bool                  $single      Whether single accommodation selection is required.
     * @param array<string, string> $labels      Translated labels map.
     */
    private function scope_summary(int $property_id, array $type_ids, bool $single, array $labels): string
    {
        $effective_property = $this->resolve_active_property($property_id);
        $has_missing = $property_id > 0 && null === $effective_property;
        $property_text = $this->property_label($property_id, $effective_property, $has_missing, $labels);
        $type_text = $this->accommodation_types_label($effective_property, $type_ids, $has_missing, $single, $labels);
        return $property_text . ' · ' . $type_text;
    }
    /**
     * Resolve an active property explicitly or via the default active property query.
     *
     * @param int $property_id Requested property ID (`0` = default).
     */
    private function resolve_active_property(int $property_id): ?Property
    {
        if (0 === $property_id) {
            $collection = $this->properties->find_all(new PropertyQueryFilter(LifecycleStatus::Active()->value, null, null, 1, 0));
            return $collection->all()[0] ?? null;
        }
        $property = $this->properties->find_by_id(new EntityId($property_id));
        if (null === $property) {
            return null;
        }
        $data = $property->to_array();
        return LifecycleStatus::Active()->value === (string) ($data['status'] ?? '') ? $property : null;
    }
    /**
     * Format the property portion of the preview scope bar.
     *
     * @param int                   $property_id        Requested property ID.
     * @param Property|null         $effective_property Resolved active property.
     * @param bool                  $has_missing        Whether an explicit property was unavailable.
     * @param array<string, string> $labels             Translated labels map.
     */
    private function property_label(int $property_id, ?Property $effective_property, bool $has_missing, array $labels): string
    {
        if ($has_missing) {
            return \str_replace('{id}', (string) $property_id, $labels['unavailablePropertyOption']);
        }
        if (null === $effective_property) {
            return $labels['scopeUnconfigured'];
        }
        $name = \sanitize_text_field((string) ($effective_property->to_api_array()['name'] ?? ''));
        return 0 === $property_id ? \str_replace('{name}', $name, $labels['scopeDefaultProperty']) : $name;
    }
    /**
     * Format the accommodation type(s) portion of the preview scope bar.
     *
     * @param Property|null         $effective_property   Resolved active property.
     * @param int[]                 $type_ids             Requested accommodation type IDs.
     * @param bool                  $has_missing_property Whether the requested property was missing.
     * @param bool                  $single               Whether single accommodation selection is required.
     * @param array<string, string> $labels               Translated labels map.
     */
    private function accommodation_types_label(?Property $effective_property, array $type_ids, bool $has_missing_property, bool $single, array $labels): string
    {
        if (array() === $type_ids) {
            return $single ? $labels['selectAccommodationTypeOption'] : $labels['allAccommodationTypesOption'];
        }
        $parts = array();
        foreach ($type_ids as $type_id) {
            $parts[] = $this->single_type_label($effective_property, $type_id, $has_missing_property, $labels);
        }
        return \implode(', ', $parts);
    }
    /**
     * Format a single accommodation type ID against the resolved property.
     *
     * @param Property|null         $effective_property   Resolved active property.
     * @param int                   $accommodation_type_id Requested accommodation type ID.
     * @param bool                  $has_missing_property Whether the requested property was missing.
     * @param array<string, string> $labels               Translated labels map.
     */
    private function single_type_label(?Property $effective_property, int $accommodation_type_id, bool $has_missing_property, array $labels): string
    {
        $property_id = null === $effective_property ? null : $effective_property->id();
        if (!$has_missing_property && null !== $property_id && $property_id > 0) {
            $type = $this->accommodation_types->find_by_id(new EntityId($property_id), new EntityId($accommodation_type_id));
            if (null !== $type) {
                $data = $type->to_api_array();
                if (LifecycleStatus::Active()->value === (string) ($data['status'] ?? '')) {
                    return \sanitize_text_field((string) ($data['name'] ?? ''));
                }
            }
        }
        return \str_replace('{id}', (string) $accommodation_type_id, $labels['unavailableAccommodationTypeOption']);
    }
    /**
     * Inline Amelia Stay brand SVG icon for the preview bar.
     */
    private static function brand_icon_svg(): string
    {
        return '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 36 36" fill="none" aria-hidden="true">' . '<g transform="translate(2.3034 1.34315)">' . '<path d="M16.9822 2.50718V13.3989C16.9822 14.2973 17.462 15.1256 18.239 15.5716L27.6576 20.9708C29.3221 21.9251 31.3932 20.72 31.3932 18.7982V7.95797C31.3932 7.06393 30.9178 6.23782 30.1451 5.7908L20.7265 0.338913C19.062 -0.624152 16.9811 0.579953 16.9811 2.50608L16.9822 2.50718Z" fill="#6D2E6B"></path>' . '<path d="M14.4111 2.50718V13.3989C14.4111 14.2973 13.9313 15.1256 13.1543 15.5716L3.73566 20.9708C2.07117 21.9251 0.000121117 20.72 0.000121117 18.7982V7.95797C0.000121117 7.06393 0.475535 6.23782 1.24822 5.7908L10.6668 0.338913C12.3313 -0.624152 14.4122 0.579953 14.4122 2.50608L14.4111 2.50718Z" fill="#8A5889"></path>' . '<path d="M14.3191 17.726L4.84689 23.156C3.17475 24.1147 3.16929 26.5306 4.83815 27.4958L14.3103 32.9784C15.083 33.4254 16.0349 33.4254 16.8065 32.9784L26.2787 27.4958C27.9475 26.5306 27.9421 24.1147 26.2699 23.156L16.7978 17.726C16.0295 17.2856 15.0874 17.2856 14.3191 17.726Z" fill="#C5ABC4"></path>' . '</g></svg>';
    }
}
