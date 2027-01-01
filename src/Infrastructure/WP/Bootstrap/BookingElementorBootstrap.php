<?php

/**
 * Registers the Elementor `ameliastay_booking` and `ameliastay_accommodation` widgets, category, and assets.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Bootstrap;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\Container\ContainerFactory;
use AmeliaStay\Infrastructure\WP\Elementor\Accommodation\AccommodationElementorRenderer;
use AmeliaStay\Infrastructure\WP\Elementor\Accommodation\AccommodationElementorWidget;
use AmeliaStay\Infrastructure\WP\Elementor\Booking\BookingElementorAssets;
use AmeliaStay\Infrastructure\WP\Elementor\Booking\BookingElementorRenderer;
use AmeliaStay\Infrastructure\WP\Elementor\Booking\BookingElementorWidget;
use AmeliaStay\Infrastructure\WP\Frontend\FrontendAssets;
use Elementor\Plugin;
use Elementor\Widget_Base;
use AmeliaStayVendor\Psr\Log\LoggerInterface;
use Throwable;
/**
 * Registers Elementor hooks lazily without booting DI or requiring Elementor to be active.
 */
final class BookingElementorBootstrap
{
    /**
     * Register Elementor integration hooks.
     */
    public static function register_hooks(): void
    {
        \add_action('elementor/elements/categories_registered', array(self::class, 'register_category'));
        \add_action('elementor/widgets/register', array(self::class, 'register_widget'));
        \add_action('elementor/frontend/after_register_styles', array(self::class, 'register_styles'));
        \add_action('elementor/preview/enqueue_styles', array(self::class, 'enqueue_preview_styles'));
        \add_action('elementor/editor/after_enqueue_scripts', array(self::class, 'enqueue_editor_assets'));
    }
    /**
     * Register the Amelia Stay widget category when Elementor elements load.
     *
     * @param mixed $elements_manager Elementor elements manager.
     */
    public static function register_category($elements_manager): void
    {
        if (!\is_object($elements_manager) || !\method_exists($elements_manager, 'add_category')) {
            return;
        }
        $elements_manager->add_category(BookingElementorRenderer::CATEGORY, array('title' => \__('Amelia Stay', 'amelia-stay'), 'icon' => BookingElementorRenderer::ICON));
    }
    /**
     * Register the booking form and accommodation page widgets only when Elementor's base widget class exists.
     *
     * @param mixed $widgets_manager Elementor widgets manager.
     */
    public static function register_widget($widgets_manager): void
    {
        if (!\class_exists(Widget_Base::class) || !\is_object($widgets_manager) || !\method_exists($widgets_manager, 'register')) {
            return;
        }
        self::register_styles();
        $widgets_manager->register(new BookingElementorWidget());
        $widgets_manager->register(new AccommodationElementorWidget());
    }
    /**
     * Register booking frontend styles and Elementor preview styles.
     *
     * @return list<string>
     */
    public static function register_styles(): array
    {
        return (new BookingElementorAssets(new FrontendAssets()))->register_styles();
    }
    /**
     * Return widget style dependencies, adding preview chrome styles in edit mode.
     *
     * @return list<string>
     */
    public static function style_depends(): array
    {
        $handles = self::register_styles();
        if (self::is_edit_mode() && \function_exists('wp_style_is') && \wp_style_is(BookingElementorAssets::PREVIEW_STYLE_HANDLE, 'registered')) {
            $handles[] = BookingElementorAssets::PREVIEW_STYLE_HANDLE;
        }
        return $handles;
    }
    /**
     * Enqueue booking and preview styles inside Elementor's preview iframe.
     */
    public static function enqueue_preview_styles(): void
    {
        (new BookingElementorAssets(new FrontendAssets()))->enqueue_preview_styles();
    }
    /**
     * Enqueue the Elementor editor panel script, stylesheet, and localized config.
     */
    public static function enqueue_editor_assets(): void
    {
        (new BookingElementorAssets(new FrontendAssets()))->enqueue_editor_assets();
    }
    /**
     * Whether Elementor is currently rendering in editor mode.
     */
    public static function is_edit_mode(): bool
    {
        return \class_exists(Plugin::class) && null !== Plugin::$instance && null !== Plugin::$instance->editor && Plugin::$instance->editor->is_edit_mode();
    }
    /**
     * Render callback delegated from `BookingElementorWidget::render()`.
     *
     * @param mixed $settings Widget settings.
     */
    public static function render($settings): string
    {
        try {
            $renderer = ContainerFactory::get_container()->get(BookingElementorRenderer::class);
            return $renderer->render(\is_array($settings) ? $settings : array(), self::is_edit_mode());
        } catch (Throwable $exception) {
            self::log($exception);
            return '';
        }
    }
    /**
     * Render callback delegated from `AccommodationElementorWidget::render()`.
     *
     * @param mixed $settings Widget settings.
     */
    public static function render_accommodation($settings): string
    {
        try {
            $renderer = ContainerFactory::get_container()->get(AccommodationElementorRenderer::class);
            return $renderer->render(\is_array($settings) ? $settings : array(), self::is_edit_mode());
        } catch (Throwable $exception) {
            self::log($exception);
            return '';
        }
    }
    /**
     * Log a failed Elementor widget render without breaking the page.
     *
     * @param Throwable $exception Failure.
     */
    private static function log(Throwable $exception): void
    {
        try {
            ContainerFactory::get_container()->get(LoggerInterface::class)->error('Amelia Stay: Elementor booking widget failed', array('exception' => $exception));
        } catch (Throwable $_) {
            \wp_trigger_error(__METHOD__, \esc_html__('Amelia Stay: Elementor booking widget failed', 'amelia-stay'));
        }
    }
}
