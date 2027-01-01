<?php

/**
 * Style tokens of the guest booking form.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Frontend;

defined( 'ABSPATH' ) || exit;

/**
 * Turns `--amst-*` token overrides into an inline style for the form wrapper.
 *
 * The stylesheet defines every token's default; a site overrides them in its own CSS or through
 * the `ameliastay_booking_style_tokens` filter. The payment gateways read the resolved values
 * from the page, so an override reaches the card fields as well.
 */
final class StyleTokens
{
    /**
     * Longest accepted value.
     */
    private const MAX_LENGTH = 200;
    /**
     * Inline declarations for the form wrapper; empty when nothing is overridden.
     */
    public static function inline_style(): string
    {
        $tokens = \apply_filters('ameliastay_booking_style_tokens', array());
        if (!\is_array($tokens)) {
            return '';
        }
        $declarations = array();
        foreach ($tokens as $name => $value) {
            if (\is_string($name) && \is_string($value) && self::is_token($name) && self::is_value($value)) {
                $declarations[] = $name . ':' . \trim($value);
            }
        }
        return \implode(';', $declarations);
    }
    /**
     * Whether the name is one of the form's custom properties.
     *
     * @param string $name Property name.
     */
    private static function is_token(string $name): bool
    {
        return 1 === \preg_match('/^--amst-[a-z0-9-]+$/', $name);
    }
    /**
     * Whether the value is a plain CSS value: colors, lengths, font names, `var()` and `calc()`.
     *
     * Anything that could end the declaration or load a resource is refused.
     *
     * @param string $value Property value.
     */
    private static function is_value(string $value): bool
    {
        $value = \trim($value);
        if ('' === $value || \strlen($value) > self::MAX_LENGTH) {
            return \false;
        }
        return 1 === \preg_match('/^[a-zA-Z0-9#%.,()\s\'"\/+*-]+$/', $value) && \false === \stripos($value, 'url(');
    }
}
