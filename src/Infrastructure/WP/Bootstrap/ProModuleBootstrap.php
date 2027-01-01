<?php

/**
 * WordPress lifecycle contributions from accepted modules.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Bootstrap;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\Container\ContainerFactory;
use AmeliaStayVendor\Psr\Container\ContainerInterface;
/** Runs module callbacks after the corresponding core registrations. */
final class ProModuleBootstrap
{
    /**
     * Hook suffixes WordPress returned for module pages, keyed by page slug.
     *
     * @var array<string,string>
     */
    private static array $page_hooks = array();
    /**
     * Register module submenus after the core menu and remember their hook suffixes.
     *
     * WordPress derives a submenu's suffix from the parent menu's translated title, so
     * modules cannot know it in advance; the value add_submenu_page() returns is the only
     * reliable one.
     */
    public static function register_admin_pages(): void
    {
        foreach (ContainerFactory::get_module_registry()->all() as $module) {
            foreach ($module->admin_pages() as $page) {
                $hook = \add_submenu_page('ameliastay', $page['title'], $page['title'], $page['capability'], $page['slug'], $page['callback'], self::position_after($page['after'] ?? null, (array) ($GLOBALS['submenu']['ameliastay'] ?? array())));
                if (\is_string($hook) && '' !== $hook) {
                    self::$page_hooks[$page['slug']] = $hook;
                } else {
                    unset(self::$page_hooks[$page['slug']]);
                }
            }
        }
    }
    /**
     * Menu position right after another submenu, or null to append.
     *
     * @param string|null                    $slug     Slug of the submenu to follow.
     * @param array<int|string,array<mixed>> $submenus Submenus as WordPress keeps them.
     */
    private static function position_after(?string $slug, array $submenus): ?int
    {
        $index = \array_search($slug, \array_column(\array_values($submenus), 2), \true);
        return \is_int($index) ? $index + 1 : null;
    }
    /**
     * Hook suffixes of the accepted modules' registered pages, mapped to their slugs.
     *
     * Only pages of modules in the current registry are returned, so a reset registry
     * never keeps a previous blog's pages.
     *
     * @return array<string,string> Hook suffix => page slug.
     */
    public static function admin_page_hooks(): array
    {
        $hooks = array();
        foreach (ContainerFactory::get_module_registry()->all() as $module) {
            foreach ($module->admin_pages() as $page) {
                if (isset(self::$page_hooks[$page['slug']])) {
                    $slug = $page['slug'];
                    $hooks[self::$page_hooks[$slug]] = $slug;
                    // WordPress moves the menu to the first submenu the user may open, and names the hooks after it.
                    $hooks['toplevel_page_' . $slug] = $slug;
                    $hooks[$slug . '_page_' . $slug] = $slug;
                }
            }
        }
        return $hooks;
    }
    /**
     * Boot accepted modules once core services and hooks are available.
     *
     * @param ContainerInterface $container Current blog container.
     * @param string|null        $feature   Limit boot to one accepted feature during activation.
     */
    public static function boot(ContainerInterface $container, ?string $feature = null): void
    {
        foreach (ContainerFactory::get_module_registry()->all() as $module) {
            if (null !== $feature && $module->feature() !== $feature) {
                continue;
            }
            try {
                $module->boot($container);
            } catch (\Throwable $exception) {
                \wp_trigger_error(__METHOD__, \esc_html(\sprintf(
                    /* translators: 1: module class name, 2: error message. */
                    \__('Amelia Stay: module %1$s could not initialize: %2$s', 'amelia-stay'),
                    \get_class($module),
                    $exception->getMessage()
                )));
            }
        }
    }
}
