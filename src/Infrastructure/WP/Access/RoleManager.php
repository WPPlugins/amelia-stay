<?php

/**
 * Custom role registration for Amelia Stay.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\WP\Access;

defined( 'ABSPATH' ) || exit;

use WP_Role;
/**
 * Creates/removes Amelia Stay roles and maps plugin capabilities.
 */
final class RoleManager
{
    public const ROLE_MANAGER = 'ameliastay_manager';
    public const ROLE_STAFF = 'ameliastay_staff';
    /**
     * Create Amelia Stay roles and ensure capability mapping is in sync.
     */
    public static function register(): void
    {
        foreach (self::get_role_matrix() as $role_slug => $definition) {
            $role = \get_role($role_slug);
            if (null === $role) {
                \add_role($role_slug, (string) $definition['label'], array());
                $role = \get_role($role_slug);
            }
            if (null === $role) {
                continue;
            }
            self::sync_plugin_capabilities($role, (array) $definition['caps']);
        }
    }
    /**
     * Remove Amelia Stay custom roles.
     */
    public static function unregister(): void
    {
        \remove_role(self::ROLE_MANAGER);
        \remove_role(self::ROLE_STAFF);
    }
    /**
     * Role matrix of the security model.
     *
     * @return array<string,array{label:string,caps:string[]}>
     */
    private static function get_role_matrix(): array
    {
        return array(self::ROLE_MANAGER => array('label' => \__('Hotel Manager', 'amelia-stay'), 'caps' => array_merge(array('read'), \AmeliaStay\Infrastructure\WP\Access\Capabilities::get_all())), self::ROLE_STAFF => array('label' => \__('Front Desk Staff', 'amelia-stay'), 'caps' => array('read', \AmeliaStay\Infrastructure\WP\Access\Capabilities::MANAGE_BOOKINGS, \AmeliaStay\Infrastructure\WP\Access\Capabilities::MANAGE_GUESTS, \AmeliaStay\Infrastructure\WP\Access\Capabilities::VIEW_REPORTS)));
    }
    /**
     * Keep Amelia Stay capability assignments aligned for a role.
     *
     * @param WP_Role  $role             Role to synchronize.
     * @param string[] $allowed_caps     Plugin capabilities allowed for this role.
     */
    private static function sync_plugin_capabilities(WP_Role $role, array $allowed_caps): void
    {
        $allowed_lookup = array_fill_keys($allowed_caps, \true);
        foreach ($allowed_caps as $capability) {
            $role->add_cap($capability, \true);
        }
        foreach (\AmeliaStay\Infrastructure\WP\Access\Capabilities::get_all() as $capability) {
            if (isset($allowed_lookup[$capability])) {
                continue;
            }
            $role->remove_cap($capability);
        }
    }
}
