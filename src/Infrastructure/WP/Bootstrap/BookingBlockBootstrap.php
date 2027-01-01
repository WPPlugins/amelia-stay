<?php

/**
 * Registers the Gutenberg `ameliastay/booking` and `ameliastay/accommodation` blocks and category.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Bootstrap;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\Container\ContainerFactory;
use AmeliaStay\Infrastructure\WP\Block\Accommodation\AccommodationBlock;
use AmeliaStay\Infrastructure\WP\Block\Booking\BookingBlock;
use AmeliaStay\Infrastructure\WP\Block\Booking\BookingBlockAssets;
use AmeliaStay\Infrastructure\WP\Frontend\FrontendAssets;
use AmeliaStay\Infrastructure\WP\Translations\Block\BookingBlockLabels;
use AmeliaStayVendor\Psr\Log\LoggerInterface;
use Throwable;
/**
 * Registers block metadata and editor localization hooks without booting DI eagerly.
 */
final class BookingBlockBootstrap
{
    /**
     * Register block category, block types, and block editor localization hooks.
     */
    public static function register_hooks(): void
    {
        \add_filter('block_categories_all', array(self::class, 'register_category'), 10, 1);
        \add_action('init', array(self::class, 'register_block'));
        \add_action('enqueue_block_editor_assets', array(BookingBlockAssets::class, 'localize_editor'));
    }
    /**
     * Ensure the Amelia Stay block category is registered once.
     *
     * @param array<int, array<string, mixed>> $categories Existing block categories.
     * @return array<int, array<string, mixed>>
     */
    public static function register_category(array $categories): array
    {
        foreach ($categories as $category) {
            if (\is_array($category) && BookingBlock::CATEGORY === ($category['slug'] ?? '')) {
                return $categories;
            }
        }
        $categories[] = array('slug' => BookingBlock::CATEGORY, 'title' => \__('Amelia Stay', 'amelia-stay'));
        return $categories;
    }
    /**
     * Register the `ameliastay/booking` and `ameliastay/accommodation` blocks from their `block.json` metadata.
     */
    public static function register_block(): void
    {
        if (!\function_exists('register_block_type') && !\function_exists('AmeliaStayVendor\register_block_type')) {
            return;
        }
        $style_handles = (new BookingBlockAssets(new FrontendAssets()))->register();
        $labels = BookingBlockLabels::all();
        $keywords = BookingBlockLabels::keywords();
        \register_block_type(BookingBlock::metadata_path(), array('title' => $labels['blockTitle'], 'description' => $labels['blockDescription'], 'keywords' => $keywords, 'style' => $style_handles, 'render_callback' => array(self::class, 'render')));
        \register_block_type(AccommodationBlock::metadata_path(), array('title' => $labels['accommodationBlockTitle'], 'description' => $labels['accommodationBlockDescription'], 'keywords' => $keywords, 'style' => $style_handles, 'render_callback' => array(self::class, 'render_accommodation')));
    }
    /**
     * Render callback for the dynamic booking form block.
     *
     * @param array<string, mixed> $attributes Block attributes.
     */
    public static function render($attributes): string
    {
        try {
            $container = ContainerFactory::get_container();
            $block = $container->get(BookingBlock::class);
            return $block->render(\is_array($attributes) ? $attributes : array());
        } catch (Throwable $exception) {
            self::log($exception);
            return '';
        }
    }
    /**
     * Render callback for the dynamic accommodation page block.
     *
     * @param array<string, mixed> $attributes Block attributes.
     */
    public static function render_accommodation($attributes): string
    {
        try {
            $container = ContainerFactory::get_container();
            $block = $container->get(AccommodationBlock::class);
            return $block->render(\is_array($attributes) ? $attributes : array());
        } catch (Throwable $exception) {
            self::log($exception);
            return '';
        }
    }
    /**
     * Log a failed block render without breaking the page.
     *
     * @param Throwable $exception Failure.
     */
    private static function log(Throwable $exception): void
    {
        try {
            ContainerFactory::get_container()->get(LoggerInterface::class)->error('Amelia Stay: booking block failed', array('exception' => $exception));
        } catch (Throwable $_) {
            \wp_trigger_error(__METHOD__, \esc_html__('Amelia Stay: booking block failed', 'amelia-stay'));
        }
    }
}
