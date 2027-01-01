<?php

/**
 * Shared attribute normalization for Gutenberg blocks, Elementor widgets, and Divi 5 modules.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Block;

defined( 'ABSPATH' ) || exit;

/**
 * Parses positive entity IDs, multi-ID type filters, Divi nested attributes, and block wrappers.
 */
final class BookingTargetAttributeParser
{
    /**
     * Accept a single positive integer ID only; treat `0`, lists, and invalid values as omitted.
     *
     * @param mixed $value Raw attribute value.
     */
    public static function positive_int($value): ?int
    {
        if (\is_int($value)) {
            return $value > 0 ? $value : null;
        }
        if (!\is_string($value)) {
            return null;
        }
        $trimmed = \trim($value);
        if ('' === $trimmed || 1 !== \preg_match('/^\d+$/', $trimmed)) {
            return null;
        }
        $digits = \ltrim($trimmed, '0');
        $parsed = (int) $trimmed;
        return $parsed > 0 && (string) $parsed === $digits ? $parsed : null;
    }
    /**
     * Parse one or more positive integer IDs into a deduplicated ascending list.
     *
     * Any non-positive or malformed member invalidates the list and yields an empty array.
     *
     * @param mixed $value Int, comma-separated string, or list of raw IDs.
     * @return list<int>
     */
    public static function positive_int_list($value): array
    {
        if (\is_int($value)) {
            return $value > 0 ? array($value) : array();
        }
        $parts = self::raw_list_items($value);
        if (array() === $parts) {
            return array();
        }
        $ids = array();
        foreach ($parts as $part) {
            $id = self::positive_int($part);
            if (null === $id) {
                return array();
            }
            $ids[] = $id;
        }
        $ids = \array_values(\array_unique($ids));
        \sort($ids, \SORT_NUMERIC);
        return $ids;
    }
    /**
     * Format a normalized list of positive IDs as a comma-separated shortcode attribute, or null when empty.
     *
     * @param mixed $value Raw list or comma-separated value.
     */
    public static function positive_int_csv($value): ?string
    {
        $ids = self::positive_int_list($value);
        return array() === $ids ? null : \implode(',', $ids);
    }
    /**
     * Unwrap Divi 5's nested attribute structure (`innerContent.desktop.value` etc.).
     *
     * @param mixed $attribute Raw Divi attribute entry.
     * @return mixed
     */
    public static function unwrap_divi_attribute($attribute)
    {
        if (!\is_array($attribute)) {
            return $attribute;
        }
        $inner = $attribute['innerContent'] ?? null;
        if (\is_array($inner)) {
            $desktop_inner = $inner['desktop'] ?? null;
            if (\is_array($desktop_inner) && \array_key_exists('value', $desktop_inner)) {
                return $desktop_inner['value'];
            }
            if (\array_key_exists('value', $inner)) {
                return $inner['value'];
            }
        }
        $desktop = $attribute['desktop'] ?? null;
        if (\is_array($desktop) && \array_key_exists('value', $desktop)) {
            return $desktop['value'];
        }
        return \array_key_exists('value', $attribute) ? $attribute['value'] : null;
    }
    /**
     * Wrap dynamic Gutenberg block HTML with block wrapper attributes and optional anchor ID.
     *
     * @param string               $html       Inner rendered HTML.
     * @param array<string, mixed> $attributes Block attributes.
     */
    public static function wrap_block_output(string $html, array $attributes): string
    {
        if ('' === $html) {
            return '';
        }
        $wrapper = \function_exists('get_block_wrapper_attributes') ? \trim((string) \get_block_wrapper_attributes()) : '';
        if ('' === $wrapper) {
            return $html;
        }
        $anchor = isset($attributes['anchor']) && \is_string($attributes['anchor']) ? \trim($attributes['anchor']) : '';
        if ('' !== $anchor) {
            $wrapper = \trim((string) \get_block_wrapper_attributes(array('id' => $anchor)));
        }
        return '<div ' . $wrapper . '>' . $html . '</div>';
    }
    /**
     * Normalize string or array input into raw item tokens before integer validation.
     *
     * @param mixed $value Raw input.
     * @return list<mixed>
     */
    private static function raw_list_items($value): array
    {
        if (\is_string($value)) {
            $trimmed = \trim($value);
            if ('' === $trimmed || '0' === $trimmed) {
                return array();
            }
            return \explode(',', $trimmed);
        }
        if (\is_array($value)) {
            return \array_values($value);
        }
        return array();
    }
}
