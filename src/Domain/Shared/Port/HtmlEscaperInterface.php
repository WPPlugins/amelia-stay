<?php

/**
 * Escapes text for safe HTML output in messages and diagnostics.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Shared\Port;

defined( 'ABSPATH' ) || exit;

/**
 * HTML escaping port (WordPress `esc_html()` in production).
 */
interface HtmlEscaperInterface
{
    /**
     * Escape a string for HTML context.
     *
     * @param string $text Raw text.
     */
    public function escape(string $text): string;
}
