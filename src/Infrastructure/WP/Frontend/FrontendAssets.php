<?php

/**
 * Guest booking assets.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Frontend;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\WP\Asset\BuiltAssets;
use AmeliaStay\Infrastructure\Container\ContainerFactory;
/**
 * Loads the guest booking script module and stylesheets built in `packages/booking/dist`.
 *
 * `style.css` holds the structure the form needs to work and is always loaded; `theme.css` holds
 * its look (colors, borders, radii, type) and a theme that styles the form itself turns it off
 * with the `ameliastay_booking_enqueue_theme_styles` filter.
 */
final class FrontendAssets
{
    /**
     * Script module ID of the booking form.
     *
     * @var string
     */
    public const BOOKING_MODULE = '@ameliastay/booking';
    /**
     * Stylesheet handle of the form's structure.
     *
     * @var string
     */
    public const STYLE_HANDLE = 'ameliastay-booking';
    /**
     * Stylesheet handle of the form's look.
     *
     * @var string
     */
    public const THEME_STYLE_HANDLE = 'ameliastay-booking-theme';
    /**
     * Register the booking module without enqueuing it; WordPress ignores a second registration.
     *
     * BookingShortcodeBootstrap calls this right after the plugins have loaded, before WordPress
     * registers its own script modules. WordPress 6.5 to 6.8 print the enqueued modules in the
     * order they were registered, so the booking module comes first on the page. WordPress 6.7 and
     * 6.8 start hydrating one `setTimeout( 0 )` after `@wordpress/interactivity` is evaluated,
     * instead of on `DOMContentLoaded`. The browser runs module scripts in page order, so the runtime
     * is evaluated as part of the booking module's graph, and the form's stores are registered in
     * the same synchronous evaluation, before hydration can start.
     */
    public function register_booking_module(): void
    {
        $dist_path = $this->dist_path();
        \wp_register_script_module(self::BOOKING_MODULE, BuiltAssets::url($dist_path) . '/booking.js', array(array('id' => '@wordpress/interactivity')), $this->version($dist_path));
    }
    /**
     * Register and enqueue the booking module and the booking stylesheets.
     */
    public function enqueue_booking(): void
    {
        $this->register_booking_module();
        \wp_enqueue_script_module(self::BOOKING_MODULE);
        $this->enqueue_styles();
    }
    /**
     * Register the booking stylesheets without enqueuing them, returning registered handles.
     *
     * Used by the Gutenberg block registration so WordPress loads the stylesheets inside both
     * the block editor iframe and frontend block rendering.
     *
     * @return list<string>
     */
    public function register_styles(): array
    {
        $dist_path = $this->dist_path();
        $dist_url = BuiltAssets::url($dist_path);
        $version = $this->version($dist_path);
        if (!\file_exists($dist_path . '/assets/style.css')) {
            return array();
        }
        \wp_register_style(self::STYLE_HANDLE, $dist_url . '/assets/style.css', array(), $version);
        $handles = array(self::STYLE_HANDLE);
        if (\file_exists($dist_path . '/assets/theme.css') && \true === \apply_filters('ameliastay_booking_enqueue_theme_styles', \true)) {
            \wp_register_style(self::THEME_STYLE_HANDLE, $dist_url . '/assets/theme.css', array(self::STYLE_HANDLE), $version);
            $handles[] = self::THEME_STYLE_HANDLE;
        }
        return $handles;
    }
    /**
     * Enqueue the booking stylesheets.
     *
     * Called from `wp_enqueue_scripts` when the page content has the shortcode, so the styles
     * land in the head, and again when the shortcode renders (a no-op then; the fallback for
     * content WordPress does not hold, such as a page builder's).
     */
    public function enqueue_styles(): void
    {
        $dist_path = $this->dist_path();
        $dist_url = BuiltAssets::url($dist_path);
        $version = $this->version($dist_path);
        if (!\file_exists($dist_path . '/assets/style.css')) {
            return;
        }
        \wp_enqueue_style(self::STYLE_HANDLE, $dist_url . '/assets/style.css', array(), $version);
        if (\file_exists($dist_path . '/assets/theme.css') && \true === \apply_filters('ameliastay_booking_enqueue_theme_styles', \true)) {
            \wp_enqueue_style(self::THEME_STYLE_HANDLE, $dist_url . '/assets/theme.css', array(self::STYLE_HANDLE), $version);
        }
    }
    /**
     * Directory that holds the booking build.
     */
    public function dist_path(): string
    {
        $core_path = \AMELIA_STAY_PATH . '/packages/booking/dist';
        $filtered = (string) \apply_filters('ameliastay_booking_asset_dist_path', $core_path);
        return ContainerFactory::get_pro_compatibility()->asset_dist_path($filtered, $core_path);
    }
    /**
     * Build version from `asset-version.txt`, or the plugin version when the build has none.
     *
     * @param string $dist_path Booking build directory.
     */
    private function version(string $dist_path): string
    {
        $version_path = $dist_path . '/asset-version.txt';
        if (!\is_readable($version_path)) {
            return \AMELIA_STAY_VERSION;
        }
        $version = \trim((string) (new \SplFileObject($version_path))->fgets());
        return '' === $version ? \AMELIA_STAY_VERSION : $version;
    }
}
