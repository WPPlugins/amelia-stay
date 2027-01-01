<?php

/**
 * Payload normalization helpers for Property aggregate.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Property\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\PropertyException;
/**
 * Transforms raw values into normalized payload structures.
 */
final class PropertyPayloadNormalizer
{
    /**
     * Utility class.
     */
    private function __construct()
    {
    }
    /**
     * Normalize persisted HH:MM strings for API output.
     *
     * @param string $hhmm HH:MM value from domain state.
     *
     * @return string
     */
    public static function normalize_time_for_api(string $hhmm): string
    {
        $parts = \explode(':', $hhmm);
        if (2 !== \count($parts)) {
            return $hhmm;
        }
        return \sprintf('%02d:%02d', (int) $parts[0], (int) $parts[1]);
    }
    /**
     * Validate and normalize settings map keys.
     *
     * @param array<string, mixed> $settings Settings map.
     *
     * @return array<string, mixed>
     *
     * @throws PropertyException When settings keys are invalid.
     */
    public static function normalize_settings_array(array $settings): array
    {
        foreach (\array_keys($settings) as $key) {
            if (!\is_string($key)) {
                throw new PropertyException('Settings keys must be strings.', 'ameliastay_property_invalid_field', 422, array('field' => 'settings'));
            }
        }
        return $settings;
    }
    /**
     * Decode and normalize settings payload value.
     *
     * @param mixed $raw JSON string, array, or null.
     *
     * @return array<string, mixed>
     */
    public static function decode_settings_value($raw): array
    {
        if (null === $raw || '' === $raw) {
            return array();
        }
        if (\is_array($raw)) {
            return self::normalize_settings_array($raw);
        }
        $decoded = \json_decode((string) $raw, \true);
        if (!\is_array($decoded)) {
            return array();
        }
        return self::normalize_settings_array($decoded);
    }
}
