<?php

/**
 * Asset registration and localization for the Divi 5 Booking Form module.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Divi\Booking;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\WP\Access\Capabilities;
use AmeliaStay\Infrastructure\WP\Asset\BuiltAssets;
use AmeliaStay\Infrastructure\WP\Block\Accommodation\AccommodationBlock;
use AmeliaStay\Infrastructure\WP\Block\Booking\BookingBlock;
use AmeliaStay\Infrastructure\WP\Frontend\FrontendAssets;
use AmeliaStay\Infrastructure\WP\Translations\Block\BookingBlockLabels;
use ET\Builder\VisualBuilder\Assets\PackageBuildManager;
/**
 * Registers the Divi 5 Visual Builder script/style package, preview stylesheets, and localized config.
 */
final class BookingDiviAssets
{
    /**
     * @var FrontendAssets
     */
    private FrontendAssets $frontend_assets;
    /**
     * Divi 5 Visual Builder package identifier.
     *
     * @var string
     */
    public const PACKAGE_NAME = 'ameliastay-divi-booking-visual-builder';
    /**
     * Divi 5 Visual Builder script dependencies.
     *
     * @var list<string>
     */
    public const VB_DEPENDENCIES = array('react', 'divi-module-library', 'divi-vendor-wp-hooks');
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
     * Whether Divi 5 is active for the current theme/request.
     */
    public static function is_divi_5_enabled(): bool
    {
        return \function_exists('et_builder_d5_enabled') && (bool) \et_builder_d5_enabled();
    }
    /**
     * Whether Divi 5 Visual Builder is active for the current request.
     */
    public static function is_visual_builder_active(): bool
    {
        return self::is_divi_5_enabled() && \function_exists('et_core_is_fb_enabled') && (bool) \et_core_is_fb_enabled();
    }
    /**
     * Register the Visual Builder package with Divi 5's `PackageBuildManager`.
     */
    public function register_visual_builder_package(): void
    {
        if (!self::is_visual_builder_active() || !\class_exists(PackageBuildManager::class)) {
            return;
        }
        $dist_path = $this->dist_path();
        if (!\file_exists($dist_path . '/divi.js')) {
            return;
        }
        $booking_styles = $this->frontend_assets->register_styles();
        $dist_url = BuiltAssets::url($dist_path);
        $version = $this->version($dist_path);
        $package = array('name' => self::PACKAGE_NAME, 'version' => $version, 'script' => array('src' => $dist_url . '/divi.js', 'deps' => self::VB_DEPENDENCIES, 'enqueue_top_window' => \false, 'enqueue_app_window' => \true, 'args' => array('in_footer' => \true)));
        if (\file_exists($dist_path . '/assets/divi-editor.css')) {
            $package['style'] = array('src' => $dist_url . '/assets/divi-editor.css', 'deps' => $booking_styles, 'enqueue_top_window' => \true, 'enqueue_app_window' => \true);
        }
        PackageBuildManager::register_package_build($package);
    }
    /**
     * Enqueue booking form styles inside the Visual Builder canvas head.
     */
    public function enqueue_visual_builder_styles(): void
    {
        if (!self::is_visual_builder_active()) {
            return;
        }
        $this->frontend_assets->enqueue_styles();
    }
    /**
     * Build localized editor config shared with the Divi 5 Visual Builder UI.
     *
     * @return array<string, mixed>
     */
    public static function editor_config(): array
    {
        $properties_url = \current_user_can(Capabilities::MANAGE_PROPERTIES) ? \admin_url('admin.php?page=ameliastay-property') : '';
        return array('restUrl' => \rest_url(\AMELIA_STAY_REST_NAMESPACE . '/'), 'previewUrl' => \rest_url('wp/v2/block-renderer/' . BookingBlock::NAME), 'accommodationPreviewUrl' => \rest_url('wp/v2/block-renderer/' . AccommodationBlock::NAME), 'nonce' => \wp_create_nonce('wp_rest'), 'propertiesUrl' => $properties_url, 'labels' => BookingBlockLabels::all(), 'keywords' => BookingBlockLabels::keywords());
    }
    /**
     * Print localized config into the Visual Builder page head for `edit_posts` users.
     */
    public static function print_visual_builder_config(): void
    {
        if (!self::is_visual_builder_active() || !\current_user_can('edit_posts')) {
            return;
        }
        if (!\function_exists('wp_print_inline_script_tag') && !\function_exists('AmeliaStayVendor\wp_print_inline_script_tag')) {
            return;
        }
        $inline = 'window.ameliaStayBookingBlock = ' . (string) \wp_json_encode(self::editor_config(), \JSON_HEX_TAG | \JSON_HEX_AMP) . ';';
        \wp_print_inline_script_tag($inline);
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
