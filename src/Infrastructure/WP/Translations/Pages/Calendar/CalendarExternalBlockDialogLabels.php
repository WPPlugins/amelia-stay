<?php

/**
 * External block assignment dialog labels.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\WP\Translations\Pages\Calendar;

defined( 'ABSPATH' ) || exit;

/**
 * Translations for unavailable rooms blocked by external calendars.
 */
final class CalendarExternalBlockDialogLabels
{
    /**
     * Get dialog labels.
     *
     * @return array<string, mixed>
     */
    public static function all(): array
    {
        return array('title' => \__('{number} isn\'t available', 'amelia-stay'), 'more' => \__('+{count} more', 'amelia-stay'), 'close' => \__('Close', 'amelia-stay'), 'changeRoom' => \__('Change accommodation', 'amelia-stay'));
    }
}
