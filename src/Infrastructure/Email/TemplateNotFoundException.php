<?php

/**
 * Thrown when an email has no template.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Email;

defined( 'ABSPATH' ) || exit;

use RuntimeException;
/**
 * The key is unknown, or its module has no active template row.
 */
final class TemplateNotFoundException extends RuntimeException
{
    /**
     * Build an exception for a missing template key.
     *
     * @param string $template_key Logical template identifier.
     * @param int    $property_id  Property scope used for lookup.
     */
    public static function for_key(string $template_key, int $property_id): self
    {
        $safe_key = \sanitize_key($template_key);
        return new self(\esc_html(\sprintf('Email template not found for key "%s" (property_id=%d).', $safe_key, \absint($property_id))));
    }
}
