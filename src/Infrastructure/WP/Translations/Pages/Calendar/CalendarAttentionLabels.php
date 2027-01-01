<?php

/**
 * Calendar attention menu labels.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\WP\Translations\Pages\Calendar;

defined( 'ABSPATH' ) || exit;

/**
 * Labels for the combined calendar attention menu.
 */
final class CalendarAttentionLabels
{
    /**
     * Get attention menu labels.
     *
     * @return array<string, string>
     */
    public static function all(): array
    {
        return array('count' => \__('Needs attention · {count}', 'amelia-stay'), 'conflicts' => \__('1 calendar conflict | {count} calendar conflicts', 'amelia-stay'));
    }
}
