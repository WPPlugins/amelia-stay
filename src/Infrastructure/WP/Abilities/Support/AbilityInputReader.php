<?php

/**
 * Defensive input normalization and validation helpers for WordPress Abilities.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Abilities\Support;

defined( 'ABSPATH' ) || exit;

use DateTimeImmutable;
use DateTimeZone;
use WP_Error;
/**
 * Protects execute callbacks against Abilities API input-schema edge cases:
 * - top-level `(object) array()` defaults arriving as `stdClass`
 * - property-level schema defaults not injected by `WP_Ability`
 * - strict ID checks without PHP `empty()`
 * - property-timezone `Y-m-d` parsing and range clamping
 */
final class AbilityInputReader
{
    /**
     * Convert raw ability input (`null`, `stdClass`, or `array`) into an associative array.
     *
     * @param mixed $input Raw input received by an ability callback.
     *
     * @return array<string, mixed>
     */
    public static function to_array($input): array
    {
        if (\is_array($input)) {
            return $input;
        }
        if (\is_object($input)) {
            return \get_object_vars($input);
        }
        return array();
    }
    /**
     * Populate missing or null keys with explicit defaults (`WP_Ability` does not inject property defaults).
     *
     * @param array<string, mixed> $input    Normalized input map.
     * @param array<string, mixed> $defaults Default values keyed by property name.
     *
     * @return array<string, mixed>
     */
    public static function apply_defaults(array $input, array $defaults): array
    {
        foreach ($defaults as $key => $default) {
            if (!\array_key_exists($key, $input) || null === $input[$key]) {
                $input[$key] = $default;
            }
        }
        return $input;
    }
    /**
     * Validate and return a required positive integer field (never uses `empty()`).
     *
     * @param array<string, mixed> $input Normalized input map.
     * @param string               $field Field key.
     * @return int|\WP_Error
     */
    public static function require_positive_int(array $input, string $field)
    {
        if (null === ($input[$field] ?? null)) {
            return \AmeliaStay\Infrastructure\WP\Abilities\Support\AbilityErrorMapper::missing_field($field, \sprintf(
                /* translators: %s: input parameter name. */
                \__('The "%s" parameter is required.', 'amelia-stay'),
                $field
            ));
        }
        return self::parse_positive_int($input[$field], $field);
    }
    /**
     * Validate and return an optional positive integer field.
     *
     * @param array<string, mixed> $input Normalized input map.
     * @param string               $field Field key.
     * @return int|null|\WP_Error
     */
    public static function optional_positive_int(array $input, string $field)
    {
        if (null === ($input[$field] ?? null)) {
            return null;
        }
        return self::parse_positive_int($input[$field], $field);
    }
    /**
     * Validate and return a required non-empty string field (accepts `"0"`, rejects `""`).
     *
     * @param array<string, mixed> $input Normalized input map.
     * @param string               $field Field key.
     * @return string|\WP_Error
     */
    public static function require_non_empty_string(array $input, string $field)
    {
        if (!isset($input[$field]) || !\is_string($input[$field])) {
            return \AmeliaStay\Infrastructure\WP\Abilities\Support\AbilityErrorMapper::missing_field($field, \sprintf(
                /* translators: %s: input parameter name. */
                \__('The "%s" parameter is required and must be a string.', 'amelia-stay'),
                $field
            ));
        }
        $trimmed = \trim(\sanitize_text_field($input[$field]));
        if ('' === $trimmed) {
            return \AmeliaStay\Infrastructure\WP\Abilities\Support\AbilityErrorMapper::missing_field($field, \sprintf(
                /* translators: %s: input parameter name. */
                \__('The "%s" parameter cannot be empty.', 'amelia-stay'),
                $field
            ));
        }
        return $trimmed;
    }
    /**
     * Read an optional sanitized text string (`null` when absent or blank).
     *
     * @param array<string, mixed> $input Normalized input map.
     * @param string               $field Field key.
     */
    public static function optional_string(array $input, string $field): ?string
    {
        if (!isset($input[$field]) || !\is_string($input[$field])) {
            return null;
        }
        $clean = \trim(\sanitize_text_field($input[$field]));
        return '' === $clean ? null : $clean;
    }
    /**
     * Parse a required strict `Y-m-d` date in the given timezone.
     *
     * @param array<string, mixed> $input    Normalized input map.
     * @param string               $field    Field key.
     * @param DateTimeZone         $timezone Property or UTC timezone.
     * @return \DateTimeImmutable|\WP_Error
     */
    public static function require_ymd_date(array $input, string $field, DateTimeZone $timezone)
    {
        $raw = self::require_non_empty_string($input, $field);
        if ($raw instanceof WP_Error) {
            return $raw;
        }
        return self::parse_ymd_string($raw, $field, $timezone);
    }
    /**
     * Parse an optional strict `Y-m-d` date in the given timezone.
     *
     * @param array<string, mixed> $input    Normalized input map.
     * @param string               $field    Field key.
     * @param DateTimeZone         $timezone Property or UTC timezone.
     * @return \DateTimeImmutable|null|\WP_Error
     */
    public static function optional_ymd_date(array $input, string $field, DateTimeZone $timezone)
    {
        $raw = $input[$field] ?? null;
        if (null === $raw || '' === $raw) {
            return null;
        }
        if (!\is_string($raw)) {
            return \AmeliaStay\Infrastructure\WP\Abilities\Support\AbilityErrorMapper::invalid_field($field, \sprintf(
                /* translators: %s: input parameter name. */
                \__('The "%s" parameter must be a YYYY-MM-DD date string.', 'amelia-stay'),
                $field
            ));
        }
        return self::parse_ymd_string(\trim($raw), $field, $timezone);
    }
    /**
     * Clamp an optional `[from, to]` window to `[start, min(end, start + max_days)]`.
     *
     * @param DateTimeImmutable|null $from          Requested start date.
     * @param DateTimeImmutable|null $to            Requested end date.
     * @param DateTimeImmutable      $default_start Fallback start date when `$from` is null.
     * @param int                    $default_days  Default span in days when `$to` is null.
     * @param int                    $max_days      Maximum span in days.
     *
     * @return array{0: DateTimeImmutable, 1: DateTimeImmutable}
     */
    public static function clamp_date_window(?DateTimeImmutable $from, ?DateTimeImmutable $to, DateTimeImmutable $default_start, int $default_days, int $max_days): array
    {
        $start = $from ?? $default_start;
        $end = $to ?? $start->modify('+' . $default_days . ' days');
        $max_limit = $start->modify('+' . $max_days . ' days');
        if ($end < $start) {
            $end = $start->modify('+' . $default_days . ' days');
        }
        if ($end > $max_limit) {
            $end = $max_limit;
        }
        return array($start, $end);
    }
    /**
     * Extract clamped `page` and `per_page` values.
     *
     * @param array<string, mixed> $input            Normalized input map.
     * @param int                  $default_per_page Default page size.
     * @param int                  $max_per_page     Maximum allowed page size.
     *
     * @return array{page: int, per_page: int}
     */
    public static function pagination(array $input, int $default_per_page = 25, int $max_per_page = 100): array
    {
        $page = isset($input['page']) && \is_int($input['page']) ? \max(1, $input['page']) : 1;
        $requested_per = isset($input['per_page']) && \is_int($input['per_page']) ? $input['per_page'] : $default_per_page;
        $per_page = \min($max_per_page, \max(1, $requested_per));
        return array('page' => $page, 'per_page' => $per_page);
    }
    /**
     * Parse a positive integer strictly without permissive string/boolean coercion.
     *
     * @param mixed  $value Candidate value.
     * @param string $field Field name for error reporting.
     * @return int|\WP_Error
     */
    private static function parse_positive_int($value, string $field)
    {
        $is_candidate = \is_int($value) || \is_string($value) && 1 === \preg_match('/^[1-9][0-9]*$/', $value);
        $validated = $is_candidate ? \filter_var($value, \FILTER_VALIDATE_INT, array('options' => array('min_range' => 1))) : \false;
        if (\false !== $validated) {
            return $validated;
        }
        return \AmeliaStay\Infrastructure\WP\Abilities\Support\AbilityErrorMapper::invalid_field($field, \sprintf(
            /* translators: %s: input parameter name. */
            \__('The "%s" parameter must be a positive integer.', 'amelia-stay'),
            $field
        ));
    }
    /**
     * Parse a strict `Y-m-d` string in the target timezone.
     *
     * @param string       $raw      Trimmed date string.
     * @param string       $field    Field name.
     * @param DateTimeZone $timezone Target timezone.
     * @return \DateTimeImmutable|\WP_Error
     */
    private static function parse_ymd_string(string $raw, string $field, DateTimeZone $timezone)
    {
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $raw, $timezone);
        $errors = DateTimeImmutable::getLastErrors();
        $has_errors = \is_array($errors) && (0 < $errors['warning_count'] || 0 < $errors['error_count']);
        if (!$parsed instanceof DateTimeImmutable || $has_errors || $parsed->format('Y-m-d') !== $raw) {
            return \AmeliaStay\Infrastructure\WP\Abilities\Support\AbilityErrorMapper::invalid_field($field, \sprintf(
                /* translators: %s: input parameter name. */
                \__('The "%s" parameter must be a valid YYYY-MM-DD date.', 'amelia-stay'),
                $field
            ));
        }
        return $parsed;
    }
}
