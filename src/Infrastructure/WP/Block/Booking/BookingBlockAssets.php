<?php

/**
 * Asset registration and localization for the Gutenberg Booking Form block.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Block\Booking;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\WP\Access\Capabilities;
use AmeliaStay\Infrastructure\WP\Asset\BuiltAssets;
use AmeliaStay\Infrastructure\WP\Block\Accommodation\AccommodationBlock;
use AmeliaStay\Infrastructure\WP\Frontend\FrontendAssets;
use AmeliaStay\Infrastructure\WP\Translations\Block\BookingBlockLabels;
/**
 * Registers the block editor script, editor stylesheet, and localized editor configuration.
 */
final class BookingBlockAssets
{
    /**
     * @var FrontendAssets
     */
    private FrontendAssets $frontend_assets;
    /**
     * Block editor script handle (referenced in `block.json`).
     *
     * @var string
     */
    public const EDITOR_SCRIPT_HANDLE = 'ameliastay-booking-block-editor';
    /**
     * Block editor stylesheet handle (referenced in `block.json`).
     *
     * @var string
     */
    public const EDITOR_STYLE_HANDLE = 'ameliastay-booking-block-editor';
    /**
     * WordPress block editor script dependencies.
     *
     * @var list<string>
     */
    public const EDITOR_DEPENDENCIES = array('wp-blocks', 'wp-block-editor', 'wp-components', 'wp-element', 'wp-i18n', 'wp-server-side-render');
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
     * Register booking styles, block editor script, and block editor stylesheet.
     *
     * @return list<string> Registered frontend booking stylesheet handles.
     */
    public function register(): array
    {
        $booking_styles = $this->frontend_assets->register_styles();
        $dist_path = $this->dist_path();
        $dist_url = BuiltAssets::url($dist_path);
        $version = $this->version($dist_path);
        if (\file_exists($dist_path . '/booking.js')) {
            \wp_register_script(self::EDITOR_SCRIPT_HANDLE, $dist_url . '/booking.js', self::EDITOR_DEPENDENCIES, $version, array('in_footer' => \true));
        }
        if (\file_exists($dist_path . '/assets/booking-editor.css')) {
            \wp_register_style(self::EDITOR_STYLE_HANDLE, $dist_url . '/assets/booking-editor.css', $booking_styles, $version);
        }
        return $booking_styles;
    }
    /**
     * Inject localized labels and REST config only when block editor assets are loaded.
     */
    public static function localize_editor(): void
    {
        if (!\function_exists('wp_script_is') && !\function_exists('AmeliaStayVendor\wp_script_is') || !\wp_script_is(self::EDITOR_SCRIPT_HANDLE, 'registered')) {
            return;
        }
        $properties_url = \current_user_can(Capabilities::MANAGE_PROPERTIES) ? \admin_url('admin.php?page=ameliastay-property') : '';
        $config = array('restUrl' => \rest_url(\AMELIA_STAY_REST_NAMESPACE . '/'), 'previewUrl' => \rest_url('wp/v2/block-renderer/' . \AmeliaStay\Infrastructure\WP\Block\Booking\BookingBlock::NAME), 'accommodationPreviewUrl' => \rest_url('wp/v2/block-renderer/' . AccommodationBlock::NAME), 'nonce' => \wp_create_nonce('wp_rest'), 'propertiesUrl' => $properties_url, 'labels' => BookingBlockLabels::all(), 'keywords' => BookingBlockLabels::keywords());
        \wp_add_inline_script(self::EDITOR_SCRIPT_HANDLE, 'window.ameliaStayBookingBlock = ' . (string) \wp_json_encode($config, \JSON_HEX_TAG | \JSON_HEX_AMP) . ';', 'before');
    }
    /**
     * Directory that holds the built block assets.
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
