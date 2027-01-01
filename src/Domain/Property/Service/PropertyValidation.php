<?php

/**
 * Shared validation helpers for Property aggregate parts.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Property\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\PropertyException;
use AmeliaStay\Domain\Shared\ValueObject\LifecycleStatus;
/**
 * Validates and normalizes property input payload values.
 */
final class PropertyValidation
{
    /**
     * Width of the `slug` column.
     */
    public const SLUG_MAX_LENGTH = 191;
    /**
     * Utility class.
     */
    private function __construct()
    {
    }
    /**
     * Validate and normalize property name.
     *
     * @param string $name Raw property name.
     *
     * @return string
     *
     * @throws PropertyException When value is invalid.
     */
    public static function assert_name(string $name): string
    {
        $name = \trim($name);
        if ('' === $name) {
            throw new PropertyException('Property name is required.', 'ameliastay_property_invalid_field', 422, array('field' => 'name'));
        }
        if (\mb_strlen($name, 'UTF-8') > 200) {
            throw new PropertyException('Property name is too long.', 'ameliastay_property_invalid_field', 422, array('field' => 'name'));
        }
        return $name;
    }
    /**
     * Validate and normalize property slug.
     *
     * @param string $slug Raw slug value.
     *
     * @return string
     *
     * @throws PropertyException When value is invalid.
     */
    public static function assert_slug(string $slug): string
    {
        $slug = \trim($slug);
        if ('' === $slug) {
            throw new PropertyException('Property slug is required.', 'ameliastay_property_invalid_field', 422, array('field' => 'slug'));
        }
        if (\mb_strlen($slug, 'UTF-8') > self::SLUG_MAX_LENGTH) {
            throw new PropertyException('Property slug is too long.', 'ameliastay_property_invalid_field', 422, array('field' => 'slug'));
        }
        if (!\preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug)) {
            throw new PropertyException('Property slug format is invalid.', 'ameliastay_property_invalid_field', 422, array('field' => 'slug'));
        }
        return $slug;
    }
    /**
     * Validate optional address line 1.
     *
     * @param string $value Raw address line 1.
     *
     * @return string
     *
     * @throws PropertyException When value is invalid.
     */
    public static function assert_address_line_1(string $value): string
    {
        $value = self::without_placeholder($value);
        if (\mb_strlen($value, 'UTF-8') > 255) {
            throw new PropertyException('Address line 1 is too long.', 'ameliastay_property_invalid_field', 422, array('field' => 'address_line_1'));
        }
        return $value;
    }
    /**
     * Validate optional city value.
     *
     * @param string $value Raw city value.
     *
     * @return string
     *
     * @throws PropertyException When value is invalid.
     */
    public static function assert_city(string $value): string
    {
        $value = self::without_placeholder($value);
        if (\mb_strlen($value, 'UTF-8') > 100) {
            throw new PropertyException('City is too long.', 'ameliastay_property_invalid_field', 422, array('field' => 'city'));
        }
        return $value;
    }
    /**
     * Trim an optional address value; a lone dash is the old "no value" placeholder.
     *
     * Applied to stored rows and to new input alike, so what is saved is what is read back.
     *
     * @param string $value Raw value.
     *
     * @return string
     */
    private static function without_placeholder(string $value): string
    {
        $value = \trim($value);
        return '-' === $value ? '' : $value;
    }
    /**
     * Normalize optional string values.
     *
     * @param mixed  $value Raw optional value.
     * @param string $field Field name.
     * @param int    $max   Maximum length.
     *
     * @return string|null
     *
     * @throws PropertyException When value exceeds max length.
     */
    public static function normalize_optional_string($value, string $field, int $max = 255): ?string
    {
        if (null === $value || '' === $value) {
            return null;
        }
        if (!\is_string($value)) {
            throw new PropertyException('Field value must be a string.', 'ameliastay_property_invalid_field', 422, array('field' => \esc_html(self::optional_field_name($field))));
        }
        $str = \trim($value);
        if ('' === $str) {
            return null;
        }
        // Description is TEXT (bytes); VARCHAR fields use character limits.
        $length = 'description' === $field ? \strlen($str) : \mb_strlen($str, 'UTF-8');
        if ($length > $max) {
            self::throw_optional_string_too_long($field);
        }
        return $str;
    }
    /**
     * Validate ISO country code.
     *
     * @param string $code Raw ISO country code.
     *
     * @return string
     *
     * @throws PropertyException When value is invalid.
     */
    public static function assert_country_code(string $code): string
    {
        $code = \strtoupper(\trim($code));
        if (!\preg_match('/^[A-Z]{2}$/', $code)) {
            throw new PropertyException('Country code must be two uppercase letters.', 'ameliastay_property_invalid_field', 422, array('field' => 'country_code'));
        }
        return $code;
    }
    /**
     * Normalize optional coordinate value.
     *
     * @param mixed $value Coordinate or null.
     *
     * @return float|null
     *
     * @throws PropertyException When value is invalid.
     */
    public static function normalize_coordinate($value): ?float
    {
        if (null === $value || '' === $value) {
            return null;
        }
        if (!\is_numeric($value)) {
            throw new PropertyException('Coordinate must be numeric.', 'ameliastay_property_invalid_field', 422, array('field' => 'coordinate'));
        }
        return (float) $value;
    }
    /**
     * Validate check-in time string.
     *
     * @param string $time Raw check-in value.
     *
     * @return string
     *
     * @throws PropertyException When value is invalid.
     */
    public static function assert_check_in_time(string $time): string
    {
        $time = \trim($time);
        if (!\preg_match('/^([01]?\d|2[0-3]):([0-5]\d)(?::([0-5]\d))?$/', $time, $matches)) {
            throw new PropertyException('Check-in time must use HH:MM or HH:MM:SS format.', 'ameliastay_property_invalid_field', 422, array('field' => 'check_in_time'));
        }
        return \sprintf('%02d:%02d', (int) $matches[1], (int) $matches[2]);
    }
    /**
     * Validate check-out time string.
     *
     * @param string $time Raw check-out value.
     *
     * @return string
     *
     * @throws PropertyException When value is invalid.
     */
    public static function assert_check_out_time(string $time): string
    {
        $time = \trim($time);
        if (!\preg_match('/^([01]?\d|2[0-3]):([0-5]\d)(?::([0-5]\d))?$/', $time, $matches)) {
            throw new PropertyException('Check-out time must use HH:MM or HH:MM:SS format.', 'ameliastay_property_invalid_field', 422, array('field' => 'check_out_time'));
        }
        return \sprintf('%02d:%02d', (int) $matches[1], (int) $matches[2]);
    }
    /**
     * Validate property status value.
     *
     * @param string $status Raw property status.
     *
     * @return LifecycleStatus
     *
     * @throws PropertyException When value is invalid.
     */
    public static function assert_status(string $status): LifecycleStatus
    {
        $parsed = LifecycleStatus::tryFrom(\trim($status));
        if (null === $parsed) {
            throw new PropertyException('Invalid property status.', 'ameliastay_property_invalid_field', 422, array('field' => 'status'));
        }
        return $parsed;
    }
    /**
     * Throw a field-specific "too long" exception for optional string values.
     *
     * @param string $field Field name passed by caller.
     *
     * @return void
     *
     * @throws PropertyException Always.
     */
    private static function throw_optional_string_too_long(string $field): void
    {
        throw new PropertyException('Field value is too long.', 'ameliastay_property_invalid_field', 422, array('field' => \esc_html(self::optional_field_name($field))));
    }
    /**
     * Field name reported to API clients, limited to the known optional fields.
     *
     * @param string $field Field name passed by caller.
     */
    private static function optional_field_name(string $field): string
    {
        $known = array('description', 'address_line_2', 'state_province', 'postal_code', 'custom_field');
        return \in_array($field, $known, \true) ? $field : 'unknown_field';
    }
}
