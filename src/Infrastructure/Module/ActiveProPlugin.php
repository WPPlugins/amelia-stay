<?php

/**
 * Locate the active Pro installation from its bootstrap hint and activation records.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Module;

defined( 'ABSPATH' ) || exit;

/**
 * Verifies the hinted Pro basename against activation records and its update header.
 *
 * The constant is only a candidate hint. This is not a security boundary.
 */
final class ActiveProPlugin
{
    /** Stable plugin identity; the directory name may change. */
    public const UPDATE_URI = 'https://store.melograno.io/amelia-stay-pro';
    /**
     * Whether this blog's active candidates have been inspected.
     *
     * @var bool
     */
    private static bool $resolved = \false;
    /**
     * Canonical directory cached for the current blog, including no Pro.
     *
     * @var string|null
     */
    private static ?string $directory = null;
    /** Find the canonical active Pro directory once for the current blog. */
    public static function directory(): ?string
    {
        if (!self::$resolved) {
            self::$resolved = \true;
            if (\defined('WP_PLUGIN_DIR')) {
                self::$directory = self::resolve((array) \get_option('active_plugins', array()), \is_multisite() ? (array) \get_site_option('active_sitewide_plugins', array()) : array(), \WP_PLUGIN_DIR, \defined('AMELIA_STAY_PRO_BASENAME') ? \AMELIA_STAY_PRO_BASENAME : null);
            }
        }
        return self::$directory;
    }
    /** Forget activation records when the container switches blogs. */
    public static function reset(): void
    {
        self::$resolved = \false;
        self::$directory = null;
    }
    /**
     * Read only the hinted plugin's header, after verifying that it is active.
     *
     * @param array<string>        $active Site-active plugin basenames.
     * @param array<string, mixed> $network Network-active plugin basenames.
     * @param string               $plugin_root WordPress plugin root.
     * @param mixed                $basename Untrusted basename hint from the Pro bootstrap.
     */
    public static function resolve(array $active, array $network, string $plugin_root, $basename): ?string
    {
        if (!\is_string($basename) || '' === $basename) {
            return null;
        }
        if (!\in_array($basename, $active, \true) && !\array_key_exists($basename, $network)) {
            return null;
        }
        $file = \realpath($plugin_root . '/' . $basename);
        if (\false === $file || !\is_file($file)) {
            return null;
        }
        $headers = \get_file_data($file, array('UpdateURI' => 'Update URI'), 'plugin');
        return self::UPDATE_URI === ($headers['UpdateURI'] ?? null) ? \dirname($file) : null;
    }
}
