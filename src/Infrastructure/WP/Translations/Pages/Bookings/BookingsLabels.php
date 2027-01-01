<?php

/**
 * Bookings page labels.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\WP\Translations\Pages\Bookings;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\WP\Translations\TranslationSupport;
/**
 * Translations for the bookings list.
 */
final class BookingsLabels
{
    /**
     * Get labels.
     *
     * @return array<string,mixed>
     */
    public static function all(): array
    {
        return array_merge(self::columns(), self::view_labels(), array('guestCount' => __('{count} guests', 'amelia-stay'), 'oneGuest' => __('1 guest', 'amelia-stay'), 'sources' => array('online' => __('Online', 'amelia-stay'), 'manual' => __('Manual', 'amelia-stay'), 'phone' => __('Phone', 'amelia-stay'), 'ical' => __('Imported', 'amelia-stay')), 'tentative' => __('Tentative', 'amelia-stay'), 'title' => __('Bookings', 'amelia-stay'), 'search' => __('Search bookings', 'amelia-stay'), 'newBooking' => __('New booking', 'amelia-stay'), 'loadFailed' => __('Bookings could not be loaded. Please try again.', 'amelia-stay'), 'empty' => __('No bookings yet', 'amelia-stay'), 'emptyDescription' => __('Create a booking to get started.', 'amelia-stay'), 'noResults' => __('No matching bookings', 'amelia-stay'), 'noResultsDescription' => __('Try a different search or clear your filters.', 'amelia-stay'), 'clear' => __('Clear filters', 'amelia-stay'), 'retry' => __('Retry', 'amelia-stay'), 'actions' => __('Actions', 'amelia-stay'), 'open' => __('Open booking', 'amelia-stay'), 'editTable' => array('action' => __('Edit table', 'amelia-stay'), 'title' => __('Edit bookings table', 'amelia-stay'), 'subtitle' => __('Choose which booking columns are visible and reorder them.', 'amelia-stay')), 'allTypes' => __('Accommodation type', 'amelia-stay'), 'unassigned' => __('Unassigned', 'amelia-stay'), 'missingGuest' => __('Guest details unavailable', 'amelia-stay'), 'optionsFailed' => __('Accommodation options could not be loaded. Retry before creating a booking.', 'amelia-stay')));
    }
    /**
     * View, date and row presentation labels.
     *
     * @return array<string,mixed>
     */
    private static function view_labels(): array
    {
        return array('oneNight' => __('1 night', 'amelia-stay'), 'nights' => __('{count} nights', 'amelia-stay'), 'adultsShort' => __('{count}A', 'amelia-stay'), 'childrenShort' => __('{count}C', 'amelia-stay'), 'unit' => __('{number}', 'amelia-stay'), 'oneArrival' => __('1 arrival', 'amelia-stay'), 'arrivals' => __('{count} arrivals', 'amelia-stay'), 'inDays' => __('In {count} days', 'amelia-stay'), 'scrollLeft' => __('Scroll columns left', 'amelia-stay'), 'scrollRight' => __('Scroll columns right', 'amelia-stay'), 'date' => __('Date', 'amelia-stay'), 'issue' => __('Issue', 'amelia-stay'), 'views' => array('upcoming' => __('Upcoming', 'amelia-stay'), 'in_house' => __('In-house', 'amelia-stay'), 'needs_action' => __('Needs action', 'amelia-stay'), 'past' => __('Past', 'amelia-stay'), 'all' => __('All', 'amelia-stay')), 'presets' => array('anyUpcoming' => __('Any upcoming', 'amelia-stay'), 'any' => __('Any', 'amelia-stay'), 'anyDate' => __('Any date', 'amelia-stay'), 'today' => __('Today', 'amelia-stay'), 'tomorrow' => __('Tomorrow', 'amelia-stay'), 'yesterday' => __('Yesterday', 'amelia-stay'), 'next7' => __('Next 7 days', 'amelia-stay'), 'next30' => __('Next 30 days', 'amelia-stay'), 'last7' => __('Last 7 days', 'amelia-stay'), 'last30' => __('Last 30 days', 'amelia-stay'), 'thisWeek' => __('This week', 'amelia-stay'), 'thisMonth' => __('This month', 'amelia-stay'), 'custom' => __('Custom range', 'amelia-stay')), 'dateFields' => array('check_in' => __('Check-in date', 'amelia-stay'), 'check_out' => __('Check-out date', 'amelia-stay'), 'stay' => __('Stay dates', 'amelia-stay'), 'created_at' => __('Created', 'amelia-stay')), 'issues' => array('unassigned' => __('Unassigned room', 'amelia-stay'), 'on_hold' => __('On hold', 'amelia-stay'), 'calendar_conflict' => __('Calendar conflict', 'amelia-stay'), 'transfer_overdue' => __('Transfer overdue', 'amelia-stay')), 'paymentCaptions' => array('due' => __('{amount} due', 'amelia-stay'), 'collected' => __('{amount} collected', 'amelia-stay'), 'cancellationFee' => __('{amount} cancellation fee', 'amelia-stay'), 'noShowFee' => __('{amount} no-show fee', 'amelia-stay'), 'refunded' => __('{amount} refunded', 'amelia-stay'), 'refundDue' => __('{amount} refund due', 'amelia-stay')), 'hints' => array('holdExpired' => __('Hold expired {date}', 'amelia-stay'), 'holdExpires' => __('Hold expires {date}', 'amelia-stay'), 'leavesToday' => __('Leaves today', 'amelia-stay'), 'leavesDate' => __('Leaves {date}', 'amelia-stay'), 'awaitingPayment' => __('Awaiting card payment', 'amelia-stay')));
    }
    /**
     * Get column labels without loading translations during plugin bootstrap.
     *
     * @return array<string, string>
     */
    public static function columns(): array
    {
        if (!TranslationSupport::can_translate()) {
            return array('booking' => 'Guest', 'status' => 'Status', 'total' => 'Total', 'stay' => 'Stay', 'accommodation' => 'Accommodation', 'email' => 'Email', 'payment' => 'Payment', 'source' => 'Source', 'created_at' => 'Created', 'occupancy' => 'Guests');
        }
        return array('booking' => \__('Guest', 'amelia-stay'), 'status' => \__('Status', 'amelia-stay'), 'total' => \__('Total', 'amelia-stay'), 'stay' => \__('Stay', 'amelia-stay'), 'accommodation' => \__('Accommodation', 'amelia-stay'), 'email' => \__('Email', 'amelia-stay'), 'payment' => \__('Payment', 'amelia-stay'), 'source' => \__('Source', 'amelia-stay'), 'created_at' => \__('Created', 'amelia-stay'), 'occupancy' => \__('Guests', 'amelia-stay'));
    }
}
