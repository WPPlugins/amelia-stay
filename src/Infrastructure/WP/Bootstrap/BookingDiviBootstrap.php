<?php

/**
 * Registers the Divi 5 `ameliastay/divi-booking` and `ameliastay/divi-accommodation` modules and Visual Builder assets.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Bootstrap;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\Container\ContainerFactory;
use AmeliaStay\Infrastructure\WP\Divi\Accommodation\AccommodationDiviModule;
use AmeliaStay\Infrastructure\WP\Divi\Booking\BookingDiviAssets;
use AmeliaStay\Infrastructure\WP\Divi\Booking\BookingDiviDependency;
use AmeliaStay\Infrastructure\WP\Divi\Booking\BookingDiviModule;
use AmeliaStay\Infrastructure\WP\Frontend\FrontendAssets;
use AmeliaStay\Infrastructure\WP\Translations\Block\BookingBlockLabels;
use ET\Builder\Framework\DependencyManagement\Interfaces\DependencyInterface;
use ET\Builder\Packages\ModuleLibrary\ModuleRegistration;
use AmeliaStayVendor\Psr\Log\LoggerInterface;
use Throwable;
/**
 * Registers Divi 5 hooks lazily without booting DI or requiring Divi 5 to be active.
 */
final class BookingDiviBootstrap
{
    /**
     * Register Divi 5 dependency tree, Visual Builder asset, and inline config hooks.
     */
    public static function register_hooks(): void
    {
        \add_action('divi_module_library_modules_dependency_tree', array(self::class, 'register_dependency'));
        \add_action('et_fb_framework_loaded', array(self::class, 'register_visual_builder_assets'), 5);
        \add_action('divi_visual_builder_assets_before_enqueue_scripts', array(self::class, 'register_visual_builder_assets'));
        \add_action('wp_enqueue_scripts', array(self::class, 'enqueue_visual_builder_styles'));
        \add_action('wp_head', array(self::class, 'print_visual_builder_config'), 1);
    }
    /**
     * Add the booking module dependency to Divi 5's module library tree when Divi 5 is active.
     *
     * @param mixed $dependency_tree Divi 5 dependency tree instance.
     */
    public static function register_dependency($dependency_tree): void
    {
        if (!BookingDiviAssets::is_divi_5_enabled() || !\interface_exists(DependencyInterface::class) || !\is_object($dependency_tree) || !\method_exists($dependency_tree, 'add_dependency')) {
            return;
        }
        $dependency_tree->add_dependency(new BookingDiviDependency());
    }
    /**
     * Register the `ameliastay/divi-booking` and `ameliastay/divi-accommodation` modules on `init`.
     */
    public static function register_module(): void
    {
        if (!BookingDiviAssets::is_divi_5_enabled() || !\class_exists(ModuleRegistration::class)) {
            return;
        }
        try {
            (new FrontendAssets())->register_styles();
            $labels = BookingBlockLabels::all();
            ModuleRegistration::register_module(BookingDiviModule::metadata_path(), array('title' => $labels['diviModuleTitle'], 'titles' => $labels['diviModulePluralTitle'], 'render_callback' => array(self::class, 'render')));
            ModuleRegistration::register_module(AccommodationDiviModule::metadata_path(), array('title' => $labels['diviAccommodationModuleTitle'], 'titles' => $labels['diviAccommodationModulePluralTitle'], 'render_callback' => array(self::class, 'render_accommodation')));
        } catch (Throwable $exception) {
            self::log($exception);
        }
    }
    /**
     * Register Visual Builder script and stylesheet packages before Divi enqueues assets.
     */
    public static function register_visual_builder_assets(): void
    {
        try {
            (new BookingDiviAssets(new FrontendAssets()))->register_visual_builder_package();
        } catch (Throwable $exception) {
            self::log($exception);
        }
    }
    /**
     * Enqueue booking styles inside the Divi 5 Visual Builder canvas head.
     */
    public static function enqueue_visual_builder_styles(): void
    {
        if (!BookingDiviAssets::is_visual_builder_active()) {
            return;
        }
        try {
            (new BookingDiviAssets(new FrontendAssets()))->enqueue_visual_builder_styles();
        } catch (Throwable $exception) {
            self::log($exception);
        }
    }
    /**
     * Print localized editor config into the Visual Builder page head.
     */
    public static function print_visual_builder_config(): void
    {
        BookingDiviAssets::print_visual_builder_config();
    }
    /**
     * Render callback for the Divi 5 dynamic booking form module.
     *
     * @param mixed $attrs    Module attributes.
     * @param mixed $content  Inner content (unused for dynamic booking form).
     * @param mixed $block    Parsed WP_Block instance.
     * @param mixed $elements Divi ModuleElements helper.
     */
    public static function render($attrs, $content = '', $block = null, $elements = null): string
    {
        unset($content);
        try {
            $normalized_attrs = \is_array($attrs) ? $attrs : array();
            $module = ContainerFactory::get_container()->get(BookingDiviModule::class);
            $html = $module->render($normalized_attrs);
            return BookingDiviDependency::render_shell($normalized_attrs, $html, $block, $elements);
        } catch (Throwable $exception) {
            self::log($exception);
            return '';
        }
    }
    /**
     * Render callback for the Divi 5 dynamic accommodation page module.
     *
     * @param mixed $attrs    Module attributes.
     * @param mixed $content  Inner content (unused for dynamic accommodation page).
     * @param mixed $block    Parsed WP_Block instance.
     * @param mixed $elements Divi ModuleElements helper.
     */
    public static function render_accommodation($attrs, $content = '', $block = null, $elements = null): string
    {
        unset($content);
        try {
            $normalized_attrs = \is_array($attrs) ? $attrs : array();
            $module = ContainerFactory::get_container()->get(AccommodationDiviModule::class);
            $html = $module->render($normalized_attrs);
            return BookingDiviDependency::render_shell($normalized_attrs, $html, $block, $elements);
        } catch (Throwable $exception) {
            self::log($exception);
            return '';
        }
    }
    /**
     * Log a failed Divi module operation without breaking the page.
     *
     * @param Throwable $exception Failure.
     */
    private static function log(Throwable $exception): void
    {
        try {
            ContainerFactory::get_container()->get(LoggerInterface::class)->error('Amelia Stay: Divi booking module failed', array('exception' => $exception));
        } catch (Throwable $_) {
            \wp_trigger_error(__METHOD__, \esc_html__('Amelia Stay: Divi booking module failed', 'amelia-stay'));
        }
    }
}
