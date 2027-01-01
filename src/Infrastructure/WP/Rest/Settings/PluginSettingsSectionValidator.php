<?php

/**
 * Strict validation for admin settings section writes.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Rest\Settings;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\WP\Options\PluginSettingsFields;
use AmeliaStay\Infrastructure\WP\Options\PluginSettingsNormalizer;
use AmeliaStay\Infrastructure\WP\Options\PluginSettingsSections;
/**
 * Rejects what {@see PluginSettingsNormalizer::normalize()} would silently clamp.
 *
 * Ranges and enums come from the normalizer's public constants, so a value this
 * validator accepts is always a no-op for the normalizer. Free text is sanitized,
 * never rejected. All field errors are collected; nothing is thrown. A key a module
 * registers ({@see PluginSettingsFields}) is validated by its field; a key no module on
 * this blog registers is unknown for the section, like any other unknown key.
 */
final class PluginSettingsSectionValidator
{
    /**
     * Integer keys and their inclusive bounds (null = unbounded).
     *
     * @var array<string, array{0: int, 1: int|null}>
     */
    private const INT_RANGES = array('decimal_places' => array(PluginSettingsNormalizer::MIN_DECIMAL_PLACES, PluginSettingsNormalizer::MAX_DECIMAL_PLACES), 'log_retention_days' => array(PluginSettingsNormalizer::MIN_LOG_RETENTION_DAYS, null));
    /**
     * Enum keys and their allowed values.
     *
     * @var array<string, list<string>>
     */
    private const ENUMS = array('decimal_separator' => PluginSettingsNormalizer::DECIMAL_SEPARATORS, 'thousand_separator' => PluginSettingsNormalizer::THOUSAND_SEPARATORS, 'symbol_position' => PluginSettingsNormalizer::SYMBOL_POSITIONS, 'room_size_unit' => PluginSettingsNormalizer::ROOM_SIZE_UNITS);
    /**
     * Strict boolean keys.
     *
     * @var list<string>
     */
    private const BOOLS = array('admin_notify_on_booking', 'delete_data_on_uninstall');
    /**
     * Keys that accept an empty string (use fallback) or a valid email address.
     *
     * @var list<string>
     */
    private const EMAILS = array('reply_to', 'admin_notify_email');
    /**
     * Free-text keys passed through sanitize_text_field.
     *
     * @var list<string>
     */
    private const TEXTS = array('sender_name');
    /**
     * Price separators that must not be the same character.
     *
     * @var list<string>
     */
    private const SEPARATORS = array('decimal_separator', 'thousand_separator');
    /**
     * Validate one section fragment.
     *
     * @param string               $section     Known section name.
     * @param array<string, mixed> $input       Decoded JSON object body.
     * @param string[]             $known_hooks Hooks of the scheduled tasks that may be toggled.
     * @param array<string, mixed> $current     Stored settings; a partial write is checked against the keys it does not send.
     */
    public function validate(string $section, array $input, array $known_hooks, array $current = array()): \AmeliaStay\Infrastructure\WP\Rest\Settings\PluginSettingsSectionValidation
    {
        $allowed = PluginSettingsSections::keys_for($section);
        $values = array();
        $toggles = array();
        $usage_tracking_enabled = null;
        $errors = array();
        foreach ($input as $key => $value) {
            $key = (string) $key;
            if (!\in_array($key, $allowed, \true)) {
                $errors[] = self::field_error($key, \__('Unknown key for this section.', 'amelia-stay'));
                continue;
            }
            if (PluginSettingsSections::SCHEDULED_TASKS_KEY === $key) {
                $toggles = $this->validate_toggles($value, $known_hooks, $errors);
                continue;
            }
            if (PluginSettingsSections::USAGE_TRACKING_KEY === $key) {
                list($usage_tracking_enabled, $message) = $this->validate_bool($value);
                if (null !== $message) {
                    $errors[] = self::field_error($key, $message);
                }
                continue;
            }
            list($accepted, $message) = $this->validate_field($key, $value);
            if (null !== $message) {
                $errors[] = self::field_error($key, $message);
                continue;
            }
            $values[$key] = $accepted;
        }
        foreach ($this->equal_separator_keys($values, $current) as $key) {
            unset($values[$key]);
            $errors[] = self::field_error($key, \__('Decimal and thousand separator must be different.', 'amelia-stay'));
        }
        return new \AmeliaStay\Infrastructure\WP\Rest\Settings\PluginSettingsSectionValidation($values, $toggles, $errors, $usage_tracking_enabled);
    }
    /**
     * Separator keys of this write that would leave both separators on the same character.
     *
     * The separator that is not sent is read from the stored settings, so a partial write
     * cannot produce a pair the normalizer would have to repair. When both are sent, the
     * thousand separator carries the error.
     *
     * @param array<string, mixed> $values  Accepted values of this write.
     * @param array<string, mixed> $current Stored settings.
     * @return list<string>
     */
    private function equal_separator_keys(array $values, array $current): array
    {
        $sent = \array_values(\array_intersect(self::SEPARATORS, \array_keys($values)));
        if (array() === $sent) {
            return array();
        }
        $effective = \array_merge(PluginSettingsNormalizer::defaults(), $current, $values);
        if ($effective['decimal_separator'] !== $effective['thousand_separator']) {
            return array();
        }
        return array((string) \end($sent));
    }
    /**
     * Validate one stored key.
     *
     * @param string $key   Stored settings key (already known to belong to the section).
     * @param mixed  $value Raw JSON value.
     * @return array{0: mixed, 1: string|null} Accepted value and error message (null when accepted).
     */
    private function validate_field(string $key, $value): array
    {
        $field = PluginSettingsFields::get($key);
        if (null !== $field) {
            return $field->validate($value);
        }
        if (isset(self::INT_RANGES[$key])) {
            return $this->validate_int($value, self::INT_RANGES[$key][0], self::INT_RANGES[$key][1]);
        }
        if (isset(self::ENUMS[$key])) {
            return $this->validate_enum($value, self::ENUMS[$key]);
        }
        if (\in_array($key, self::BOOLS, \true)) {
            return $this->validate_bool($value);
        }
        if (\in_array($key, self::EMAILS, \true)) {
            return $this->validate_email($value);
        }
        if (\in_array($key, self::TEXTS, \true)) {
            return \is_string($value) ? array(\sanitize_text_field($value), null) : array(null, \__('Must be text.', 'amelia-stay'));
        }
        return array(null, \__('Unknown key for this section.', 'amelia-stay'));
    }
    /**
     * Strict boolean.
     *
     * @param mixed $value Raw value.
     * @return array{0: bool|null, 1: string|null}
     */
    private function validate_bool($value): array
    {
        return \is_bool($value) ? array($value, null) : array(null, \__('Must be true or false.', 'amelia-stay'));
    }
    /**
     * Integer within an inclusive range.
     *
     * @param mixed    $value Raw value; only PHP integers (JSON numbers without fraction) pass.
     * @param int      $min   Lower bound.
     * @param int|null $max   Upper bound or null.
     * @return array{0: int|null, 1: string|null}
     */
    private function validate_int($value, int $min, ?int $max): array
    {
        if (\is_int($value) && $value >= $min && (null === $max || $value <= $max)) {
            return array($value, null);
        }
        if (null === $max) {
            /* translators: %d: minimum allowed value */
            return array(null, \sprintf(\__('Must be an integer of at least %d.', 'amelia-stay'), $min));
        }
        /* translators: 1: minimum allowed value, 2: maximum allowed value */
        return array(null, \sprintf(\__('Must be an integer between %1$d and %2$d.', 'amelia-stay'), $min, $max));
    }
    /**
     * String from a fixed list.
     *
     * @param mixed    $value   Raw value.
     * @param string[] $allowed Allowed values.
     * @return array{0: string|null, 1: string|null}
     */
    private function validate_enum($value, array $allowed): array
    {
        if (\is_string($value) && \in_array($value, $allowed, \true)) {
            return array($value, null);
        }
        /* translators: %s: comma-separated list of allowed values */
        return array(null, \sprintf(\__('Must be one of: %s.', 'amelia-stay'), \implode(', ', $allowed)));
    }
    /**
     * Empty string (fallback) or a valid email address.
     *
     * @param mixed $value Raw value.
     * @return array{0: string|null, 1: string|null}
     */
    private function validate_email($value): array
    {
        if (\is_string($value)) {
            $trimmed = \trim($value);
            if ('' === $trimmed) {
                return array('', null);
            }
            if (\false !== \is_email($trimmed)) {
                return array($trimmed, null);
            }
        }
        return array(null, \__('Must be a valid email address or empty.', 'amelia-stay'));
    }
    /**
     * List of {hook, enabled} objects for known tasks.
     *
     * @param mixed                                       $value       Raw `scheduled_tasks` value.
     * @param string[]                                    $known_hooks Allowed hooks.
     * @param list<array{field: string, message: string}> $errors      Error collector (by reference).
     * @return list<array{hook: string, enabled: bool}>
     */
    private function validate_toggles($value, array $known_hooks, array &$errors): array
    {
        $key = PluginSettingsSections::SCHEDULED_TASKS_KEY;
        $arrayIsListFunction = function (array $array): bool {
            if (function_exists('array_is_list')) {
                return array_is_list($array);
            }
            if ($array === []) {
                return \true;
            }
            $current_key = 0;
            foreach ($array as $key => $noop) {
                if ($key !== $current_key) {
                    return \false;
                }
                ++$current_key;
            }
            return \true;
        };
        if (!\is_array($value) || !$arrayIsListFunction($value)) {
            $errors[] = self::field_error($key, \__('Must be a list of {hook, enabled} objects.', 'amelia-stay'));
            return array();
        }
        $toggles = array();
        $seen = array();
        foreach ($value as $index => $item) {
            list($toggle, $error) = $this->validate_toggle_item($item, $known_hooks, $seen);
            if (null !== $error) {
                $errors[] = self::field_error($key . '.' . $index . '.' . $error[0], $error[1]);
                continue;
            }
            $seen[$toggle['hook']] = \true;
            $toggles[] = $toggle;
        }
        return $toggles;
    }
    /**
     * Validate one `{hook, enabled}` item.
     *
     * @param mixed               $item        Raw list item.
     * @param string[]            $known_hooks Allowed hooks.
     * @param array<string, true> $seen        Hooks already accepted earlier in the list.
     * @return array{0: array{hook: string, enabled: bool}|null, 1: array{0: string, 1: string}|null}
     *         Accepted toggle, or (sub-field, message) error.
     */
    private function validate_toggle_item($item, array $known_hooks, array $seen): array
    {
        $hook = \is_array($item) ? $item['hook'] ?? null : null;
        $enabled = \is_array($item) ? $item['enabled'] ?? null : null;
        if (!\is_string($hook) || !\in_array($hook, $known_hooks, \true)) {
            return array(null, array('hook', \__('Unknown scheduled task.', 'amelia-stay')));
        }
        if (!\is_bool($enabled)) {
            return array(null, array('enabled', \__('Must be true or false.', 'amelia-stay')));
        }
        if (isset($seen[$hook])) {
            return array(null, array('hook', \__('Scheduled task listed more than once.', 'amelia-stay')));
        }
        return array(array('hook' => $hook, 'enabled' => $enabled), null);
    }
    /**
     * Field error entry in the shared `{field, message}` shape.
     *
     * @param string $field   Field path (plain key or `scheduled_tasks.{i}.hook`).
     * @param string $message Translated message.
     * @return array{field: string, message: string}
     */
    private static function field_error(string $field, string $message): array
    {
        return array('field' => \esc_html($field), 'message' => $message);
    }
}
