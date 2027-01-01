<?php

/**
 * Calendar conflict review labels.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\WP\Translations\Pages\Calendar;

defined( 'ABSPATH' ) || exit;

/**
 * Labels for reviewing grouped calendar conflicts.
 */
final class CalendarConflictLabels
{
    /**
     * Get conflict dialog labels.
     *
     * @return array<string, string>
     */
    public static function all(): array
    {
        return array('availabilityCountOne' => \__('{count} availability conflict', 'amelia-stay'), 'availabilityCountMany' => \__('{count} availability conflicts', 'amelia-stay'), 'conflictCountOne' => \__('{count} conflict', 'amelia-stay'), 'conflictCountMany' => \__('{count} conflicts', 'amelia-stay'), 'relatedBookings' => \__('Related bookings · {count}', 'amelia-stay'), 'affectedNight' => \__('{range} · {count} affected night', 'amelia-stay'), 'affectedNights' => \__('{range} · {count} affected nights', 'amelia-stay'), 'roomShort' => \__('{count} accommodation short each night', 'amelia-stay'), 'roomsShort' => \__('{count} accommodations short each night', 'amelia-stay'), 'title' => \__('Calendar conflicts', 'amelia-stay'), 'empty' => \__('No calendar conflicts.', 'amelia-stay'), 'viewCalendar' => \__('View in calendar', 'amelia-stay'), 'reviewUnassigned' => \__('Review unassigned bookings', 'amelia-stay'), 'roomHelp' => \__('Open a booking to review the overlap and change its accommodation or dates.', 'amelia-stay'));
    }
}
