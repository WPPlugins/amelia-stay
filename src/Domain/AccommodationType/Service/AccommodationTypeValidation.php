<?php

/**
 * Shared validation helpers for accommodation type aggregate.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\AccommodationType\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\AccommodationTypeException;
use AmeliaStay\Domain\Shared\ValueObject\LifecycleStatus;
/**
 * Validates and normalizes accommodation type input payload values.
 */
final class AccommodationTypeValidation
{
    /**
     * Utility class.
     */
    private function __construct()
    {
    }
    /**
     * Validate and normalize accommodation type name.
     *
     * @param string $name Raw name.
     *
     * @return string
     *
     * @throws AccommodationTypeException When value is invalid.
     */
    public static function assert_name(string $name): string
    {
        $name = \trim($name);
        if ('' === $name) {
            throw new AccommodationTypeException('Accommodation type name is required.', 'ameliastay_accommodation_type_invalid_field', 422, array('field' => 'name'));
        }
        if (\mb_strlen($name, 'UTF-8') > 200) {
            throw new AccommodationTypeException('Accommodation type name is too long.', 'ameliastay_accommodation_type_invalid_field', 422, array('field' => 'name'));
        }
        return $name;
    }
    /**
     * Validate and normalize slug.
     *
     * @param string $slug Raw slug (already sanitized in REST layer).
     *
     * @return string
     *
     * @throws AccommodationTypeException When value is invalid.
     */
    public static function assert_slug(string $slug): string
    {
        $slug = \trim($slug);
        if ('' === $slug) {
            throw new AccommodationTypeException('Accommodation type slug is required.', 'ameliastay_accommodation_type_invalid_field', 422, array('field' => 'slug'));
        }
        if (\mb_strlen($slug, 'UTF-8') > 200) {
            throw new AccommodationTypeException('Accommodation type slug is too long.', 'ameliastay_accommodation_type_invalid_field', 422, array('field' => 'slug'));
        }
        if (!\preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug)) {
            throw new AccommodationTypeException('Accommodation type slug format is invalid.', 'ameliastay_accommodation_type_invalid_field', 422, array('field' => 'slug'));
        }
        return $slug;
    }
    /**
     * Normalize optional long description.
     *
     * @param mixed $value Raw value.
     *
     * @return string|null
     *
     * @throws AccommodationTypeException When invalid.
     */
    public static function normalize_description($value): ?string
    {
        return self::normalize_optional_string_internal($value, 'description', 65535);
    }
    /**
     * Normalize optional short description.
     *
     * @param mixed $value Raw value.
     *
     * @return string|null
     *
     * @throws AccommodationTypeException When invalid.
     */
    public static function normalize_short_description($value): ?string
    {
        return self::normalize_optional_string_internal($value, 'short_description', 500);
    }
    /**
     * Normalize optional string values for description fields.
     *
     * @param mixed  $value Raw optional value.
     * @param string $field Either description or short_description.
     * @param int    $max   Maximum length.
     *
     * @return string|null
     *
     * @throws AccommodationTypeException When value exceeds max length or wrong type.
     */
    private static function normalize_optional_string_internal($value, string $field, int $max): ?string
    {
        self::assert_optional_description_field($field);
        if (null === $value || '' === $value) {
            return null;
        }
        if (!\is_string($value)) {
            self::throw_optional_description_string_type_exception($field);
        }
        $str = \trim($value);
        if ('' === $str) {
            return null;
        }
        if (\mb_strlen($str, 'UTF-8') > $max) {
            self::throw_optional_description_string_length_exception($field);
        }
        return $str;
    }
    /**
     * Ensure the internal field name is a supported description field.
     *
     * @param string $field Caller field name.
     *
     * @return void
     *
     * @throws \InvalidArgumentException When $field is not a known description field.
     */
    private static function assert_optional_description_field(string $field): void
    {
        if ('description' !== $field && 'short_description' !== $field) {
            throw new \InvalidArgumentException('Invalid optional string field for accommodation type descriptions.');
        }
    }
    /**
     * Throw when an optional description value is not a string.
     *
     * @param string $field Caller field name (description or short_description).
     *
     * @return void
     *
     * @throws AccommodationTypeException Always.
     */
    private static function throw_optional_description_string_type_exception(string $field): void
    {
        throw new AccommodationTypeException('Field value must be a string.', 'ameliastay_accommodation_type_invalid_field', 422, array('field' => 'description' === $field ? 'description' : 'short_description'));
    }
    /**
     * Throw when an optional description value exceeds the max length.
     *
     * @param string $field Caller field name (description or short_description).
     *
     * @return void
     *
     * @throws AccommodationTypeException Always.
     */
    private static function throw_optional_description_string_length_exception(string $field): void
    {
        throw new AccommodationTypeException('Field value is too long.', 'ameliastay_accommodation_type_invalid_field', 422, array('field' => 'description' === $field ? 'description' : 'short_description'));
    }
    /**
     * Normalize size in square metres.
     *
     * @param mixed $value Raw value.
     *
     * @return string|null Decimal string for DB or null.
     *
     * @throws AccommodationTypeException When invalid.
     */
    public static function normalize_size_sqm($value): ?string
    {
        if (null === $value || '' === $value) {
            return null;
        }
        if (!\is_numeric($value)) {
            throw new AccommodationTypeException('Accommodation size must be numeric.', 'ameliastay_accommodation_type_invalid_field', 422, array('field' => 'size_sqm'));
        }
        $float = (float) $value;
        if ($float <= 0) {
            throw new AccommodationTypeException('Accommodation size must be positive.', 'ameliastay_accommodation_type_invalid_field', 422, array('field' => 'size_sqm'));
        }
        if ($float > 99999.99000000001) {
            throw new AccommodationTypeException('Accommodation size is too large.', 'ameliastay_accommodation_type_invalid_field', 422, array('field' => 'size_sqm'));
        }
        return \number_format($float, 2, '.', '');
    }
    /**
     * Validate sort order.
     *
     * @param int $sort_order Sort order.
     *
     * @return int
     *
     * @throws AccommodationTypeException When negative.
     */
    public static function assert_sort_order(int $sort_order): int
    {
        if ($sort_order < 0) {
            throw new AccommodationTypeException('Sort order cannot be negative.', 'ameliastay_accommodation_type_invalid_field', 422, array('field' => 'sort_order'));
        }
        return $sort_order;
    }
    /**
     * Validate accommodation type status.
     *
     * @param string $status Raw status.
     *
     * @return LifecycleStatus
     *
     * @throws AccommodationTypeException When invalid.
     */
    public static function assert_status(string $status): LifecycleStatus
    {
        $parsed = LifecycleStatus::tryFrom(\trim($status));
        if (null === $parsed) {
            throw new AccommodationTypeException('Invalid accommodation type status.', 'ameliastay_accommodation_type_invalid_field', 422, array('field' => 'status'));
        }
        return $parsed;
    }
    /**
     * Parse positive property id from mixed input.
     *
     * @param mixed $value Raw property id.
     *
     * @return int
     *
     * @throws AccommodationTypeException When invalid.
     */
    public static function assert_property_id($value): int
    {
        $id = (int) $value;
        if ($id < 1) {
            throw new AccommodationTypeException('Property id must be a positive integer.', 'ameliastay_accommodation_type_invalid_field', 422, array('field' => 'property_id'));
        }
        return $id;
    }
}
