<?php

/**
 * Predefined amenity catalog.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\Persistence\Schema;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Amenity\ValueObject\AmenityApplicability;
/**
 * Owns the stable system category and amenity definitions.
 */
final class AmenityCatalogDefaults
{
    /** Ordered catalog metadata. */
    private const CATALOG = array('room_features_comfort' => array('name' => 'Room features & comfort', 'applicability' => AmenityApplicability::ACCOMMODATION_TYPE, 'amenities' => array('air_conditioning' => 'Air conditioning', 'heating' => 'Heating', 'fan' => 'Fan', 'soundproofing' => 'Soundproofing', 'private_entrance' => 'Private entrance', 'blackout_curtains' => 'Blackout curtains', 'indoor_fireplace' => 'Indoor fireplace', 'non_smoking' => 'Non-smoking')), 'bedroom_sleeping' => array('name' => 'Bedroom & sleeping', 'applicability' => AmenityApplicability::ACCOMMODATION_TYPE, 'amenities' => array('linens' => 'Linens', 'wardrobe' => 'Wardrobe', 'sofa_bed' => 'Sofa bed', 'hangers' => 'Hangers', 'extra_pillows_blankets' => 'Extra pillows & blankets')), 'bathroom' => array('name' => 'Bathroom', 'applicability' => AmenityApplicability::ACCOMMODATION_TYPE, 'amenities' => array('private_bathroom' => 'Private bathroom', 'shower' => 'Shower', 'bathtub' => 'Bathtub', 'hot_water' => 'Hot water', 'hair_dryer' => 'Hair dryer', 'toiletries' => 'Toiletries', 'towels' => 'Towels', 'bathrobe' => 'Bathrobe', 'slippers' => 'Slippers', 'bidet' => 'Bidet')), 'laundry' => array('name' => 'Laundry', 'applicability' => AmenityApplicability::BOTH, 'amenities' => array('washer' => 'Washer', 'dryer' => 'Dryer', 'drying_rack' => 'Drying rack', 'iron' => 'Iron')), 'kitchen_dining' => array('name' => 'Kitchen & dining', 'applicability' => AmenityApplicability::ACCOMMODATION_TYPE, 'amenities' => array('kitchen' => 'Kitchen', 'kitchenette' => 'Kitchenette', 'refrigerator' => 'Refrigerator', 'minibar' => 'Minibar', 'microwave' => 'Microwave', 'coffee_maker' => 'Coffee maker', 'electric_kettle' => 'Electric kettle', 'toaster' => 'Toaster', 'stovetop' => 'Stovetop', 'oven' => 'Oven', 'dishwasher' => 'Dishwasher', 'kitchenware' => 'Kitchenware', 'dining_table' => 'Dining table', 'cooking_basics' => 'Cooking basics')), 'technology_workspace' => array('name' => 'Technology & workspace', 'applicability' => AmenityApplicability::BOTH, 'amenities' => array('wifi' => 'Wi-Fi', 'desk' => 'Desk', 'dedicated_workspace' => 'Dedicated workspace', 'ethernet' => 'Ethernet', 'telephone' => 'Telephone')), 'entertainment_recreation' => array('name' => 'Entertainment & recreation', 'applicability' => AmenityApplicability::BOTH, 'amenities' => array('tv' => 'TV', 'cable_satellite_channels' => 'Cable & satellite channels', 'streaming_services' => 'Streaming services', 'board_games' => 'Board games', 'books_reading_material' => 'Books & reading material')), 'outdoors' => array('name' => 'Outdoors', 'applicability' => AmenityApplicability::BOTH, 'amenities' => array('balcony' => 'Balcony', 'terrace' => 'Terrace', 'patio' => 'Patio', 'outdoor_furniture' => 'Outdoor furniture', 'outdoor_dining_area' => 'Outdoor dining area', 'bbq_grill' => 'BBQ grill')), 'views' => array('name' => 'Views', 'applicability' => AmenityApplicability::ACCOMMODATION_TYPE, 'amenities' => array('sea_view' => 'Sea view', 'mountain_view' => 'Mountain view', 'garden_view' => 'Garden view', 'city_view' => 'City view', 'pool_view' => 'Pool view')), 'pool_spa_wellness' => array('name' => 'Pool, spa & wellness', 'applicability' => AmenityApplicability::BOTH, 'amenities' => array('swimming_pool' => 'Swimming pool', 'hot_tub' => 'Hot tub', 'sauna' => 'Sauna', 'fitness_center' => 'Fitness center')), 'services' => array('name' => 'Services', 'applicability' => AmenityApplicability::PROPERTY, 'amenities' => array('daily_housekeeping' => 'Daily housekeeping', 'room_service' => 'Room service', 'wake_up_service' => 'Wake-up service', 'pet_friendly' => 'Pet-friendly')), 'family' => array('name' => 'Family', 'applicability' => AmenityApplicability::BOTH, 'amenities' => array('crib' => 'Crib', 'high_chair' => 'High chair', 'baby_bath' => 'Baby bath', 'children_books_toys' => "Children's books & toys")), 'accessibility' => array('name' => 'Accessibility', 'applicability' => AmenityApplicability::BOTH, 'amenities' => array('wheelchair_accessible' => 'Wheelchair accessible', 'roll_in_shower' => 'Roll-in shower', 'grab_rails' => 'Grab rails', 'step_free_access' => 'Step-free access', 'accessible_toilet' => 'Accessible toilet', 'elevator_access' => 'Elevator access', 'ground_floor' => 'Ground floor', 'accessible_parking' => 'Accessible parking', 'wide_doorway' => 'Wide doorway', 'well_lit_path' => 'Well-lit path')), 'safety_security' => array('name' => 'Safety & security', 'applicability' => AmenityApplicability::BOTH, 'amenities' => array('safe' => 'Safe', 'smoke_detector' => 'Smoke detector', 'carbon_monoxide_detector' => 'Carbon monoxide detector', 'fire_extinguisher' => 'Fire extinguisher', 'first_aid_kit' => 'First aid kit', 'key_card_access' => 'Key card access')), 'environment_sustainability' => array('name' => 'Environment & sustainability', 'applicability' => AmenityApplicability::BOTH, 'amenities' => array('recycling' => 'Recycling', 'energy_efficient_lighting' => 'Energy-efficient lighting', 'water_saving_fixtures' => 'Water-saving fixtures')), 'parking_transportation' => array('name' => 'Parking & transportation', 'applicability' => AmenityApplicability::PROPERTY, 'amenities' => array('parking' => 'Parking', 'ev_charging' => 'EV charging')));
    /**
     * Ordered catalog metadata.
     *
     * @return array<string, array{name: string, applicability: string, amenities: array<string, string>}>
     */
    public static function catalog(): array
    {
        return self::CATALOG;
    }
    /**
     * Ordered category slug => amenity slugs.
     *
     * @return array<string, string[]>
     */
    public static function definitions(): array
    {
        $definitions = array();
        foreach (self::catalog() as $category_slug => $category) {
            $definitions[$category_slug] = array_keys($category['amenities']);
        }
        return $definitions;
    }
    /**
     * Seed predefined rows idempotently.
     *
     * @param \wpdb $wpdb WordPress database adapter.
     */
    public static function seed($wpdb): void
    {
        $categories_table = $wpdb->prefix . 'amst_amenity_categories';
        $amenities_table = $wpdb->prefix . 'amst_amenities';
        $category_order = 0;
        foreach (self::catalog() as $category_slug => $category) {
            self::assert_seeded($wpdb->query($wpdb->prepare('INSERT INTO %i (slug, name, sort_order, is_system, created_at, updated_at) VALUES (%s, %s, %d, 1, UTC_TIMESTAMP(), UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE slug = slug', $categories_table, $category_slug, $category['name'], $category_order)));
            $category_id = (int) $wpdb->get_var($wpdb->prepare('SELECT id FROM %i WHERE slug = %s', $categories_table, $category_slug));
            $amenity_order = 0;
            foreach ($category['amenities'] as $amenity_slug => $amenity_name) {
                self::assert_seeded($wpdb->query($wpdb->prepare('INSERT INTO %i (category_id, slug, name, applicability, sort_order, is_system, created_at, updated_at) VALUES (%d, %s, %s, %s, %d, 1, UTC_TIMESTAMP(), UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE slug = slug', $amenities_table, $category_id, $amenity_slug, $amenity_name, $category['applicability'], $amenity_order)));
                ++$amenity_order;
            }
            ++$category_order;
        }
        self::assert_catalog_complete($wpdb, $amenities_table);
    }
    /**
     * Detect normalized-name collisions without overwriting user-edited amenities.
     *
     * @param \wpdb  $wpdb Database connection.
     * @param string $table Fully qualified amenity table.
     * @throws \RuntimeException When a required slug could not be inserted.
     */
    private static function assert_catalog_complete($wpdb, string $table): void
    {
        $required = array_merge(...array_values(self::definitions()));
        $existing = $wpdb->get_col($wpdb->prepare('SELECT slug FROM %i', $table));
        if (array() !== array_diff($required, $existing)) {
            throw new \RuntimeException(\esc_html__('The default amenity catalog conflicts with an existing amenity name. Resolve the duplicate name and retry.', 'amelia-stay'));
        }
    }
    /**
     * Stop installation before stamping the version if required defaults failed.
     *
     * @param int|bool $result Insert result.
     * @throws \RuntimeException When seeding fails.
     */
    private static function assert_seeded($result): void
    {
        if (\false === $result) {
            throw new \RuntimeException(\esc_html__('Could not create the default amenity catalog.', 'amelia-stay'));
        }
    }
}
