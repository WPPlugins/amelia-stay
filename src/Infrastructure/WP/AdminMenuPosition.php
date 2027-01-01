<?php

/**
 * WordPress admin menu positioning helpers.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\WP;

defined( 'ABSPATH' ) || exit;

/**
 * Resolves relative positions for WordPress top-level admin menu items.
 */
final class AdminMenuPosition
{
    /**
     * Resolve a top-level admin menu position immediately after another item.
     *
     * @param string $menu_slug Parent menu slug to follow.
     * @param float  $fallback  Position to use when the parent menu is unavailable.
     */
    public static function after(string $menu_slug, float $fallback): float
    {
        global $menu;
        if (!\is_array($menu)) {
            return $fallback;
        }
        foreach ($menu as $position => $menu_item) {
            if (self::matches_menu_slug($menu_item, $menu_slug)) {
                return (float) $position + 0.1;
            }
        }
        return $fallback;
    }
    /**
     * Determine whether a global admin menu row matches a menu slug.
     *
     * @param mixed  $menu_item Admin menu row.
     * @param string $menu_slug Menu slug to match.
     */
    private static function matches_menu_slug($menu_item, string $menu_slug): bool
    {
        return \is_array($menu_item) && isset($menu_item[2]) && $menu_slug === $menu_item[2];
    }
}
