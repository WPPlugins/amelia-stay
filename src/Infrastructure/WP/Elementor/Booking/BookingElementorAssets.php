<?php

/**
 * Asset registration and localization for the Elementor Booking Form widget.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Elementor\Booking;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\WP\Access\Capabilities;
use AmeliaStay\Infrastructure\WP\Asset\BuiltAssets;
use AmeliaStay\Infrastructure\WP\Frontend\FrontendAssets;
use AmeliaStay\Infrastructure\WP\Translations\Block\BookingBlockLabels;
/**
 * Registers Elementor preview stylesheets, editor panel script/styles, and localized config.
 */
final class BookingElementorAssets
{
    /**
     * @var FrontendAssets
     */
    private FrontendAssets $frontend_assets;
    /**
     * Elementor editor script handle.
     *
     * @var string
     */
    public const EDITOR_SCRIPT_HANDLE = 'ameliastay-booking-elementor-editor';
    /**
     * Elementor editor stylesheet handle.
     *
     * @var string
     */
    public const EDITOR_STYLE_HANDLE = 'ameliastay-booking-elementor-editor';
    /**
     * Elementor preview iframe stylesheet handle.
     *
     * @var string
     */
    public const PREVIEW_STYLE_HANDLE = 'ameliastay-booking-elementor-preview';
    /**
     * Script dependencies for the Elementor editor panel integration.
     *
     * @var list<string>
     */
    public const EDITOR_DEPENDENCIES = array('elementor-editor');
    /**
     * Constructor.
     *
     * @param FrontendAssets $frontend_assets Booking form asset registrar.
     */
    public function __construct(FrontendAssets $frontend_assets)
    {
        $this->frontend_assets = $frontend_assets;
    }
    /**
     * Register booking frontend styles and the Elementor preview stylesheet.
     *
     * @return list<string> Registered frontend booking stylesheet handles.
     */
    public function register_styles(): array
    {
        $booking_styles = $this->frontend_assets->register_styles();
        $dist_path = $this->dist_path();
        $dist_url = BuiltAssets::url($dist_path);
        $version = $this->version($dist_path);
        if (\file_exists($dist_path . '/assets/elementor-preview.css') && \function_exists('wp_register_style')) {
            \wp_register_style(self::PREVIEW_STYLE_HANDLE, $dist_url . '/assets/elementor-preview.css', $booking_styles, $version);
        }
        return $booking_styles;
    }
    /**
     * Enqueue booking frontend styles and the Elementor preview stylesheet inside the preview iframe.
     */
    public function enqueue_preview_styles(): void
    {
        $booking_styles = $this->register_styles();
        $dist_path = $this->dist_path();
        foreach ($booking_styles as $handle) {
            \wp_enqueue_style($handle);
        }
        if (\file_exists($dist_path . '/assets/elementor-preview.css')) {
            \wp_enqueue_style(self::PREVIEW_STYLE_HANDLE);
        }
    }
    /**
     * Register and enqueue the Elementor editor panel script, stylesheet, and localized config.
     */
    public function enqueue_editor_assets(): void
    {
        $dist_path = $this->dist_path();
        $dist_url = BuiltAssets::url($dist_path);
        $version = $this->version($dist_path);
        if (\file_exists($dist_path . '/assets/elementor-editor.css')) {
            \wp_enqueue_style(self::EDITOR_STYLE_HANDLE, $dist_url . '/assets/elementor-editor.css', array(), $version);
        }
        if (!\file_exists($dist_path . '/elementor.js')) {
            return;
        }
        \wp_register_script(self::EDITOR_SCRIPT_HANDLE, $dist_url . '/elementor.js', self::EDITOR_DEPENDENCIES, $version, array('in_footer' => \true));
        self::localize_editor();
        \wp_enqueue_script(self::EDITOR_SCRIPT_HANDLE);
    }
    /**
     * Inject localized labels and REST config onto the registered Elementor editor script.
     */
    public static function localize_editor(): void
    {
        if (!\function_exists('wp_script_is') && !\function_exists('AmeliaStayVendor\wp_script_is') || !\wp_script_is(self::EDITOR_SCRIPT_HANDLE, 'registered')) {
            return;
        }
        $properties_url = \current_user_can(Capabilities::MANAGE_PROPERTIES) ? \admin_url('admin.php?page=ameliastay-property') : '';
        $config = array('restUrl' => \rest_url(\AMELIA_STAY_REST_NAMESPACE . '/'), 'nonce' => \wp_create_nonce('wp_rest'), 'propertiesUrl' => $properties_url, 'labels' => BookingBlockLabels::all(), 'keywords' => BookingBlockLabels::keywords());
        \wp_add_inline_script(self::EDITOR_SCRIPT_HANDLE, 'window.ameliaStayBookingBlock = ' . (string) \wp_json_encode($config, \JSON_HEX_TAG | \JSON_HEX_AMP) . ';', 'before');
    }
    /**
     * Directory that holds the built block/builder assets.
     */
    public function dist_path(): string
    {
        return (string) \apply_filters('ameliastay_blocks_asset_dist_path', \AMELIA_STAY_PATH . '/packages/blocks/dist');
    }
    /**
     * Build version from `asset-version.txt`, or plugin version when absent.
     *
     * @param string $dist_path Block build directory.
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
