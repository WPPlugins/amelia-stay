<?php

/**
 * Dashboard translation labels.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\WP\Translations\Pages\Dashboard;

defined( 'ABSPATH' ) || exit;

/**
 * Provides WordPress-localized labels for the dashboard page.
 */
final class DashboardLabels
{
    /**
     * Get dashboard labels.
     *
     * @return array<string, mixed>
     */
    public static function all(): array
    {
        return array('title' => \__('Dashboard', 'amelia-stay'), 'messages' => array('loading' => \__('Loading dashboard', 'amelia-stay'), 'loadFailed' => \__('Dashboard data could not be loaded. Please try again.', 'amelia-stay')), 'actions' => array('newBooking' => \__('New booking', 'amelia-stay'), 'bookingMenu' => \__('Booking actions', 'amelia-stay'), 'openInCalendar' => \__('Open in Calendar', 'amelia-stay'), 'today' => \__('Today', 'amelia-stay')), 'metrics' => array('title' => \__('Today at a glance', 'amelia-stay'), 'arrivals' => \__('Arrivals', 'amelia-stay'), 'departures' => \__('Departures', 'amelia-stay'), 'inHouse' => \__('In house now', 'amelia-stay'), 'remaining' => \__('{count} remaining', 'amelia-stay'), 'noArrivals' => \__('No arrivals today', 'amelia-stay'), 'noDepartures' => \__('No departures today', 'amelia-stay'), 'completed' => \__('{completed} of {total} completed', 'amelia-stay'), 'staying' => \__('{count} staying another night', 'amelia-stay'), 'nextArrival' => \__('Next arrival {time}', 'amelia-stay'), 'arrivalOverdue' => \__('Arrival overdue since {time}', 'amelia-stay')), 'bookings' => self::bookings(), 'setup' => self::setup());
    }
    /**
     * Get the setup labels: the booking page notice and the demo data banner.
     *
     * @return array<string, mixed>
     */
    private static function setup(): array
    {
        return array('bookingPage' => array('title' => \__('Guests cannot book yet', 'amelia-stay'), 'description' => \__('Your booking page is not published.', 'amelia-stay'), 'action' => \__('Review and publish', 'amelia-stay')), 'demo' => array('title' => \__('You are looking at demo data', 'amelia-stay'), 'description' => \__('A sample hotel with rooms, prices and bookings. Remove it when you are ready to set up your own property.', 'amelia-stay'), 'remove' => \__('Remove demo data', 'amelia-stay'), 'confirm' => \__('Remove the demo property, its rooms, prices and bookings? This cannot be undone.', 'amelia-stay'), 'failed' => \__('The demo data could not be removed. Please try again.', 'amelia-stay')));
    }
    /**
     * Get daily booking labels.
     *
     * @return array<string, mixed>
     */
    private static function bookings(): array
    {
        return array('title' => \__('Daily bookings', 'amelia-stay'), 'search' => \__('Search guest, booking reference or accommodation', 'amelia-stay'), 'searchCompact' => \__('Search bookings', 'amelia-stay'), 'searchMobile' => \__('Guest, booking or accommodation', 'amelia-stay'), 'remaining' => \__('Remaining ({count})', 'amelia-stay'), 'completedFilter' => \__('Completed ({count})', 'amelia-stay'), 'completion' => \__('Completion', 'amelia-stay'), 'mode' => \__('Booking mode', 'amelia-stay'), 'movementType' => \__('Type', 'amelia-stay'), 'counted' => \__('{label} ({count})', 'amelia-stay'), 'movements' => array('arrivals' => \__('Arrival', 'amelia-stay'), 'departures' => \__('Departure', 'amelia-stay'), 'inHouse' => \__('In house', 'amelia-stay')), 'overdue' => \__('Overdue', 'amelia-stay'), 'dueOut' => \__('Due out', 'amelia-stay'), 'nights' => \__('1 night | {count} nights', 'amelia-stay'), 'nightsRemaining' => \__('1 night left | {count} nights left', 'amelia-stay'), 'unassigned' => \__('Unassigned', 'amelia-stay'), 'emptyTitle' => \__('No bookings for this view', 'amelia-stay'), 'emptyDescription' => \__('Try another booking view, status, or search.', 'amelia-stay'), 'views' => array('all' => \__('Arrivals & departures', 'amelia-stay'), 'arrivals' => \__('Arrivals', 'amelia-stay'), 'departures' => \__('Departures', 'amelia-stay'), 'inHouse' => \__('In house', 'amelia-stay')), 'columns' => array('time' => \__('Time', 'amelia-stay'), 'guest' => \__('Guest / booking', 'amelia-stay'), 'stay' => \__('Stay', 'amelia-stay'), 'accommodation' => \__('Accommodation', 'amelia-stay'), 'status' => \__('Status', 'amelia-stay')));
    }
}
