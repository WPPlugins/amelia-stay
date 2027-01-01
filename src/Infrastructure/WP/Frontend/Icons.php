<?php

/**
 * Booking form SVG icon names.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Frontend;

defined( 'ABSPATH' ) || exit;

/** Maps every built-in amenity explicitly; custom amenities use the check symbol. */
final class Icons
{
    /** Output the trusted generated asset with every form, never as PHP source. */
    public static function render_sprite(): void
    {
        (new \SplFileObject(__DIR__ . '/View/booking/icons.svg', 'rb'))->fpassthru();
    }
    /** Guest amenity icon mapping; check entries are intentional generic fallbacks. */
    public const AMENITY = array('air_conditioning' => 'snowflake', 'heating' => 'thermometer', 'fan' => 'check', 'soundproofing' => 'check', 'private_entrance' => 'house', 'blackout_curtains' => 'check', 'indoor_fireplace' => 'check', 'non_smoking' => 'check', 'linens' => 'bed-double', 'wardrobe' => 'check', 'sofa_bed' => 'bed-double', 'hangers' => 'check', 'extra_pillows_blankets' => 'check', 'private_bathroom' => 'bath', 'shower' => 'bath', 'bathtub' => 'bath', 'hot_water' => 'check', 'hair_dryer' => 'check', 'toiletries' => 'check', 'towels' => 'bed-double', 'bathrobe' => 'check', 'slippers' => 'check', 'bidet' => 'check', 'washer' => 'check', 'dryer' => 'check', 'drying_rack' => 'check', 'iron' => 'check', 'kitchen' => 'utensils', 'kitchenette' => 'utensils', 'refrigerator' => 'check', 'minibar' => 'check', 'microwave' => 'check', 'coffee_maker' => 'coffee', 'electric_kettle' => 'check', 'toaster' => 'check', 'stovetop' => 'check', 'oven' => 'check', 'dishwasher' => 'check', 'kitchenware' => 'check', 'dining_table' => 'check', 'cooking_basics' => 'check', 'wifi' => 'wifi', 'desk' => 'check', 'dedicated_workspace' => 'check', 'ethernet' => 'check', 'telephone' => 'check', 'tv' => 'tv', 'cable_satellite_channels' => 'check', 'streaming_services' => 'check', 'board_games' => 'check', 'books_reading_material' => 'check', 'balcony' => 'sun', 'terrace' => 'sun', 'patio' => 'sun', 'outdoor_furniture' => 'check', 'outdoor_dining_area' => 'check', 'bbq_grill' => 'check', 'sea_view' => 'leaf', 'mountain_view' => 'leaf', 'garden_view' => 'leaf', 'city_view' => 'leaf', 'pool_view' => 'leaf', 'swimming_pool' => 'check', 'hot_tub' => 'check', 'sauna' => 'check', 'fitness_center' => 'check', 'daily_housekeeping' => 'check', 'room_service' => 'check', 'wake_up_service' => 'check', 'pet_friendly' => 'check', 'crib' => 'bed-double', 'high_chair' => 'check', 'baby_bath' => 'check', 'children_books_toys' => 'check', 'wheelchair_accessible' => 'check', 'roll_in_shower' => 'check', 'grab_rails' => 'check', 'step_free_access' => 'check', 'accessible_toilet' => 'check', 'elevator_access' => 'check', 'ground_floor' => 'check', 'accessible_parking' => 'check', 'wide_doorway' => 'check', 'well_lit_path' => 'check', 'safe' => 'check', 'smoke_detector' => 'check', 'carbon_monoxide_detector' => 'check', 'fire_extinguisher' => 'check', 'first_aid_kit' => 'check', 'key_card_access' => 'check', 'recycling' => 'check', 'energy_efficient_lighting' => 'check', 'water_saving_fixtures' => 'check', 'parking' => 'car', 'ev_charging' => 'check');
    /**
     * Sprite symbol for an amenity icon key.
     *
     * @param string $name Amenity key.
     */
    public static function symbol(string $name): string
    {
        return self::AMENITY[$name] ?? 'check';
    }
}
