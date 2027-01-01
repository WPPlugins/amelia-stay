<?php

/**
 * Admin Vue app translation labels.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\WP\Translations;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\Container\ContainerFactory;
use AmeliaStay\Infrastructure\WP\Translations\Pages\Calendar\CalendarLabels;
use AmeliaStay\Infrastructure\WP\Translations\Pages\Dashboard\DashboardLabels;
use AmeliaStay\Infrastructure\WP\Translations\Pages\Finance\FinanceLabels;
use AmeliaStay\Infrastructure\WP\Translations\Pages\Pricing\PricingTaxLabels;
use AmeliaStay\Infrastructure\WP\Translations\Pages\Guests\GuestsLabels;
use AmeliaStay\Infrastructure\WP\Translations\Pages\Property\PropertyLabels;
/**
 * Provides labels localized by WordPress for the admin Vue app.
 */
final class AdminLabels
{
    /**
     * Get all admin labels grouped by UI area.
     *
     * @param string|null $locale Optional locale to use while loading labels.
     *
     * @return array<string, mixed>
     */
    public static function all(?string $locale = null): array
    {
        if (null !== $locale && \get_locale() !== $locale) {
            $switched = \switch_to_locale($locale);
            if ($switched) {
                try {
                    return self::all();
                } finally {
                    \restore_previous_locale();
                }
            }
            if ('en_US' === $locale) {
                return self::all();
            }
        }
        $labels = array('settings' => \AmeliaStay\Infrastructure\WP\Translations\Pages\Settings\SettingsLabels::all(), 'bookings' => \AmeliaStay\Infrastructure\WP\Translations\Pages\Bookings\BookingsLabels::all(), 'calendar' => CalendarLabels::all(), 'bookingPolicies' => \AmeliaStay\Infrastructure\WP\Translations\Pages\Pricing\BookingPolicyLabels::all(), 'ratePlans' => \AmeliaStay\Infrastructure\WP\Translations\Pages\Pricing\RatePlanLabels::all(), 'pricing' => \AmeliaStay\Infrastructure\WP\Translations\Pages\Pricing\PricingLabels::all(), 'common' => \AmeliaStay\Infrastructure\WP\Translations\CommonLabels::all(), 'dashboard' => DashboardLabels::all(), 'finance' => FinanceLabels::all(), 'guests' => GuestsLabels::all(), 'property' => PropertyLabels::all(), 'welcome' => \AmeliaStay\Infrastructure\WP\Translations\Pages\Welcome\WelcomeLabels::all());
        foreach (ContainerFactory::get_module_registry()->all() as $module) {
            $labels = \array_replace_recursive($labels, $module->admin_labels());
        }
        /**
         * Filters the admin labels after core and the registered Pro modules.
         *
         * An add-on adds the labels of its own screens and notices here. A module's labels come
         * with the module; these are the ones an add-on shows whether or not its modules register.
         *
         * @param array<string, mixed> $labels Admin labels grouped by UI area.
         */
        $filtered = \apply_filters('ameliastay_admin_labels', $labels);
        return \is_array($filtered) ? $filtered : $labels;
    }
    /**
     * Get pricing tax table column labels.
     *
     * @return array<string, string>
     */
    public static function pricing_tax_columns(): array
    {
        return PricingTaxLabels::columns();
    }
    /**
     * Get guest table column labels.
     *
     * @return array<string, string>
     */
    public static function guest_columns(): array
    {
        return GuestsLabels::columns();
    }
    /**
     * Get property accommodation type table column labels.
     *
     * @return array<string, string>
     */
    public static function property_accommodation_type_columns(): array
    {
        return PropertyLabels::accommodation_type_columns();
    }
    /**
     * Get property amenity table column labels.
     *
     * @return array<string, string>
     */
    public static function property_amenity_columns(): array
    {
        return PropertyLabels::amenity_columns();
    }
}
