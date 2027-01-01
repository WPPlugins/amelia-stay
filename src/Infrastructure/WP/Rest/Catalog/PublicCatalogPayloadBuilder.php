<?php

/**
 * Guest-safe response of the public catalog.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\WP\Rest\Catalog;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Catalog\DTO\PublicCatalog;
use AmeliaStay\Application\Catalog\DTO\PublicCatalogRatePlan;
use AmeliaStay\Application\Finance\Service\BookingPolicySummaryService;
use AmeliaStay\Domain\AccommodationType\Entity\AccommodationType;
use AmeliaStay\Domain\Amenity\Entity\Amenity;
use AmeliaStay\Domain\Property\Entity\Property;
use AmeliaStay\Infrastructure\WP\Options\PluginSettings;
use AmeliaStay\Infrastructure\WP\Rest\AccommodationType\AccommodationTypePhotoResolver;
use AmeliaStay\Infrastructure\WP\Translations\Pages\Property\AmenityLabels;
/**
 * Writes every key by name. Nothing an entity exposes for the admin reaches a guest
 * unless it is listed here: no settings, no units, no channel data, no pricing rules.
 */
final class PublicCatalogPayloadBuilder
{
    /**
     * @var AccommodationTypePhotoResolver
     * @readonly
     */
    private AccommodationTypePhotoResolver $photos;
    /**
     * @var BookingPolicySummaryService
     * @readonly
     */
    private BookingPolicySummaryService $policies;
    /** Square feet in a square metre; sizes are stored in square metres. */
    private const SQUARE_FEET_PER_SQUARE_METRE = 10.76391041671;
    /**
     * Constructor.
     *
     * @param AccommodationTypePhotoResolver $photos   Media lookup shared with the admin.
     * @param BookingPolicySummaryService    $policies Policy text shared with the confirmation email.
     */
    public function __construct(AccommodationTypePhotoResolver $photos, BookingPolicySummaryService $policies)
    {
        $this->photos = $photos;
        $this->policies = $policies;
    }
    /**
     * Response data of the catalog.
     *
     * @param PublicCatalog $catalog Catalog entities.
     *
     * @return array{property: array<string, mixed>, accommodation_types: list<array<string, mixed>>, amenities: list<array<string, mixed>>, rate_plans: list<array<string, mixed>>}
     */
    public function build(PublicCatalog $catalog): array
    {
        $settings = PluginSettings::load();
        $types = array();
        foreach ($catalog->accommodation_types as $type) {
            $types[] = $type->to_api_array();
        }
        $this->photos->prime(self::attachment_ids($types));
        return array('property' => $this->property($catalog->property, $settings), 'accommodation_types' => \array_map(fn(array $type): array => $this->accommodation_type($type, $settings->room_size_unit(), $catalog->amenities), $types), 'amenities' => \array_map(static fn(Amenity $amenity): array => self::amenity($amenity), \array_values($catalog->amenities)), 'rate_plans' => \array_map(fn(PublicCatalogRatePlan $entry): array => $this->rate_plan($entry), \array_values($catalog->rate_plans)));
    }
    /**
     * Property as a guest sees it.
     *
     * @param Property       $property Property.
     * @param PluginSettings $settings Site display settings.
     *
     * @return array<string, mixed>
     */
    private function property(Property $property, PluginSettings $settings): array
    {
        $data = $property->to_api_array();
        $format = $settings->price_format();
        return array('id' => (int) $data['id'], 'name' => \sanitize_text_field((string) $data['name']), 'description' => self::text($data['description'] ?? null), 'timezone' => (string) $data['timezone'], 'currency' => \strtoupper((string) $data['base_currency']), 'price_format' => array('decimal_separator' => $format->decimal_separator, 'thousand_separator' => $format->thousand_separator, 'decimal_places' => $format->decimal_places, 'symbol_position' => $format->symbol_position), 'check_in' => array(
            'from' => (string) $data['check_in_time'],
            // Properties have no latest check-in time.
            'until' => null,
        ), 'check_out' => array('until' => (string) $data['check_out_time']));
    }
    /**
     * Accommodation type as a guest sees it.
     *
     * @param array<string, mixed> $type      Type data.
     * @param string               $size_unit Display unit of room sizes.
     * @param array<int, Amenity>  $amenities Amenities of the catalog, keyed by id.
     *
     * @return array<string, mixed>
     */
    private function accommodation_type(array $type, string $size_unit, array $amenities): array
    {
        return array('id' => (int) $type['id'], 'name' => \sanitize_text_field((string) $type['name']), 'short_description' => self::text($type['short_description'] ?? null), 'description' => self::text($type['description'] ?? null), 'max_occupancy' => (int) $type['max_occupancy'], 'max_adults' => (int) $type['max_adults'], 'max_children' => (int) $type['max_children'], 'size' => self::size($type['size_sqm'] ?? null, $size_unit), 'bed_configurations' => self::bed_configurations((array) ($type['bed_configurations'] ?? array())), 'photos' => $this->photos($type['photos'] ?? array()), 'amenities' => self::amenity_references((array) ($type['amenity_assignments'] ?? array()), $amenities));
    }
    /**
     * Room size in the site's display unit; square feet are whole numbers, as in the admin.
     *
     * @param mixed  $size_sqm Size in square metres.
     * @param string $unit     Display unit: sqm or sqft.
     *
     * @return array{value: int|float, unit: string}|null
     */
    private static function size($size_sqm, string $unit): ?array
    {
        if (null === $size_sqm || (float) $size_sqm <= 0) {
            return null;
        }
        if ('sqft' === $unit) {
            return array('value' => (int) \round((float) $size_sqm * self::SQUARE_FEET_PER_SQUARE_METRE), 'unit' => 'sqft');
        }
        return array('value' => (float) $size_sqm, 'unit' => 'sqm');
    }
    /**
     * Bed configurations.
     *
     * @param array<int, mixed> $configurations Stored configurations.
     *
     * @return list<array{name: string, beds: list<array{type: string, count: int}>}>
     */
    private static function bed_configurations(array $configurations): array
    {
        $out = array();
        foreach ($configurations as $configuration) {
            $beds = array();
            foreach ((array) ($configuration['beds'] ?? array()) as $bed) {
                $beds[] = array('type' => (string) ($bed['type'] ?? ''), 'count' => (int) ($bed['count'] ?? 0));
            }
            $out[] = array('name' => \sanitize_text_field((string) ($configuration['name'] ?? '')), 'beds' => $beds);
        }
        return $out;
    }
    /**
     * Photos in display order, without media library ids.
     *
     * @param mixed $photos Stored photo references.
     *
     * @return list<array{url: string, width: int|null, height: int|null, srcset: string, alt: string|null, caption: string|null}>
     */
    private function photos($photos): array
    {
        $out = array();
        foreach ($this->photos->resolve($photos) as $photo) {
            if ('' === $photo['url']) {
                continue;
            }
            $out[] = array('url' => $photo['url'], 'width' => $photo['width'], 'height' => $photo['height'], 'srcset' => $photo['srcset'], 'alt' => self::text($photo['alt']), 'caption' => self::text($photo['caption']));
        }
        return $out;
    }
    /**
     * References to the catalog's amenities, in the order they are assigned to the type.
     *
     * @param array<int, mixed>   $assignments Amenity assignments of the type.
     * @param array<int, Amenity> $amenities   Amenities of the catalog, keyed by id.
     *
     * @return list<array{id: int, featured: bool}>
     */
    private static function amenity_references(array $assignments, array $amenities): array
    {
        $out = array();
        foreach ($assignments as $assignment) {
            $id = (int) ($assignment['amenity_id'] ?? 0);
            if (isset($amenities[$id])) {
                $out[] = array('id' => $id, 'featured' => !empty($assignment['is_featured']));
            }
        }
        return $out;
    }
    /**
     * Amenity: name in the site language and the key of its icon.
     *
     * @param Amenity $amenity Amenity definition.
     *
     * @return array{id: int, name: string, icon: string}
     */
    private static function amenity(Amenity $amenity): array
    {
        $icon = \trim((string) ($amenity->to_array()['icon_name'] ?? ''));
        return array('id' => (int) $amenity->id(), 'name' => \sanitize_text_field(AmenityLabels::display_name($amenity)), 'icon' => '' !== $icon ? $icon : $amenity->slug());
    }
    /**
     * Rate plan with the summary of its booking policy.
     *
     * @param PublicCatalogRatePlan $entry Rate plan and its live policy.
     *
     * @return array<string, mixed>
     */
    private function rate_plan(PublicCatalogRatePlan $entry): array
    {
        $summary = $this->policies->for_policy($entry->policy);
        return array('id' => (int) $entry->plan->get_id(), 'name' => \sanitize_text_field($entry->plan->get_name()), 'description' => self::text($entry->plan->to_array()['description'] ?? null), 'meal_plan' => $entry->plan->get_meal_plan(), 'booking_policy' => array('name' => \sanitize_text_field($summary->name), 'payment' => $summary->payment, 'cancellation' => $summary->cancellation, 'summary' => $summary->line));
    }
    /**
     * Attachment ids of every photo of the given types.
     *
     * @param array<int, array<string, mixed>> $types Type data.
     *
     * @return list<int>
     */
    private static function attachment_ids(array $types): array
    {
        $ids = array();
        foreach ($types as $type) {
            foreach ((array) ($type['photos'] ?? array()) as $photo) {
                $ids[] = (int) ($photo['attachment_id'] ?? 0);
            }
        }
        return $ids;
    }
    /**
     * Plain text entered by the property; null when there is none.
     *
     * @param mixed $value Stored text.
     */
    private static function text($value): ?string
    {
        $text = \is_string($value) ? \trim(\sanitize_textarea_field($value)) : '';
        return '' === $text ? null : $text;
    }
}
