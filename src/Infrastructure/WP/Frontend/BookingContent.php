<?php

/**
 * Detects whether post content renders a public booking form.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Frontend;

defined( 'ABSPATH' ) || exit;

/**
 * Shared detection for `[ameliastay_booking]`, `ameliastay/booking`, Divi 5 `ameliastay/divi-booking`, and Elementor `ameliastay_booking`.
 */
final class BookingContent
{
    /**
     * Registered Gutenberg block name.
     *
     * @var string
     */
    public const BLOCK_NAME = 'ameliastay/booking';
    /**
     * Registered Gutenberg accommodation page block name.
     *
     * @var string
     */
    public const ACCOMMODATION_BLOCK_NAME = 'ameliastay/accommodation';
    /**
     * Registered Divi 5 module name.
     *
     * @var string
     */
    public const DIVI_MODULE_NAME = 'ameliastay/divi-booking';
    /**
     * Registered Divi 5 accommodation page module name.
     *
     * @var string
     */
    public const ACCOMMODATION_DIVI_MODULE_NAME = 'ameliastay/divi-accommodation';
    /**
     * Registered Elementor widget name.
     *
     * @var string
     */
    public const ELEMENTOR_WIDGET_NAME = 'ameliastay_booking';
    /**
     * Registered Elementor accommodation page widget name.
     *
     * @var string
     */
    public const ACCOMMODATION_ELEMENTOR_WIDGET_NAME = 'ameliastay_accommodation';
    /**
     * Post meta key marking Elementor builder mode.
     *
     * @var string
     */
    public const ELEMENTOR_EDIT_MODE_META = '_elementor_edit_mode';
    /**
     * Post meta key holding serialized Elementor elements JSON.
     *
     * @var string
     */
    public const ELEMENTOR_DATA_META = '_elementor_data';
    /**
     * Whether post content contains the booking shortcode, Gutenberg block, or Divi 5 module.
     *
     * @param string $content Post content.
     */
    public static function has_form(string $content): bool
    {
        if (\has_shortcode($content, \AmeliaStay\Infrastructure\WP\Frontend\BookingShortcode::TAG) || \has_shortcode($content, \AmeliaStay\Infrastructure\WP\Frontend\BookingShortcode::ACCOMMODATION_TAG)) {
            return \true;
        }
        foreach (array(self::BLOCK_NAME, self::ACCOMMODATION_BLOCK_NAME, self::DIVI_MODULE_NAME, self::ACCOMMODATION_DIVI_MODULE_NAME) as $block_name) {
            if (self::has_serialized_block($content, $block_name)) {
                return \true;
            }
        }
        return \false;
    }
    /**
     * Detect a serialized Gutenberg or Divi 5 block in post content.
     *
     * @param string $content    Post content.
     * @param string $block_name Registered block name.
     */
    private static function has_serialized_block(string $content, string $block_name): bool
    {
        if (\function_exists('has_block')) {
            return \has_block($block_name, $content);
        }
        return strpos($content, '<!-- wp:' . $block_name . ' ') !== \false || strpos($content, '<!-- wp:' . $block_name . '/-->') !== \false;
    }
    /**
     * Whether a post renders a booking form via content (shortcode/block) or Elementor widget metadata.
     *
     * @param \WP_Post $post WordPress post.
     */
    public static function has_post_form(\WP_Post $post): bool
    {
        if (self::has_form($post->post_content)) {
            return \true;
        }
        if (!\function_exists('get_post_meta') && !\function_exists('AmeliaStayVendor\get_post_meta')) {
            return \false;
        }
        if ('builder' !== \get_post_meta($post->ID, self::ELEMENTOR_EDIT_MODE_META, \true)) {
            return \false;
        }
        return self::has_elementor_widget(\get_post_meta($post->ID, self::ELEMENTOR_DATA_META, \true));
    }
    /**
     * Whether serialized or decoded Elementor element data contains an `ameliastay_booking` widget.
     *
     * @param mixed $data Serialized Elementor JSON or decoded element tree.
     */
    public static function has_elementor_widget($data): bool
    {
        $nodes = self::decode_elementor_data($data);
        if (null === $nodes) {
            return \false;
        }
        $stack = array($nodes);
        while (array() !== $stack) {
            $node = \array_pop($stack);
            if (!\is_array($node)) {
                continue;
            }
            $widget_type = (string) ($node['widgetType'] ?? '');
            if ('widget' === ($node['elType'] ?? '') && (self::ELEMENTOR_WIDGET_NAME === $widget_type || self::ACCOMMODATION_ELEMENTOR_WIDGET_NAME === $widget_type)) {
                return \true;
            }
            self::push_elementor_children($node, $stack);
        }
        return \false;
    }
    /**
     * Normalize Elementor JSON or decoded arrays before tree traversal.
     *
     * @param mixed $data Raw Elementor data.
     * @return array<mixed>|null
     */
    private static function decode_elementor_data($data): ?array
    {
        if (\is_string($data)) {
            if ('' === \trim($data) || strpos($data, self::ELEMENTOR_WIDGET_NAME) === \false && strpos($data, self::ACCOMMODATION_ELEMENTOR_WIDGET_NAME) === \false) {
                return null;
            }
            $data = \json_decode($data, \true);
        }
        return \is_array($data) ? $data : null;
    }
    /**
     * Queue child nodes of an Elementor container or root element list.
     *
     * @param array<mixed>      $node  Element node or list.
     * @param array<int, mixed> $stack Traversal stack.
     */
    private static function push_elementor_children(array $node, array &$stack): void
    {
        $children = isset($node['elType']) ? $node['elements'] ?? null : $node;
        if (!\is_array($children)) {
            return;
        }
        foreach ($children as $child) {
            $stack[] = $child;
        }
    }
}
