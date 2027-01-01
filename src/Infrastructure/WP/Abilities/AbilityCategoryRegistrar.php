<?php

/**
 * WordPress Abilities API category definitions for Amelia Stay.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Abilities;

defined( 'ABSPATH' ) || exit;

/**
 * Registers Amelia Stay's domain categories on `wp_abilities_api_categories_init`.
 */
final class AbilityCategoryRegistrar
{
    public const PORTFOLIO = 'ameliastay-portfolio';
    public const AVAILABILITY = 'ameliastay-availability';
    public const BOOKINGS = 'ameliastay-bookings';
    public const GUESTS = 'ameliastay-guests';
    public const FINANCE = 'ameliastay-finance';
    /**
     * Register all Amelia Stay ability categories.
     */
    public static function register_categories(): void
    {
        if (!\function_exists('wp_register_ability_category') && !\function_exists('AmeliaStayVendor\wp_register_ability_category')) {
            return;
        }
        foreach (self::definitions() as $slug => $args) {
            \wp_register_ability_category($slug, $args);
        }
    }
    /**
     * Category metadata keyed by slug.
     *
     * @return array<string, array{label: string, description: string}>
     */
    public static function definitions(): array
    {
        return array(self::PORTFOLIO => array('label' => \__('Amelia Stay – Portfolio & Rooms', 'amelia-stay'), 'description' => \__('Properties, accommodation types, physical rooms, and service periods.', 'amelia-stay')), self::AVAILABILITY => array('label' => \__('Amelia Stay – Availability & Pricing', 'amelia-stay'), 'description' => \__('Stay search with pricing quotes, availability calendars, rate plans, nightly rates, and stay restrictions.', 'amelia-stay')), self::BOOKINGS => array('label' => \__('Amelia Stay – Bookings & Front Desk', 'amelia-stay'), 'description' => \__('Reservations, price and settlement previews, check-in, check-out, room assignment, no-show, and cancellation.', 'amelia-stay')), self::GUESTS => array('label' => \__('Amelia Stay – Guests', 'amelia-stay'), 'description' => \__('Portfolio-wide guest directory, lookup, and guest creation.', 'amelia-stay')), self::FINANCE => array('label' => \__('Amelia Stay – Finance', 'amelia-stay'), 'description' => \__('Read-only payment and transaction summaries.', 'amelia-stay')));
    }
}
