<?php

/**
 * REST request validation and sanitization helpers.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\WP\Rest;

defined( 'ABSPATH' ) || exit;

use WP_Error;
use WP_REST_Request;
/**
 * Stateless utility class providing validate_callback and
 * sanitize_callback functions for WP REST route schemas.
 *
 * These are referenced from route definitions via:
 *   'validate_callback' => array( RequestValidation::class, 'positive_int' )
 */
final class RequestValidation
{
    /**
     * Validate that a value is a positive integer.
     *
     * @param mixed           $value   Parameter value.
     * @param WP_REST_Request $request REST request.
     * @param string          $param   Parameter name.
     *
     * @return true|WP_Error
     */
    public static function positive_int($value, WP_REST_Request $request, string $param)
    {
        unset($request);
        $int_value = (int) $value;
        if (!\ctype_digit((string) $value) || $int_value < 1) {
            return new WP_Error('ameliastay_invalid_param', \sprintf(
                /* translators: %s: parameter name */
                \__('%s must be a positive integer.', 'amelia-stay'),
                $param
            ));
        }
        return \true;
    }
    /**
     * Validate an optional positive integer.
     *
     * Empty values are accepted (treated as absent), while non-empty values
     * must be digit-only and >= 1.
     *
     * @param mixed           $value   Parameter value.
     * @param WP_REST_Request $request REST request.
     * @param string          $param   Parameter name.
     *
     * @return true|WP_Error
     */
    public static function optional_positive_int($value, WP_REST_Request $request, string $param)
    {
        if (null === $value || '' === $value) {
            return \true;
        }
        return self::positive_int($value, $request, $param);
    }
    /**
     * Validate an optional count that may be zero.
     *
     * Empty values are accepted (treated as absent), while non-empty values must be
     * digit-only, so a negative, fractional or non-numeric value is rejected instead of
     * being coerced to another number by `absint`.
     *
     * @param mixed           $value   Parameter value.
     * @param WP_REST_Request $request REST request.
     * @param string          $param   Parameter name.
     *
     * @return true|WP_Error
     */
    public static function optional_non_negative_int($value, WP_REST_Request $request, string $param)
    {
        unset($request);
        if (null === $value || '' === $value) {
            return \true;
        }
        if (!\is_scalar($value) || \is_bool($value) || !\ctype_digit((string) $value)) {
            return new WP_Error('ameliastay_invalid_param', \sprintf(
                /* translators: %s: parameter name */
                \__('%s must be a whole number, zero or greater.', 'amelia-stay'),
                $param
            ));
        }
        return \true;
    }
    /**
     * Validate a date string matches Y-m-d format.
     *
     * @param mixed           $value   Parameter value.
     * @param WP_REST_Request $request REST request.
     * @param string          $param   Parameter name.
     *
     * @return true|WP_Error
     */
    public static function date($value, WP_REST_Request $request, string $param)
    {
        unset($request);
        $date = \DateTime::createFromFormat('Y-m-d', (string) $value);
        if (!$date || $date->format('Y-m-d') !== (string) $value) {
            return new WP_Error('ameliastay_invalid_date', \sprintf(
                /* translators: %s: parameter name */
                \__('%s must be a valid date in Y-m-d format.', 'amelia-stay'),
                $param
            ));
        }
        return \true;
    }
    /**
     * Create an enum validator for a list of allowed values.
     *
     * Returns a closure suitable for use as a `validate_callback`.
     *
     * @param string[] $allowed Allowed enum values.
     *
     * @return callable
     */
    public static function enum(array $allowed): callable
    {
        return static function ($value, WP_REST_Request $request, string $param) use ($allowed) {
            unset($request);
            if (!\in_array((string) $value, $allowed, \true)) {
                return new WP_Error('ameliastay_invalid_enum', \sprintf(
                    /* translators: 1: parameter name, 2: allowed values */
                    \__('%1$s must be one of: %2$s.', 'amelia-stay'),
                    $param,
                    \implode(', ', $allowed)
                ));
            }
            return \true;
        };
    }
    /**
     * Sanitize a text parameter: trim and strip tags.
     *
     * @param mixed $value Parameter value.
     *
     * @return string
     */
    public static function text($value): string
    {
        return \sanitize_text_field((string) $value);
    }
    /**
     * Sanitize free-form plain text without stripping tags.
     *
     * Keeps literal angle brackets (e.g. `<QA>`) and line breaks so the
     * user's text is stored as written; callers must escape on output.
     * Removes NUL and other C0 control characters (tab, LF and CR stay),
     * normalizes line endings to LF and trims surrounding whitespace.
     *
     * @param mixed $value Parameter value.
     *
     * @return string
     */
    public static function plain_text($value): string
    {
        $text = (string) \preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', (string) $value);
        $text = (string) \preg_replace("/\r\n?/", "\n", $text);
        return \trim($text);
    }
    /**
     * Sanitize ISO 4217 currency: strip tags via text(), then uppercase.
     *
     * @param mixed $value Parameter value.
     *
     * @return string Three-letter code or empty string when absent/blank.
     */
    public static function currency_code($value): string
    {
        return \strtoupper(self::text($value));
    }
    /**
     * Allow empty (caller applies default) or exactly three A–Z letters.
     *
     * @param mixed           $value   Parameter value.
     * @param WP_REST_Request $request REST request.
     * @param string          $param   Parameter name.
     *
     * @return true|WP_Error
     */
    public static function optional_iso_4217($value, WP_REST_Request $request, string $param)
    {
        unset($request);
        $s = (string) $value;
        if ('' === $s) {
            return \true;
        }
        if (1 !== \preg_match('/^[A-Z]{3}$/', $s)) {
            return new WP_Error('ameliastay_invalid_currency', \sprintf(
                /* translators: %s: parameter name */
                \__('%s must be a 3-letter ISO 4217 code.', 'amelia-stay'),
                $param
            ));
        }
        return \true;
    }
}
