<?php

/**
 * Calendar preference validation and normalization.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\UserOptions;

defined( 'ABSPATH' ) || exit;

/**
 * Keeps persisted personal calendar preferences on a stable, typed shape.
 */
final class CalendarPreferencesNormalizer
{
    /**
     * Preference keys that must contain strict boolean values.
     *
     * @var string[]
     */
    private const BOOLEAN_KEYS = array('occupancy_percentage', 'room_type_availability', 'base_room_rate', 'booking_source_icon', 'stay_length', 'highlight_today', 'highlight_weekends', 'remember_status_filters', 'remember_expanded_room_types', 'keyboard_shortcuts');
    /**
     * Supported default calendar ranges.
     *
     * @var string[]
     */
    private const CALENDAR_RANGES = array('four_days', 'one_week', 'two_weeks', 'three_weeks');
    /**
     * Default preference values.
     *
     * @return array<string, bool|string|array<int, int>>
     */
    public static function defaults(): array
    {
        return array('occupancy_percentage' => \true, 'room_type_availability' => \true, 'base_room_rate' => \true, 'base_rate_plan_ids' => array(), 'booking_source_icon' => \true, 'stay_length' => \true, 'default_range' => 'two_weeks', 'highlight_today' => \true, 'highlight_weekends' => \true, 'remember_status_filters' => \true, 'remember_expanded_room_types' => \false, 'keyboard_shortcuts' => \true);
    }
    /**
     * Determine whether a complete REST payload has valid preference values.
     *
     * Unknown fields are allowed because normalization discards them.
     *
     * @param array<string, mixed> $input Raw preference payload.
     */
    public static function is_valid_complete_payload(array $input): bool
    {
        foreach (self::BOOLEAN_KEYS as $key) {
            if (!\array_key_exists($key, $input) || !\is_bool($input[$key])) {
                return \false;
            }
        }
        return \array_key_exists('default_range', $input) && \is_string($input['default_range']) && \in_array($input['default_range'], self::CALENDAR_RANGES, \true) && (!\array_key_exists('base_rate_plan_ids', $input) || self::normalize_plan_ids($input['base_rate_plan_ids']) === $input['base_rate_plan_ids']);
    }
    /**
     * Normalize partial or persisted preferences into the complete known shape.
     *
     * Invalid or missing values fall back independently to their defaults.
     *
     * @param array<string, mixed> $input Raw preferences.
     * @return array<string, bool|string|array<int, int>>
     */
    public static function normalize(array $input): array
    {
        $normalized = self::defaults();
        foreach (self::BOOLEAN_KEYS as $key) {
            if (\array_key_exists($key, $input) && \is_bool($input[$key])) {
                $normalized[$key] = $input[$key];
            }
        }
        if (isset($input['default_range']) && \is_string($input['default_range']) && \in_array($input['default_range'], self::CALENDAR_RANGES, \true)) {
            $normalized['default_range'] = $input['default_range'];
        }
        $normalized['base_rate_plan_ids'] = self::normalize_plan_ids($input['base_rate_plan_ids'] ?? array());
        return $normalized;
    }
    /**
     * Keep only positive property and rate-plan identifiers.
     *
     * @param mixed $input Persisted property selections.
     * @return array<int, int>
     */
    private static function normalize_plan_ids($input): array
    {
        if (!\is_array($input)) {
            return array();
        }
        return \array_filter($input, static fn($plan_id, $property_id): bool => \is_int($property_id) && $property_id > 0 && \is_int($plan_id) && $plan_id > 0, \ARRAY_FILTER_USE_BOTH);
    }
}
