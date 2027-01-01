<?php

/**
 * Results-step guest labels.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Translations\Guest;

defined( 'ABSPATH' ) || exit;

/** Copy for the public results cards and empty states. */
final class BookingResultsLabels
{
    /**
     * Results labels.
     *
     * @return array<string, string>
     */
    public static function all(): array
    {
        return array(
            'resultsLoading' => \__('Checking availability…', 'amelia-stay'),
            /* translators: {nights}, {guests}: formatted dates, amounts, counts or property labels. */
            'resultsSubtitle' => \__('Prices are for {nights}, {guests}, taxes included', 'amelia-stay'),
            /* translators: {nights}, {guests}: formatted dates, amounts, counts or property labels. */
            'resultsSubtitleTaxesAdded' => \__('Prices are for {nights}, {guests}, incl. added taxes & fees', 'amelia-stay'),
            /* translators: {nights}, {guests}: formatted dates, amounts, counts or property labels. */
            'resultsSubtitleStay' => \__('Prices are for {nights}, {guests}', 'amelia-stay'),
            'fromLabel' => \__('From', 'amelia-stay'),
            /* translators: {nights}: formatted dates, amounts, counts or property labels. */
            'nightsTaxesIncluded' => \__('{nights} · taxes included', 'amelia-stay'),
            /* translators: {nights}: formatted dates, amounts, counts or property labels. */
            'nightsTaxesAdded' => \__('{nights} · incl. added taxes & fees', 'amelia-stay'),
            /* translators: {amount}, {rates}: formatted dates, amounts, counts or property labels. */
            'fromPerNight' => \__('from {amount} per night · {rates}', 'amelia-stay'),
            'chooseRate' => \__('Choose rate', 'amelia-stay'),
            'details' => \__('Details', 'amelia-stay'),
            'viewDetails' => \__('View details', 'amelia-stay'),
            'onlyOneLeft' => \__('Only 1 left', 'amelia-stay'),
            /* translators: {range}: formatted dates, amounts, counts or property labels. */
            'notAvailableFor' => \__('Not available for {range}', 'amelia-stay'),
            'viewRoomAndDates' => \__('View room and dates', 'amelia-stay'),
            'unavailableGroupTitle' => \__('Not available for your dates', 'amelia-stay'),
            'unavailableGroupText' => \__('You can still view these rooms and pick other dates', 'amelia-stay'),
            'changeGuests' => \__('Change guests', 'amelia-stay'),
            /* translators: {name}, {guests}: formatted dates, amounts, counts or property labels. */
            'hiddenRoomName' => \__('{name} ({guests})', 'amelia-stay'),
            /* translators: {date}: formatted dates, amounts, counts or property labels. */
            'reasonSoldOut' => \__('Fully booked on {date}.', 'amelia-stay'),
            /* translators: {date} is the first night blocked by a hold. */
            'reasonHeld' => \__('On hold for a booking in progress on {date}. It may become available again soon.', 'amelia-stay'),
            /* translators: {nights}: formatted dates, amounts, counts or property labels. */
            'reasonMinStay' => \__('Minimum stay {nights}.', 'amelia-stay'),
            /* translators: {date}: formatted dates, amounts, counts or property labels. */
            'reasonCta' => \__('No arrivals on {date}.', 'amelia-stay'),
            /* translators: {date}: formatted dates, amounts, counts or property labels. */
            'reasonCtd' => \__('No departures on {date}.', 'amelia-stay'),
            /* translators: {nights}: formatted dates, amounts, counts or property labels. */
            'reasonMaxStay' => \__('Maximum stay {nights}.', 'amelia-stay'),
            /* translators: {hours}: formatted dates, amounts, counts or property labels. */
            'reasonMinAdvance' => \__('Book at least {hours} ahead.', 'amelia-stay'),
            'reasonGeneric' => \__('Not available for these dates.', 'amelia-stay'),
            /* translators: {from}, {to}: formatted dates, amounts, counts or property labels. */
            'emptySoldOutTitle' => \__('No rooms available for {from} to {to}', 'amelia-stay'),
            'emptySoldOutText' => \__('All rooms are booked on these nights. Change your dates, or open a room to see its calendar.', 'amelia-stay'),
            /* translators: Guest-facing notice for a temporary inventory hold. */
            'emptyHeldText' => \__('Some rooms are on hold for bookings in progress on these nights. They may become available again soon, so check back shortly or change your dates.', 'amelia-stay'),
            'emptyNoRatesText' => \__('Some of these nights are not open for booking yet. Change your dates, or open a room to see its calendar.', 'amelia-stay'),
            'changeDates' => \__('Change dates', 'amelia-stay'),
            /* translators: {property}: formatted dates, amounts, counts or property labels. */
            'roomsAt' => \__('Rooms at {property}', 'amelia-stay'),
            /* translators: {nights}: formatted dates, amounts, counts or property labels. */
            'minStayCardTitle' => \__('Minimum stay is {nights}', 'amelia-stay'),
            /* translators: {from} and {to} are the selected dates; {searched} is the selected night count; {rooms} is a comma-separated list of room type names; {nights} is the minimum night count. */
            'minStayCardText' => \__('You searched {from} to {to} ({searched}). The minimum stay for {rooms} is {nights} when you arrive on this day.', 'amelia-stay'),
            /* translators: {range}, {nights}: formatted dates, amounts, counts or property labels. */
            'searchMinStay' => \__('Search {range} ({nights})', 'amelia-stay'),
            'emptyCtaTitle' => \__('Arrivals are not possible on this day', 'amelia-stay'),
            /* translators: {date}: formatted dates, amounts, counts or property labels. */
            'emptyCtaText' => \__('Check-in is not available on {date}. Pick another arrival day.', 'amelia-stay'),
            'emptyCtdTitle' => \__('Departures are not possible on this day', 'amelia-stay'),
            /* translators: {date}: formatted dates, amounts, counts or property labels. */
            'emptyCtdText' => \__('Check-out is not available on {date}. Pick another departure day.', 'amelia-stay'),
            /* translators: {nights}: formatted dates, amounts, counts or property labels. */
            'emptyMaxTitle' => \__('Maximum stay is {nights}', 'amelia-stay'),
            /* translators: {date}, {nights}: formatted dates, amounts, counts or property labels. */
            'emptyMaxText' => \__('Stays arriving {date} can be at most {nights}.', 'amelia-stay'),
            'emptyAdvanceTitle' => \__('This arrival is too soon', 'amelia-stay'),
            /* translators: {hours}: formatted dates, amounts, counts or property labels. */
            'emptyAdvanceText' => \__('Book at least {hours} before arrival. Pick a later arrival day.', 'amelia-stay'),
            /* translators: {guests}: formatted dates, amounts, counts or property labels. */
            'emptyOccupancyTitle' => \__('No room fits {guests}', 'amelia-stay'),
            /* translators: {max}: formatted dates, amounts, counts or property labels. */
            'emptyOccupancyText' => \__('The largest room takes {max}. Change the number of guests.', 'amelia-stay'),
            'freeCancellationAvailable' => \__('Free cancellation available', 'amelia-stay'),
        );
    }
}
