<?php

/**
 * Shared overdue departure labels for Dashboard and Calendar.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\WP\Translations\Pages\Calendar;

defined( 'ABSPATH' ) || exit;

/** Overdue departure queue labels. */
final class CalendarOverdueLabels
{
    /**
     * Get translated labels.
     *
     * @return array<string, string>
     */
    public static function all(): array
    {
        return array('title' => \__('Overdue departures', 'amelia-stay'), 'count' => \__('1 overdue departure | {count} overdue departures', 'amelia-stay'), 'subtitle' => \__('1 guest still checked in after checkout | {count} guests still checked in after checkout', 'amelia-stay'), 'helper' => \__('Open a booking to check out the guest or update their stay.', 'amelia-stay'), 'roomLabel' => \__('Accommodation', 'amelia-stay'), 'unknownRoom' => \__('Accommodation details unavailable', 'amelia-stay'), 'unassigned' => \__('Unassigned', 'amelia-stay'), 'openBooking' => \__('Open booking', 'amelia-stay'), 'openBookingAccessible' => \__('Open booking for {guest}, {reference}', 'amelia-stay'), 'empty' => \__('No overdue departures.', 'amelia-stay'), 'due' => \__('Due {date} · {time}', 'amelia-stay'), 'room' => \__('{number}', 'amelia-stay'), 'roomRisk' => \__('This accommodation also has another active stay or arrival due. Review both bookings before checking in another guest.', 'amelia-stay'), 'riskCount' => \__('1 overdue departure shares an accommodation with another active stay or arrival due. | {count} overdue departures share an accommodation with another active stay or arrival due.', 'amelia-stay'));
    }
}
