<?php

/**
 * Address and loading of the files Vite builds.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Asset;

defined( 'ABSPATH' ) || exit;

/**
 * Finds built files through the manifest Vite writes next to them, and loads them as script modules.
 *
 * While the Vite development server runs, its own manifest names the address to load from instead.
 */
final class BuiltAssets
{
    /** Manifest of a finished build. */
    private const MANIFEST = 'manifest.json';
    /** Manifest the running development server leaves in the same directory. */
    private const DEV_MANIFEST = 'vite-dev-server.json';
    /** Script handle of the development server's own client. */
    private const DEV_CLIENT = 'ameliastay-vite-client';
    /**
     * Address of a directory of built files, without a trailing slash.
     *
     * @param string $dist_path Directory inside a plugin.
     */
    public static function url(string $dist_path): string
    {
        return \plugins_url('', $dist_path . '/' . self::MANIFEST);
    }
    /**
     * Whether the development server serves this directory now.
     *
     * @param string $dist_path Directory of built files.
     */
    public static function has_dev_server(string $dist_path): bool
    {
        return \file_exists($dist_path . '/' . self::DEV_MANIFEST);
    }
    /**
     * Load an entry of a finished build in the footer.
     *
     * @param string $dist_path Directory of built files.
     * @param string $entry     Source file the manifest lists the entry under.
     * @param string $handle    Script handle.
     * @return bool Whether the build has the entry.
     */
    public static function enqueue_build(string $dist_path, string $entry, string $handle): bool
    {
        $manifest = \wp_json_file_decode($dist_path . '/' . self::MANIFEST, array('associative' => \true));
        $file = \is_array($manifest) ? $manifest[$entry]['file'] ?? null : null;
        if (!\is_string($file)) {
            return \false;
        }
        self::enqueue_module($handle, self::url($dist_path) . '/' . $file);
        return \true;
    }
    /**
     * Load an entry from the running development server in the footer.
     *
     * @param string $dist_path Directory of built files.
     * @param string $entry     Source file of the entry.
     * @param string $handle    Script handle.
     * @return bool Whether the development server's manifest names its address.
     */
    public static function enqueue_dev(string $dist_path, string $entry, string $handle): bool
    {
        $manifest = \wp_json_file_decode($dist_path . '/' . self::DEV_MANIFEST, array('associative' => \true));
        $origin = \is_array($manifest) ? $manifest['origin'] ?? null : null;
        if (!\is_string($origin)) {
            return \false;
        }
        $base = \rtrim($origin, '/') . '/' . \trim((string) ($manifest['base'] ?? ''), '/');
        $base = \rtrim($base, '/');
        self::enqueue_module(self::DEV_CLIENT, $base . '/@vite/client');
        self::enqueue_module($handle, $base . '/' . $entry, array(self::DEV_CLIENT));
        return \true;
    }
    /**
     * Enqueue a script that the browser loads as a module.
     *
     * @param string   $handle       Script handle.
     * @param string   $source       Script address.
     * @param string[] $dependencies Handles to load first.
     */
    private static function enqueue_module(string $handle, string $source, array $dependencies = array()): void
    {
        \wp_enqueue_script($handle, $source, $dependencies, \AMELIA_STAY_VERSION, \true);
        \add_filter('script_loader_tag', static fn(string $tag, string $tag_handle): string => $handle === $tag_handle ? self::as_module($tag) : $tag, 10, 2);
    }
    /**
     * Mark the script with an address as a module; inline scripts printed with it stay classic scripts.
     *
     * @param string $tag Printed script tags of one handle.
     */
    private static function as_module(string $tag): string
    {
        $tags = new \WP_HTML_Tag_Processor($tag);
        while ($tags->next_tag(array('tag_name' => 'script'))) {
            if (null !== $tags->get_attribute('src')) {
                $tags->set_attribute('type', 'module');
            }
        }
        return $tags->get_updated_html();
    }
}
