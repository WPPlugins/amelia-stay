<?php

/**
 * Registers the guest booking shortcode.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Bootstrap;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\Container\ContainerFactory;
use AmeliaStay\Infrastructure\WP\Frontend\BookingContent;
use AmeliaStay\Infrastructure\WP\Frontend\BookingShortcode;
use AmeliaStay\Infrastructure\WP\Frontend\FrontendAssets;
use AmeliaStayVendor\Psr\Log\LoggerInterface;
use Throwable;
/**
 * Adds `[ameliastay_booking]` on `init` and loads its styles early on pages that use it.
 *
 * The shortcode service is resolved only when a page actually renders the shortcode,
 * so other requests build nothing.
 */
final class BookingShortcodeBootstrap
{
    /**
     * Register the init hook.
     */
    public static function register_hooks(): void
    {
        // After Plugin::init (10), which settles whether Pro's booking build is used.
        \add_action('plugins_loaded', array(self::class, 'register_booking_module'), 11);
        \add_action('init', array(self::class, 'register_shortcode'));
        \add_action('wp_enqueue_scripts', array(self::class, 'enqueue_styles'));
        \add_action('template_redirect', array(self::class, 'send_referrer_policy'));
        \add_action('template_redirect', array(self::class, 'prevent_page_cache'), 0);
        \add_action('wp_head', array(self::class, 'print_referrer_policy'), 1);
    }
    /**
     * Register the booking script module on front-end requests before WordPress registers its own
     * script modules (it does that when it sets up its script registry, during `init` on a normal
     * request), so that the module is printed first on WordPress 6.7 and 6.8 and its stores exist
     * when hydration starts. FrontendAssets::register_booking_module() explains why.
     */
    public static function register_booking_module(): void
    {
        if (\is_admin()) {
            return;
        }
        try {
            ContainerFactory::get_container()->get(FrontendAssets::class)->register_booking_module();
        } catch (Throwable $exception) {
            self::log($exception);
        }
    }
    /**
     * Put the form's stylesheets in the head when the page being shown has the shortcode.
     *
     * Styles enqueued while the shortcode renders are printed in the footer on classic themes,
     * which shows the form unstyled for a moment.
     */
    public static function enqueue_styles(): void
    {
        if (!self::renders_booking_form()) {
            return;
        }
        try {
            ContainerFactory::get_container()->get(FrontendAssets::class)->enqueue_styles();
        } catch (Throwable $exception) {
            self::log($exception);
        }
    }
    /** Booking forms and token-bearing return pages contain live guest state. */
    public static function prevent_page_cache(): void
    {
        if (self::needs_referrer_policy()) {
            \AmeliaStay\Infrastructure\WP\Cache\BookingCacheControl::prevent_page_cache();
        }
    }
    /** Set the origin-only cross-origin referrer before rendering gateway scripts. */
    public static function send_referrer_policy(): void
    {
        if (self::needs_referrer_policy() && !headers_sent()) {
            header('Referrer-Policy: strict-origin-when-cross-origin');
        }
    }
    /** The early meta policy also protects responses served from page caches. */
    public static function print_referrer_policy(): void
    {
        if (self::needs_referrer_policy()) {
            echo '<meta name="referrer" content="' . \esc_attr('strict-origin-when-cross-origin') . '">';
        }
    }
    /** Include fallback destinations carrying the token, even without a shortcode. */
    private static function needs_referrer_policy(): bool
    {
        return self::renders_booking_form() || '' !== (string) filter_input(\INPUT_GET, 'amst_confirmation', \FILTER_UNSAFE_RAW);
    }
    /** Whether the current singular page visibly renders a booking form. */
    private static function renders_booking_form(): bool
    {
        $post = \is_singular() ? \get_post() : null;
        return $post instanceof \WP_Post && !\post_password_required($post) && BookingContent::has_post_form($post);
    }
    /**
     * Register the shortcode.
     */
    public static function register_shortcode(): void
    {
        \add_shortcode(BookingShortcode::TAG, array(self::class, 'render'));
        \add_shortcode(BookingShortcode::ACCOMMODATION_TAG, array(self::class, 'render_accommodation'));
    }
    /**
     * Shortcode callback.
     *
     * @param array<string, mixed>|string $attributes Shortcode attributes ('' when none are given).
     * @return string HTML; empty when the form could not be built.
     */
    public static function render($attributes): string
    {
        return self::render_form($attributes, BookingShortcode::TAG);
    }
    /**
     * Accommodation shortcode callback.
     *
     * @param array<string,mixed>|string $attributes Shortcode attributes.
     */
    public static function render_accommodation($attributes): string
    {
        return self::render_form($attributes, BookingShortcode::ACCOMMODATION_TAG);
    }
    /**
     * Both tags use the same service instance and duplicate-form guard.
     *
     * @param array<string,mixed>|string $attributes Shortcode attributes.
     * @param string                     $tag Booking entry point.
     */
    private static function render_form($attributes, string $tag): string
    {
        try {
            $container = ContainerFactory::get_container();
            $shortcode = $container->get(BookingShortcode::class);
            return $shortcode->render(\is_array($attributes) ? $attributes : '', $tag);
        } catch (Throwable $exception) {
            self::log($exception);
            return '';
        }
    }
    /**
     * Log a failed render without breaking the page.
     *
     * @param Throwable $exception Failure.
     */
    private static function log(Throwable $exception): void
    {
        try {
            ContainerFactory::get_container()->get(LoggerInterface::class)->error('Amelia Stay: booking shortcode failed', array('exception' => $exception));
        } catch (Throwable $_) {
            \wp_trigger_error(__METHOD__, \esc_html__('Amelia Stay: booking shortcode failed', 'amelia-stay'));
        }
    }
}
