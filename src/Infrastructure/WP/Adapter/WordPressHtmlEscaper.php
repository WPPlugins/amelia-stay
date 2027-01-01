<?php

/**
 * WordPress `esc_html()` implementation.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Adapter;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Shared\Port\HtmlEscaperInterface;
/**
 * Escapes untrusted text for HTML contexts.
 */
final class WordPressHtmlEscaper implements HtmlEscaperInterface
{
    /**
     * Escapes HTML via WordPress or falls back to htmlspecialchars.
     *
     * @param string $text Raw text.
     */
    public function escape(string $text): string
    {
        if (\function_exists('esc_html')) {
            return \esc_html($text);
        }
        return \htmlspecialchars($text, \ENT_QUOTES | \ENT_SUBSTITUTE, 'UTF-8');
    }
}
