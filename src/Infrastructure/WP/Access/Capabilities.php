<?php

/**
 * Custom capabilities for Amelia Stay.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\WP\Access;

defined( 'ABSPATH' ) || exit;

/**
 * Defines, registers, and removes plugin-specific capabilities.
 *
 * All admin REST endpoints reference these constants in their
 * permission callbacks so that access can be tuned per role
 * when multi-property role management lands in Phase 2.
 */
final class Capabilities
{
    public const MANAGE_PROPERTIES = 'ameliastay_manage_properties';
    public const MANAGE_ACCOMMODATIONS = 'ameliastay_manage_accommodations';
    public const LEGACY_MANAGE_ROOMS = 'ameliastay_manage_rooms';
    public const MANAGE_BOOKINGS = 'ameliastay_manage_bookings';
    public const MANAGE_RATES = 'ameliastay_manage_rates';
    public const MANAGE_CHARGES = 'ameliastay_manage_charges';
    public const MANAGE_GUESTS = 'ameliastay_manage_guests';
    public const VIEW_REPORTS = 'ameliastay_view_reports';
    public const MANAGE_FINANCE = 'ameliastay_manage_finance';
    public const MANAGE_SETTINGS = 'ameliastay_manage_settings';
    /**
     * Return every capability defined by the plugin.
     *
     * @return string[]
     */
    public static function get_all(): array
    {
        return array(self::MANAGE_PROPERTIES, self::MANAGE_ACCOMMODATIONS, self::MANAGE_BOOKINGS, self::MANAGE_RATES, self::MANAGE_CHARGES, self::MANAGE_GUESTS, self::VIEW_REPORTS, self::MANAGE_FINANCE, self::MANAGE_SETTINGS);
    }
    /**
     * Grant all plugin capabilities to the administrator role.
     *
     * Called during plugin activation. WordPress persists role
     * capabilities in the database, so this only needs to run once.
     */
    public static function register(): void
    {
        $role = \get_role('administrator');
        if (null === $role) {
            return;
        }
        foreach (self::get_all() as $cap) {
            $role->add_cap($cap, \true);
        }
    }
    /**
     * Remove all plugin capabilities from every role.
     *
     * Called during plugin uninstall to leave no trace in the database.
     */
    public static function unregister(): void
    {
        $wp_roles = \wp_roles();
        $capabilities = array_merge(self::get_all(), self::get_legacy());
        foreach ($wp_roles->role_objects as $role) {
            foreach ($capabilities as $cap) {
                $role->remove_cap($cap);
            }
        }
    }
    /**
     * Return deprecated capabilities that should only be cleaned up.
     *
     * @return string[]
     */
    private static function get_legacy(): array
    {
        return array(self::LEGACY_MANAGE_ROOMS);
    }
}
