<?php

/**
 * Validation and normalization for {@see PluginSettings}.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Options;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Shared\ValueObject\PriceFormat;
/**
 * Pure normalization helpers for plugin settings arrays.
 */
final class PluginSettingsNormalizer
{
    /**
     * Allowed price decimal separators; the first entry is the fallback.
     *
     * @var list<string>
     */
    public const DECIMAL_SEPARATORS = PriceFormat::DECIMAL_SEPARATORS;
    /**
     * Allowed price thousand separators; the first entry is the fallback.
     *
     * @var list<string>
     */
    public const THOUSAND_SEPARATORS = PriceFormat::THOUSAND_SEPARATORS;
    /**
     * Allowed currency symbol positions; the first entry is the fallback.
     *
     * @var list<string>
     */
    public const SYMBOL_POSITIONS = PriceFormat::SYMBOL_POSITIONS;
    /**
     * Allowed room size display units; the first entry is the fallback.
     *
     * @var list<string>
     */
    public const ROOM_SIZE_UNITS = array('sqm', 'sqft');
    public const MIN_DECIMAL_PLACES = PriceFormat::MIN_DECIMAL_PLACES;
    public const MAX_DECIMAL_PLACES = PriceFormat::MAX_DECIMAL_PLACES;
    public const DEFAULT_DECIMAL_PLACES = PriceFormat::DEFAULT_DECIMAL_PLACES;
    public const MIN_LOG_RETENTION_DAYS = 1;
    /**
     * Default shape before validation: the plugin's own keys. Keys a module owns are added by
     * {@see PluginSettingsFields} while the module is registered.
     *
     * @return array<string, mixed>
     */
    public static function defaults(): array
    {
        return array('admin_notify_email' => '', 'admin_notify_on_booking' => \true, 'decimal_places' => self::DEFAULT_DECIMAL_PLACES, 'decimal_separator' => self::DECIMAL_SEPARATORS[0], 'delete_data_on_uninstall' => \false, 'feature_settings' => array(), 'log_retention_days' => \AmeliaStay\Infrastructure\WP\Options\PluginSettings::DEFAULT_LOG_RETENTION_DAYS, 'page_column_settings' => \AmeliaStay\Infrastructure\WP\Options\PluginPageColumnSettingsNormalizer::defaults(), 'reply_to' => '', 'room_size_unit' => self::ROOM_SIZE_UNITS[0], 'sender_name' => '', 'symbol_position' => self::SYMBOL_POSITIONS[0], 'thousand_separator' => self::THOUSAND_SEPARATORS[0]);
    }
    /**
     * Decode a stored option value into a partial array (invalid → empty).
     *
     * @param mixed $raw Value from {@see \get_option()}.
     * @return array<string, mixed>
     */
    public static function decode_stored($raw): array
    {
        if (\false === $raw || '' === $raw) {
            return array();
        }
        if (\is_array($raw)) {
            return self::array_is_sequential_list($raw) ? array() : $raw;
        }
        if (!\is_string($raw)) {
            return array();
        }
        $decoded = \json_decode($raw, \true);
        if (\JSON_ERROR_NONE !== \json_last_error() || !\is_array($decoded)) {
            return array();
        }
        if (self::array_is_sequential_list($decoded)) {
            return array();
        }
        return $decoded;
    }
    /**
     * Whether a non-empty JSON string failed to decode.
     *
     * @param string $json JSON text.
     */
    public static function json_string_is_invalid(string $json): bool
    {
        if ('' === $json) {
            return \false;
        }
        \json_decode($json, \true);
        return \JSON_ERROR_NONE !== \json_last_error();
    }
    /**
     * Whether a stored JSON string decodes to a root value that cannot be merged as settings (scalar, list, null).
     *
     * Valid stored shapes decode to an associative array (JSON object or PHP associative array). Sequential JSON
     * arrays (lists), scalars, and null trigger repair.
     *
     * @param string $json JSON text (caller ensures non-empty when meaningful).
     */
    public static function stored_json_root_is_not_associative_array(string $json): bool
    {
        if ('' === $json) {
            return \false;
        }
        if (self::json_string_is_invalid($json)) {
            return \false;
        }
        $decoded = \json_decode($json, \true);
        if (!\is_array($decoded)) {
            return \true;
        }
        return self::array_is_sequential_list($decoded);
    }
    /**
     * Whether an array is a JSON-array-style sequential list (0..n-1), not an object-like map.
     *
     * @param array<mixed> $arr Decoded array root.
     */
    private static function array_is_sequential_list(array $arr): bool
    {
        if (\function_exists('array_is_list')) {
            return \array_is_list($arr);
        }
        $n = \count($arr);
        if (0 === $n) {
            return \true;
        }
        return \array_keys($arr) === \range(0, $n - 1);
    }
    /**
     * Merge incoming data with defaults and clamp values.
     *
     * Keys that are neither the plugin's own nor registered by a module are kept unchanged, so a
     * module's saved value survives while the module is not active, and so does a value of an earlier release that nothing reads.
     *
     * @param array<string, mixed> $data Raw merged data.
     * @return array<string, mixed>
     */
    public static function normalize(array $data): array
    {
        $defaults = self::defaults();
        $out = \array_merge($defaults, $data);
        $out['sender_name'] = \sanitize_text_field((string) $out['sender_name']);
        $out['reply_to'] = \sanitize_email((string) $out['reply_to']);
        $out['admin_notify_on_booking'] = self::coerce_bool($out['admin_notify_on_booking']);
        $out['admin_notify_email'] = \sanitize_email((string) $out['admin_notify_email']);
        $out = self::normalize_price_settings($out);
        $out['room_size_unit'] = self::normalize_room_size_unit($out['room_size_unit']);
        $log = (int) $out['log_retention_days'];
        if (self::MIN_LOG_RETENTION_DAYS > $log) {
            $log = \AmeliaStay\Infrastructure\WP\Options\PluginSettings::DEFAULT_LOG_RETENTION_DAYS;
        }
        $out['log_retention_days'] = $log;
        $out['delete_data_on_uninstall'] = self::coerce_bool($out['delete_data_on_uninstall']);
        $out['page_column_settings'] = \AmeliaStay\Infrastructure\WP\Options\PluginPageColumnSettingsNormalizer::normalize($out['page_column_settings']);
        $out['feature_settings'] = \AmeliaStay\Infrastructure\WP\Options\PluginFeatureSettingsNormalizer::normalize($out['feature_settings']);
        // Module keys: normalized while registered; otherwise the stored value stays as it is.
        return \AmeliaStay\Infrastructure\WP\Options\PluginSettingsFields::normalize($out);
    }
    /**
     * Normalize global price formatting settings.
     *
     * The currency symbol is not a setting: it always comes from the currency of the
     * amount. A thousand separator equal to the decimal separator is replaced, so the
     * stored pair can always be read back unambiguously.
     *
     * @param array<string, mixed> $settings Settings array.
     * @return array<string, mixed>
     */
    private static function normalize_price_settings(array $settings): array
    {
        $decimal_separator = (string) $settings['decimal_separator'];
        if (!\in_array($decimal_separator, self::DECIMAL_SEPARATORS, \true)) {
            $decimal_separator = self::DECIMAL_SEPARATORS[0];
        }
        $settings['decimal_separator'] = $decimal_separator;
        $decimal_places = (int) $settings['decimal_places'];
        if ($decimal_places < self::MIN_DECIMAL_PLACES || $decimal_places > self::MAX_DECIMAL_PLACES) {
            $decimal_places = self::DEFAULT_DECIMAL_PLACES;
        }
        $settings['decimal_places'] = $decimal_places;
        $thousand_separator = (string) $settings['thousand_separator'];
        if (!\in_array($thousand_separator, self::THOUSAND_SEPARATORS, \true)) {
            $thousand_separator = self::THOUSAND_SEPARATORS[0];
        }
        if ($thousand_separator === $decimal_separator) {
            $thousand_separator = PriceFormat::fallback_thousand_separator($decimal_separator);
        }
        $settings['thousand_separator'] = $thousand_separator;
        $symbol_position = (string) $settings['symbol_position'];
        if (!\in_array($symbol_position, self::SYMBOL_POSITIONS, \true)) {
            $symbol_position = self::SYMBOL_POSITIONS[0];
        }
        $settings['symbol_position'] = $symbol_position;
        // Free-text symbol settings were removed in AMST-234; stored copies are dropped, not converted.
        unset($settings['price_prefix'], $settings['price_suffix']);
        return $settings;
    }
    /**
     * Sanitize a partial associative array from forms or JSON.
     *
     * @param array<string, mixed> $input Raw associative array fragment.
     * @return array<string, mixed>
     */
    public static function sanitize_array_fragment(array $input): array
    {
        $out = array();
        /**
         * Per-field sanitizer callables.
         *
         * @var array<string, callable(mixed): (bool|int|string)> $handlers
         */
        $handlers = array('sender_name' => static function ($v): string {
            return \sanitize_text_field((string) $v);
        }, 'reply_to' => static function ($v): string {
            return \sanitize_email((string) $v);
        }, 'admin_notify_email' => static function ($v): string {
            return \sanitize_email((string) $v);
        }, 'decimal_separator' => static function ($v): string {
            return \sanitize_text_field((string) $v);
        }, 'decimal_places' => static function ($v): int {
            return (int) $v;
        }, 'symbol_position' => static function ($v): string {
            return \sanitize_key((string) $v);
        }, 'log_retention_days' => static function ($v): int {
            return (int) $v;
        }, 'admin_notify_on_booking' => static function ($v): bool {
            return self::sanitize_bool_form_value($v);
        }, 'delete_data_on_uninstall' => static function ($v): bool {
            return self::sanitize_bool_form_value($v);
        }, 'page_column_settings' => static function ($v): array {
            return \AmeliaStay\Infrastructure\WP\Options\PluginPageColumnSettingsNormalizer::normalize($v);
        }, 'feature_settings' => static function ($v): array {
            return \AmeliaStay\Infrastructure\WP\Options\PluginFeatureSettingsNormalizer::normalize($v);
        }, 'thousand_separator' => static function ($v): string {
            // No trimming: a single space is a valid separator and normalize() enforces the allow-list.
            return (string) $v;
        }, 'room_size_unit' => static function ($v): string {
            return self::normalize_room_size_unit($v);
        });
        foreach ($handlers as $field => $handler) {
            if (!\array_key_exists($field, $input)) {
                continue;
            }
            $out[$field] = $handler($input[$field]);
        }
        return \array_merge($out, \AmeliaStay\Infrastructure\WP\Options\PluginSettingsFields::sanitize_fragment($input));
    }
    /**
     * Normalize room size display unit.
     *
     * @param mixed $value Raw unit value.
     */
    private static function normalize_room_size_unit($value): string
    {
        $unit = \sanitize_key((string) $value);
        return \in_array($unit, self::ROOM_SIZE_UNITS, \true) ? $unit : self::ROOM_SIZE_UNITS[0];
    }
    /**
     * Normalize a checkbox-style value to boolean.
     *
     * @param mixed $value Raw checkbox / toggle value.
     */
    private static function sanitize_bool_form_value($value): bool
    {
        return \AmeliaStay\Infrastructure\WP\Options\McpPluginSettings::parse_optional_bool($value) ?? self::coerce_bool($value);
    }
    /**
     * Coerce common truthy/falsey representations to boolean.
     *
     * @param mixed $value Mixed truthy representation.
     */
    public static function coerce_bool($value): bool
    {
        if (\is_bool($value)) {
            return $value;
        }
        if (!\is_scalar($value)) {
            return \false;
        }
        $s = \strtolower(\trim((string) $value));
        return '1' === $s || 'true' === $s || 'yes' === $s || 'on' === $s;
    }
}
