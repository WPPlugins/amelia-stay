<?php

/**
 * Plugin Name: Amelia Stay - Hotel Booking & Vacation Rentals
 * Plugin URI: https://stay.wpamelia.com/
 * Description: Hotel and room rental booking plugin for WordPress.
 * Version: 1.3.1
 * Requires at least: 6.5
 * Requires PHP: 7.4
 * Author: Melograno Ventures
 * Author URI: https://melograno.io/
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: amelia-stay
 * Domain Path: /languages
 *
 * @package AmeliaStay
 */
namespace AmeliaStay;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\WP\Plugin;
defined('ABSPATH') || exit;
// "Requires PHP" above. WordPress refuses to activate the plugin on an older PHP, but a site that
// moves to an older PHP later still loads it: stop here with a notice instead of a fatal error.
if (\version_compare(\PHP_VERSION, '7.4', '<')) {
    \add_action('admin_notices', static function (): void {
        if (!\current_user_can('activate_plugins')) {
            return;
        }
        echo '<div class="notice notice-error"><p>';
        echo \esc_html(\sprintf(
            /* translators: %s: the PHP version this site runs. */
            \__('Amelia Stay needs PHP 7.4 or newer and is not running. This site runs PHP %s.', 'amelia-stay'),
            \PHP_VERSION
        ));
        echo '</p></div>';
    });
    return;
}
if (!defined('AMELIA_STAY_DOMAIN')) {
    define('AMELIA_STAY_DOMAIN', 'amelia-stay');
}
$ameliastay_plugin_version = '0.0.0';
if (\function_exists('get_file_data')) {
    $ameliastay_plugin_header = \get_file_data(__FILE__, array('Version' => 'Version'), 'plugin');
    if (!empty($ameliastay_plugin_header['Version'])) {
        $ameliastay_plugin_version = $ameliastay_plugin_header['Version'];
    }
}
if (!defined('AMELIA_STAY_VERSION')) {
    define('AMELIA_STAY_VERSION', $ameliastay_plugin_version);
}
if (!defined('AMELIA_STAY_PATH')) {
    define('AMELIA_STAY_PATH', __DIR__);
}
if (!defined('AMELIA_STAY_URL')) {
    define('AMELIA_STAY_URL', \plugin_dir_url(__FILE__));
}
if (!defined('AMELIA_STAY_PLUGIN_SLUG')) {
    define('AMELIA_STAY_PLUGIN_SLUG', \plugin_basename(__FILE__));
}
if (!defined('AMELIA_STAY_REST_NAMESPACE')) {
    define('AMELIA_STAY_REST_NAMESPACE', 'ameliastay/v1');
}
// A release ZIP names its middleware (dev or production) in config/middleware.php; a checkout has
// none and uses the production middleware below. A constant in wp-config.php wins over both:
// development sites set the development middleware there (README.md).
if (is_readable(__DIR__ . '/config/middleware.php')) {
    require_once __DIR__ . '/config/middleware.php';
}
// Amelia middleware that connects payment accounts.
if (!defined('AMELIA_STAY_MIDDLEWARE_URL')) {
    define('AMELIA_STAY_MIDDLEWARE_URL', 'https://middleware.wpamelia.com/');
}
// Square has no test mode at the middleware: sandbox sellers are connected through the development
// middleware. An empty URL (production, the default) means sandbox sellers cannot be connected.
if (!defined('AMELIA_STAY_MIDDLEWARE_SANDBOX_URL')) {
    define('AMELIA_STAY_MIDDLEWARE_SANDBOX_URL', '');
}
// Melograno AI Platform for the Welcome AI setup: production unless wp-config.php names another
// one (development and staging sites set the staging platform there, see README.md).
if (!defined('AMELIA_STAY_AI_PLATFORM_URL')) {
    define('AMELIA_STAY_AI_PLATFORM_URL', 'https://ai.melograno.io');
}
$ameliastay_autoloader_path = \AMELIA_STAY_PATH . '/vendor/autoload.php';
$ameliastay_vendor_autoload_found = \file_exists($ameliastay_autoloader_path);
if (!defined('AMELIA_STAY_VENDOR_AUTOLOAD')) {
    define('AMELIA_STAY_VENDOR_AUTOLOAD', $ameliastay_vendor_autoload_found);
}
if (!$ameliastay_vendor_autoload_found) {
    \add_action('admin_notices', static function (): void {
        if (!\current_user_can('manage_options')) {
            return;
        }
        echo '<div class="notice notice-error"><p>';
        echo \esc_html__('Amelia Stay dependencies are missing. Please run composer install in the plugin directory.', 'amelia-stay');
        echo '</p></div>';
    });
    return;
}
require_once $ameliastay_autoloader_path;
require_once __DIR__ . '/src/Support/helper-functions.php';
\add_action('plugins_loaded', array(Plugin::class, 'init'));
\register_activation_hook(__FILE__, array(Plugin::class, 'activation'));
\register_deactivation_hook(__FILE__, array(Plugin::class, 'deactivation'));
// Uninstall runs from uninstall.php, which WordPress includes without loading this file.
