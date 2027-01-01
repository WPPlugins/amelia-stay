<?php

/**
 * Select admin assets for local development and public tunnels.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\WP\Asset;

defined( 'ABSPATH' ) || exit;

/**
 * Keep public tunnel requests independent of the local Vite server.
 */
final class AdminAssetLoader
{
    /** Source file of the admin application. */
    private const ENTRY = 'src/main.ts';
    /** Script handle of the admin application. */
    private const HANDLE = 'ameliastay-admin';
    /**
     * Enqueue the admin entry using the appropriate manifest.
     *
     * @param string $dist_path Admin distribution directory.
     */
    public static function enqueue(string $dist_path): bool
    {
        return self::uses_dev_server($dist_path) ? \AmeliaStay\Infrastructure\WP\Asset\BuiltAssets::enqueue_dev($dist_path, self::ENTRY, self::HANDLE) : \AmeliaStay\Infrastructure\WP\Asset\BuiltAssets::enqueue_build($dist_path, self::ENTRY, self::HANDLE);
    }
    /**
     * Whether this request uses the Vite development server.
     *
     * @param string $dist_path Admin distribution directory.
     */
    public static function uses_dev_server(string $dist_path): bool
    {
        return !self::is_tunnel_request() && \AmeliaStay\Infrastructure\WP\Asset\BuiltAssets::has_dev_server($dist_path);
    }
    /**
     * Inspect the site URL after WordPress has resolved the public tunnel host.
     */
    private static function is_tunnel_request(): bool
    {
        $host = (string) \wp_parse_url(\site_url(), \PHP_URL_HOST);
        return 1 === \preg_match('/\.(?:ngrok(?:-free)?\.(?:io|app|dev)|trycloudflare\.com)$/i', $host);
    }
}
