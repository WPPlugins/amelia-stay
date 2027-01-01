<?php

/**
 * Free text of admin and AI setup requests, sanitized before it reaches the domain.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Support;

defined( 'ABSPATH' ) || exit;

/**
 * Sanitizes the text fields of a decoded JSON body.
 *
 * Only strings change. Any other value passes through as sent, so the domain validators still
 * reject a wrong type with their own error instead of getting a silently converted value.
 */
final class RequestText
{
    /**
     * Body with its text fields sanitized; absent fields stay absent.
     *
     * @template TKey of array-key
     *
     * @param array<TKey,mixed> $body       Decoded request body.
     * @param string[]          $lines      Single-line fields.
     * @param string[]          $paragraphs Fields that keep their line breaks.
     *
     * @return array<TKey,mixed>
     */
    public static function sanitize(array $body, array $lines, array $paragraphs = array()): array
    {
        foreach ($lines as $field) {
            if (isset($body[$field]) && \is_string($body[$field])) {
                $body[$field] = \sanitize_text_field($body[$field]);
            }
        }
        foreach ($paragraphs as $field) {
            if (isset($body[$field]) && \is_string($body[$field])) {
                $body[$field] = \sanitize_textarea_field($body[$field]);
            }
        }
        return $body;
    }
    /**
     * List of objects with the same single-line fields sanitized in each; a value that is not a list passes through.
     *
     * @param mixed    $items Decoded list.
     * @param string[] $lines Single-line fields of each entry.
     *
     * @return mixed
     */
    public static function sanitize_each($items, array $lines)
    {
        if (!\is_array($items)) {
            return $items;
        }
        return \array_map(static fn($item) => \is_array($item) ? self::sanitize($item, $lines) : $item, $items);
    }
}
