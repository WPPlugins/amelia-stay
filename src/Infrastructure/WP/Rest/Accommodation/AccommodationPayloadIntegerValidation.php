<?php

/**
 * Strict integer parsing for accommodation REST payloads (rejects floats and scientific strings).
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\WP\Rest\Accommodation;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\AccommodationException;
/**
 * Validates JSON scalar accommodation ids and numeric range bounds.
 */
final class AccommodationPayloadIntegerValidation
{
    /**
     * Utility class.
     */
    private function __construct()
    {
    }
    /**
     * Strict positive integer (true int, or digit-only string).
     *
     * @param mixed  $value Raw value.
     * @param string $field Field key for errors.
     *
     * @return int
     *
     * @throws AccommodationException When not a positive integer.
     */
    public static function strict_positive($value, string $field): int
    {
        if (\is_int($value)) {
            if ($value < 1) {
                self::throw_positive_int($field);
            }
            return $value;
        }
        if (\is_float($value)) {
            self::throw_positive_int($field);
        }
        if (\is_string($value)) {
            if ('' === $value || !\ctype_digit($value)) {
                self::throw_positive_int($field);
            }
            return (int) $value;
        }
        self::throw_positive_int($field);
    }
    /**
     * Non-negative integer with the same strictness as {@see strict_positive()}.
     *
     * @param mixed  $value Raw value.
     * @param string $field Field key for errors.
     *
     * @return int
     *
     * @throws AccommodationException When not a non-negative integer.
     */
    public static function strict_non_negative($value, string $field): int
    {
        if (\is_int($value)) {
            if ($value < 0) {
                self::throw_non_negative_int($field);
            }
            return $value;
        }
        if (\is_float($value)) {
            self::throw_non_negative_int($field);
        }
        if (\is_string($value)) {
            if ('' === $value || !\ctype_digit($value)) {
                self::throw_non_negative_int($field);
            }
            return (int) $value;
        }
        self::throw_non_negative_int($field);
    }
    /**
     * Fail validation for a positive-integer field.
     *
     * @param string $field Sanitized field key fragment.
     *
     * @return never
     *
     * @throws AccommodationException Always.
     */
    private static function throw_positive_int(string $field): void
    {
        $f = \sanitize_key($field);
        $e = new AccommodationException(\esc_html__('Value must be a positive integer.', 'amelia-stay'), 'ameliastay_accommodation_invalid_field', 422, array('field' => $f));
        throw $e;
    }
    /**
     * Fail validation for a non-negative-integer field.
     *
     * @param string $field Sanitized field key fragment.
     *
     * @return never
     *
     * @throws AccommodationException Always.
     */
    private static function throw_non_negative_int(string $field): void
    {
        $f = \sanitize_key($field);
        $e = new AccommodationException(\esc_html__('Value must be a non-negative integer.', 'amelia-stay'), 'ameliastay_accommodation_invalid_field', 422, array('field' => $f));
        throw $e;
    }
}
