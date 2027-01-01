<?php

/**
 * Filesystem adapter the log storage writes with.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\Logger\Storage;

defined( 'ABSPATH' ) || exit;

/**
 * Hands out a direct filesystem adapter for the log directory.
 *
 * Log files live under uploads, which PHP writes without a transport, the same way
 * WordPress stores media. The request-wide `$wp_filesystem` is not used: where
 * WordPress picks FTP or SSH for core files and holds no credentials, WP_Filesystem()
 * returns false and still leaves an unconnected adapter in that global, and every
 * call on it throws a TypeError. A log write must never depend on that state, and it
 * must not initialise the global for the rest of the request either.
 */
final class LogFilesystem
{
    /**
     * Direct adapter, or null when the WordPress filesystem classes cannot be loaded.
     */
    public static function direct(): ?\WP_Filesystem_Base
    {
        if (!\class_exists('WP_Filesystem_Direct', \false)) {
            self::load_core_classes();
        }
        if (!\class_exists('WP_Filesystem_Direct', \false)) {
            return null;
        }
        return new \WP_Filesystem_Direct(null);
    }
    /**
     * Load the two core files that declare the direct adapter; admin requests have them already.
     */
    private static function load_core_classes(): void
    {
        if (!\defined('ABSPATH')) {
            return;
        }
        foreach (array('class-wp-filesystem-base.php', 'class-wp-filesystem-direct.php') as $file) {
            $path = \ABSPATH . 'wp-admin/includes/' . $file;
            if (\file_exists($path)) {
                require_once $path;
            }
        }
    }
}
