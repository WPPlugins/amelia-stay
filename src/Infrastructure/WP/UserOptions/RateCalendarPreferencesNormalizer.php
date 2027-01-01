<?php

/**
 * Rate calendar personal display preferences.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\UserOptions;

defined( 'ABSPATH' ) || exit;

/** Validates the independent rate calendar preference resource. */
final class RateCalendarPreferencesNormalizer
{
    /**
     * Get default display preferences.
     *
     * @return array<string, bool>
     */
    public static function defaults(): array
    {
        return array('occupancy_percentage' => \false, 'remaining_rooms' => \true, 'length_of_stay' => \true);
    }
    /**
     * Validate all known fields before persistence.
     *
     * @param array<string, mixed> $input Input.
     */
    public static function is_valid_complete_payload(array $input): bool
    {
        foreach (array_keys(self::defaults()) as $key) {
            if (!isset($input[$key]) || !is_bool($input[$key])) {
                return \false;
            }
        }
        return \true;
    }
    /**
     * Fall back independently for invalid stored values.
     *
     * @param array<string, mixed> $input Stored input.
     * @return array<string, bool>
     */
    public static function normalize(array $input): array
    {
        $values = self::defaults();
        foreach ($values as $key => $default) {
            $values[$key] = isset($input[$key]) && is_bool($input[$key]) ? $input[$key] : $default;
        }
        return $values;
    }
}
