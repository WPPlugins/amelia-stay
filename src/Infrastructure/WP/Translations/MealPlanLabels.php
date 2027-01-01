<?php

/**
 * Meal plan translations.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\WP\Translations;

defined( 'ABSPATH' ) || exit;

/**
 * The only source of the meal plan labels, so the admin and the booking form show the same text.
 *
 * Keys are the values of {@see \AmeliaStay\Domain\RatePlan\ValueObject\MealPlan}.
 */
final class MealPlanLabels
{
    /**
     * Label of each meal plan, keyed by meal plan key.
     *
     * @return array<string, string>
     */
    public static function all(): array
    {
        return array('room_only' => \__('Room only', 'amelia-stay'), 'breakfast' => \__('Breakfast included', 'amelia-stay'), 'half_board' => \__('Half board', 'amelia-stay'), 'full_board' => \__('Full board', 'amelia-stay'), 'all_inclusive' => \__('All inclusive', 'amelia-stay'));
    }
}
