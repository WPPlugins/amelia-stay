<?php

/**
 * Amenity catalog translation labels.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\WP\Translations\Pages\Property;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Amenity\Entity\Amenity;
/**
 * Resolves predefined amenity and category labels by stable slug.
 */
final class AmenityLabels
{
    /**
     * Labels cached by WordPress locale.
     *
     * @var array<string, array<string, string>>
     */
    private static array $labels_by_locale = array();
    /**
     * Get every predefined label in one locale.
     *
     * @param string|null $locale Optional WordPress locale.
     * @return array<string, string>
     */
    public static function all(?string $locale = null): array
    {
        $requested_locale = $locale ?? \get_locale();
        if (isset(self::$labels_by_locale[$requested_locale])) {
            return self::$labels_by_locale[$requested_locale];
        }
        if (\get_locale() !== $requested_locale && \switch_to_locale($requested_locale)) {
            try {
                self::$labels_by_locale[$requested_locale] = self::translated_labels();
            } finally {
                \restore_previous_locale();
            }
            return self::$labels_by_locale[$requested_locale];
        }
        return self::current_locale_labels();
    }
    /** Clear cached labels between isolated tests. */
    public static function reset_for_tests(): void
    {
        self::$labels_by_locale = array();
    }
    /**
     * Build or reuse labels for the active WordPress locale.
     *
     * @return array<string, string>
     */
    private static function current_locale_labels(): array
    {
        $locale = \get_locale();
        if (!isset(self::$labels_by_locale[$locale])) {
            self::$labels_by_locale[$locale] = self::translated_labels();
        }
        return self::$labels_by_locale[$locale];
    }
    /**
     * Resolve one predefined label, preserving the canonical fallback.
     *
     * @param string      $slug     Stable system slug.
     * @param string      $fallback Canonical English fallback.
     * @param string|null $locale   Optional WordPress locale.
     */
    public static function label(string $slug, string $fallback, ?string $locale = null): string
    {
        return self::all($locale)[$slug] ?? $fallback;
    }
    /**
     * Name shown for an amenity: predefined ones are translated by slug, custom ones keep the stored name.
     *
     * @param Amenity     $amenity Amenity definition.
     * @param string|null $locale  Optional WordPress locale; the site locale when omitted.
     */
    public static function display_name(Amenity $amenity, ?string $locale = null): string
    {
        return $amenity->is_system() ? self::label($amenity->slug(), $amenity->name(), $locale) : $amenity->name();
    }
    /**
     * Build the gettext-extractable label map.
     *
     * @return array<string, string>
     */
    private static function translated_labels(): array
    {
        return array_merge(self::category_and_room_labels(), self::remaining_labels());
    }
    /**
     * Build category and room-oriented labels.
     *
     * @return array<string, string>
     */
    private static function category_and_room_labels(): array
    {
        return array('room_features_comfort' => \__('Room features & comfort', 'amelia-stay'), 'bedroom_sleeping' => \__('Bedroom & sleeping', 'amelia-stay'), 'bathroom' => \__('Bathroom', 'amelia-stay'), 'laundry' => \__('Laundry', 'amelia-stay'), 'kitchen_dining' => \__('Kitchen & dining', 'amelia-stay'), 'technology_workspace' => \__('Technology & workspace', 'amelia-stay'), 'entertainment_recreation' => \__('Entertainment & recreation', 'amelia-stay'), 'outdoors' => \__('Outdoors', 'amelia-stay'), 'views' => \__('Views', 'amelia-stay'), 'pool_spa_wellness' => \__('Pool, spa & wellness', 'amelia-stay'), 'services' => \__('Services', 'amelia-stay'), 'family' => \__('Family', 'amelia-stay'), 'accessibility' => \__('Accessibility', 'amelia-stay'), 'safety_security' => \__('Safety & security', 'amelia-stay'), 'environment_sustainability' => \__('Environment & sustainability', 'amelia-stay'), 'parking_transportation' => \__('Parking & transportation', 'amelia-stay'), 'air_conditioning' => \__('Air conditioning', 'amelia-stay'), 'heating' => \__('Heating', 'amelia-stay'), 'fan' => \__('Fan', 'amelia-stay'), 'soundproofing' => \__('Soundproofing', 'amelia-stay'), 'private_entrance' => \__('Private entrance', 'amelia-stay'), 'blackout_curtains' => \__('Blackout curtains', 'amelia-stay'), 'indoor_fireplace' => \__('Indoor fireplace', 'amelia-stay'), 'non_smoking' => \__('Non-smoking', 'amelia-stay'), 'linens' => \__('Linens', 'amelia-stay'), 'wardrobe' => \__('Wardrobe', 'amelia-stay'), 'sofa_bed' => \__('Sofa bed', 'amelia-stay'), 'hangers' => \__('Hangers', 'amelia-stay'), 'extra_pillows_blankets' => \__('Extra pillows & blankets', 'amelia-stay'), 'washer' => \__('Washer', 'amelia-stay'), 'dryer' => \__('Dryer', 'amelia-stay'), 'drying_rack' => \__('Drying rack', 'amelia-stay'), 'iron' => \__('Iron', 'amelia-stay'), 'private_bathroom' => \__('Private bathroom', 'amelia-stay'), 'shower' => \__('Shower', 'amelia-stay'), 'bathtub' => \__('Bathtub', 'amelia-stay'), 'hot_water' => \__('Hot water', 'amelia-stay'), 'hair_dryer' => \__('Hair dryer', 'amelia-stay'), 'toiletries' => \__('Toiletries', 'amelia-stay'), 'towels' => \__('Towels', 'amelia-stay'), 'bathrobe' => \__('Bathrobe', 'amelia-stay'), 'slippers' => \__('Slippers', 'amelia-stay'), 'bidet' => \__('Bidet', 'amelia-stay'));
    }
    /**
     * Build the remaining predefined labels.
     *
     * @return array<string, string>
     */
    private static function remaining_labels(): array
    {
        return array('kitchen' => \__('Kitchen', 'amelia-stay'), 'kitchenette' => \__('Kitchenette', 'amelia-stay'), 'refrigerator' => \__('Refrigerator', 'amelia-stay'), 'minibar' => \__('Minibar', 'amelia-stay'), 'microwave' => \__('Microwave', 'amelia-stay'), 'coffee_maker' => \__('Coffee maker', 'amelia-stay'), 'electric_kettle' => \__('Electric kettle', 'amelia-stay'), 'toaster' => \__('Toaster', 'amelia-stay'), 'stovetop' => \__('Stovetop', 'amelia-stay'), 'oven' => \__('Oven', 'amelia-stay'), 'dishwasher' => \__('Dishwasher', 'amelia-stay'), 'kitchenware' => \__('Kitchenware', 'amelia-stay'), 'dining_table' => \__('Dining table', 'amelia-stay'), 'cooking_basics' => \__('Cooking basics', 'amelia-stay'), 'wifi' => \__('Wi-Fi', 'amelia-stay'), 'desk' => \__('Desk', 'amelia-stay'), 'dedicated_workspace' => \__('Dedicated workspace', 'amelia-stay'), 'ethernet' => \__('Ethernet', 'amelia-stay'), 'telephone' => \__('Telephone', 'amelia-stay'), 'tv' => \__('TV', 'amelia-stay'), 'cable_satellite_channels' => \__('Cable & satellite channels', 'amelia-stay'), 'streaming_services' => \__('Streaming services', 'amelia-stay'), 'board_games' => \__('Board games', 'amelia-stay'), 'books_reading_material' => \__('Books & reading material', 'amelia-stay'), 'balcony' => \__('Balcony', 'amelia-stay'), 'terrace' => \__('Terrace', 'amelia-stay'), 'patio' => \__('Patio', 'amelia-stay'), 'outdoor_furniture' => \__('Outdoor furniture', 'amelia-stay'), 'outdoor_dining_area' => \__('Outdoor dining area', 'amelia-stay'), 'bbq_grill' => \__('BBQ grill', 'amelia-stay'), 'sea_view' => \__('Sea view', 'amelia-stay'), 'mountain_view' => \__('Mountain view', 'amelia-stay'), 'garden_view' => \__('Garden view', 'amelia-stay'), 'city_view' => \__('City view', 'amelia-stay'), 'pool_view' => \__('Pool view', 'amelia-stay'), 'swimming_pool' => \__('Swimming pool', 'amelia-stay'), 'hot_tub' => \__('Hot tub', 'amelia-stay'), 'sauna' => \__('Sauna', 'amelia-stay'), 'fitness_center' => \__('Fitness center', 'amelia-stay'), 'daily_housekeeping' => \__('Daily housekeeping', 'amelia-stay'), 'room_service' => \__('Room service', 'amelia-stay'), 'wake_up_service' => \__('Wake-up service', 'amelia-stay'), 'pet_friendly' => \__('Pet-friendly', 'amelia-stay'), 'crib' => \__('Crib', 'amelia-stay'), 'high_chair' => \__('High chair', 'amelia-stay'), 'baby_bath' => \__('Baby bath', 'amelia-stay'), 'children_books_toys' => \__("Children's books & toys", 'amelia-stay'), 'wheelchair_accessible' => \__('Wheelchair accessible', 'amelia-stay'), 'roll_in_shower' => \__('Roll-in shower', 'amelia-stay'), 'grab_rails' => \__('Grab rails', 'amelia-stay'), 'step_free_access' => \__('Step-free access', 'amelia-stay'), 'accessible_toilet' => \__('Accessible toilet', 'amelia-stay'), 'elevator_access' => \__('Elevator access', 'amelia-stay'), 'ground_floor' => \__('Ground floor', 'amelia-stay'), 'accessible_parking' => \__('Accessible parking', 'amelia-stay'), 'wide_doorway' => \__('Wide doorway', 'amelia-stay'), 'well_lit_path' => \__('Well-lit path', 'amelia-stay'), 'safe' => \__('Safe', 'amelia-stay'), 'smoke_detector' => \__('Smoke detector', 'amelia-stay'), 'carbon_monoxide_detector' => \__('Carbon monoxide detector', 'amelia-stay'), 'fire_extinguisher' => \__('Fire extinguisher', 'amelia-stay'), 'first_aid_kit' => \__('First aid kit', 'amelia-stay'), 'key_card_access' => \__('Key card access', 'amelia-stay'), 'recycling' => \__('Recycling', 'amelia-stay'), 'energy_efficient_lighting' => \__('Energy-efficient lighting', 'amelia-stay'), 'water_saving_fixtures' => \__('Water-saving fixtures', 'amelia-stay'), 'parking' => \__('Parking', 'amelia-stay'), 'ev_charging' => \__('EV charging', 'amelia-stay'));
    }
}
