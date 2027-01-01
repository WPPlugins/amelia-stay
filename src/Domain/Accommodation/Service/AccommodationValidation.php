<?php

/**
 * Shared validation helpers for accommodation aggregate.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Accommodation\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\AccommodationException;
use AmeliaStay\Domain\Shared\ValueObject\LifecycleStatus;
/**
 * Validates and normalizes accommodation input payload values.
 */
final class AccommodationValidation
{
    /**
     * Utility class.
     */
    private function __construct()
    {
    }
    /**
     * Parse positive property id from mixed input.
     *
     * @param mixed $value Raw property id.
     *
     * @return int
     *
     * @throws AccommodationException When invalid.
     */
    public static function assert_property_id($value): int
    {
        $id = self::strict_positive_int_or_null($value);
        if (null === $id) {
            throw new AccommodationException('Property id must be a positive integer.', 'ameliastay_accommodation_invalid_field', 422, array('field' => 'property_id'));
        }
        return $id;
    }
    /**
     * Parse positive accommodation type id from mixed input.
     *
     * @param mixed $value Raw accommodation type id.
     *
     * @return int
     *
     * @throws AccommodationException When invalid.
     */
    public static function assert_accommodation_type_id($value): int
    {
        $id = self::strict_positive_int_or_null($value);
        if (null === $id) {
            throw new AccommodationException('Accommodation type id must be a positive integer.', 'ameliastay_accommodation_invalid_field', 422, array('field' => 'accommodation_type_id'));
        }
        return $id;
    }
    /**
     * Parse a strict positive int: true int ≥ 1, or a non-empty digit-only string.
     *
     * @param mixed $value Raw input.
     *
     * @return int|null Null when not a valid positive integer representation.
     */
    private static function strict_positive_int_or_null($value): ?int
    {
        if (\is_int($value)) {
            return $value >= 1 ? $value : null;
        }
        if (\is_string($value)) {
            if ('' === $value || !\ctype_digit($value)) {
                return null;
            }
            return (int) $value;
        }
        return null;
    }
    /**
     * Validate and normalize accommodation number.
     *
     * @param string $accommodation_number Raw accommodation number.
     *
     * @return string
     *
     * @throws AccommodationException When invalid.
     */
    public static function assert_accommodation_number(string $accommodation_number): string
    {
        $accommodation_number = \trim($accommodation_number);
        if ('' === $accommodation_number) {
            throw new AccommodationException('Accommodation number is required.', 'ameliastay_accommodation_invalid_field', 422, array('field' => 'accommodation_number'));
        }
        if (\mb_strlen($accommodation_number, 'UTF-8') > 50) {
            throw new AccommodationException('Accommodation number is too long.', 'ameliastay_accommodation_invalid_field', 422, array('field' => 'accommodation_number'));
        }
        return $accommodation_number;
    }
    /**
     * Normalize optional floor label.
     *
     * @param mixed $value Raw value.
     *
     * @return string|null
     *
     * @throws AccommodationException When invalid.
     */
    public static function normalize_floor($value): ?string
    {
        if (null === $value || '' === $value) {
            return null;
        }
        if (!\is_string($value)) {
            throw new AccommodationException('Field value must be a string.', 'ameliastay_accommodation_invalid_field', 422, array('field' => 'floor'));
        }
        $str = \trim($value);
        if ('' === $str) {
            return null;
        }
        if (\mb_strlen($str, 'UTF-8') > 20) {
            throw new AccommodationException('Floor label is too long.', 'ameliastay_accommodation_invalid_field', 422, array('field' => 'floor'));
        }
        return $str;
    }
    /**
     * Normalize optional notes (TEXT max).
     *
     * @param mixed $value Raw value.
     *
     * @return string|null
     *
     * @throws AccommodationException When invalid.
     */
    public static function normalize_notes($value): ?string
    {
        if (null === $value || '' === $value) {
            return null;
        }
        if (!\is_string($value)) {
            throw new AccommodationException('Field value must be a string.', 'ameliastay_accommodation_invalid_field', 422, array('field' => 'notes'));
        }
        $str = \trim($value);
        if ('' === $str) {
            return null;
        }
        if (\mb_strlen($str, 'UTF-8') > 65535) {
            throw new AccommodationException('Notes are too long.', 'ameliastay_accommodation_invalid_field', 422, array('field' => 'notes'));
        }
        return $str;
    }
    /**
     * Validate sort order.
     *
     * @param int $sort_order Sort order.
     *
     * @return int
     *
     * @throws AccommodationException When negative.
     */
    public static function assert_sort_order(int $sort_order): int
    {
        if ($sort_order < 0) {
            throw new AccommodationException('Sort order cannot be negative.', 'ameliastay_accommodation_invalid_field', 422, array('field' => 'sort_order'));
        }
        return $sort_order;
    }
    /**
     * Validate accommodation lifecycle status.
     *
     * @param string $status Raw status.
     *
     * @return LifecycleStatus
     *
     * @throws AccommodationException When invalid.
     */
    public static function assert_status(string $status): LifecycleStatus
    {
        $parsed = LifecycleStatus::tryFrom(\trim($status));
        if (null === $parsed) {
            throw new AccommodationException('Invalid accommodation status.', 'ameliastay_accommodation_invalid_field', 422, array('field' => 'status'));
        }
        return $parsed;
    }
    /**
     * Ensure bulk accommodation numbers are unique within the request list.
     *
     * @param array<int, string> $numbers Accommodation numbers (after normalization).
     *
     * @return void
     *
     * @throws AccommodationException When duplicates are present.
     */
    public static function assert_bulk_accommodation_numbers_unique_in_list(array $numbers): void
    {
        $unique = \array_unique($numbers);
        if (\count($unique) === \count($numbers)) {
            return;
        }
        $duplicate_values = self::duplicate_values_in_list($numbers);
        $e = AccommodationException::for_bulk_duplicate_numbers($duplicate_values);
        throw $e;
    }
    /**
     * Ensure none of the given numbers are already persisted for the property.
     *
     * @param array<int, string> $conflicting_numbers Numbers that already exist (non-empty means failure).
     *
     * @return void
     *
     * @throws AccommodationException When the list is non-empty.
     */
    public static function assert_bulk_accommodation_numbers_not_conflicting_with_existing(array $conflicting_numbers): void
    {
        if (array() === $conflicting_numbers) {
            return;
        }
        $existing_numbers = \array_values($conflicting_numbers);
        $e = AccommodationException::for_bulk_numbers_already_exist($existing_numbers);
        throw $e;
    }
    /**
     * Values that appear more than once in a list.
     *
     * @param array<int, string> $numbers Accommodation numbers.
     *
     * @return array<int, string>
     */
    private static function duplicate_values_in_list(array $numbers): array
    {
        $counts = array();
        foreach ($numbers as $n) {
            $counts[$n] = ($counts[$n] ?? 0) + 1;
        }
        $dups = array();
        foreach ($counts as $n => $c) {
            if ($c > 1) {
                $dups[] = (string) $n;
            }
        }
        \sort($dups);
        return $dups;
    }
}
