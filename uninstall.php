<?php
defined( 'ABSPATH' ) || exit;

/**
 * Uninstall entry point.
 *
 * WordPress includes this file instead of the main plugin file when the plugin
 * is deleted. What is removed is decided per site by
 * {@see \AmeliaStay\Infrastructure\WP\Uninstall\SiteUninstaller}.
 *
 * @package AmeliaStay
 */
\defined('WP_UNINSTALL_PLUGIN') || exit;
if (!\file_exists(__DIR__ . '/vendor/autoload.php')) {
    return;
}
require_once __DIR__ . '/vendor/autoload.php';
\AmeliaStay\Infrastructure\WP\Plugin::uninstall();
