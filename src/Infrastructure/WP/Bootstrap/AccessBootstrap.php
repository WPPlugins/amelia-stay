<?php

/**
 * Keeps plugin capabilities and roles in sync across upgrades.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Bootstrap;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\WP\Access\Capabilities;
use AmeliaStay\Infrastructure\WP\Access\RoleManager;
/**
 * Re-registers capabilities when the capability set changes.
 *
 * WordPress stores role capabilities in the database, so a capability added
 * in a new release only reaches existing sites when it is registered again.
 * Bump VERSION whenever Capabilities::get_all() or the role matrix changes.
 */
final class AccessBootstrap
{
    public const VERSION_OPTION = 'ameliastay_access_version';
    private const VERSION = '2';
    /**
     * Register capabilities and roles unconditionally (activation).
     */
    public static function register(): void
    {
        global $current_user;
        Capabilities::register();
        RoleManager::register();
        \update_option(self::VERSION_OPTION, self::VERSION, \true);
        // A user resolved earlier in this request keeps stale capabilities; refresh them.
        if ($current_user instanceof \WP_User && $current_user->exists()) {
            $current_user->get_role_caps();
        }
    }
    /**
     * Register capabilities and roles when the stored version is outdated (upgrade).
     */
    public static function ensure(): void
    {
        if (self::VERSION === (string) \get_option(self::VERSION_OPTION, '')) {
            return;
        }
        self::register();
    }
}
