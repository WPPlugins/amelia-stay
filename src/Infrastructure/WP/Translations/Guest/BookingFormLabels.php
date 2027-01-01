<?php

/**
 * Guest booking form labels.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Translations\Guest;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\Container\ContainerFactory;
/** Text shared by the PHP templates and the checkout store. */
final class BookingFormLabels
{
    /**
     * All labels of the search and calendar.
     *
     * @return array<string, string>
     */
    public static function all(): array
    {
        $labels = \array_merge(self::search(), self::calendar(), self::messages(), \AmeliaStay\Infrastructure\WP\Translations\Guest\BookingResultsLabels::all(), \AmeliaStay\Infrastructure\WP\Translations\Guest\BookingRoomLabels::all(), \AmeliaStay\Infrastructure\WP\Translations\Guest\BookingDetailsLabels::all(), self::payment_states(), \AmeliaStay\Infrastructure\WP\Translations\Guest\BookingConfirmationLabels::all(), \AmeliaStay\Infrastructure\WP\Translations\Guest\BookingAccommodationLabels::all());
        foreach (ContainerFactory::get_module_registry()->all() as $module) {
            $labels = \array_replace($labels, $module->guest_labels());
        }
        return $labels;
    }
    /**
     * Search labels.
     *
     * @return array<string, string>
     */
    private static function search(): array
    {
        return array(
            'stepsLabel' => \__('Booking steps', 'amelia-stay'),
            'stepRoom' => \__('Room', 'amelia-stay'),
            'stepDetails' => \__('Details & payment', 'amelia-stay'),
            'stepConfirmation' => \__('Confirmation', 'amelia-stay'),
            'stepCompleted' => \__('completed', 'amelia-stay'),
            'close' => \__('Close', 'amelia-stay'),
            'edit' => \__('Edit', 'amelia-stay'),
            'done' => \__('Done', 'amelia-stay'),
            'tryAgain' => \__('Try again', 'amelia-stay'),
            'checkIn' => \__('Check-in', 'amelia-stay'),
            'checkOut' => \__('Check-out', 'amelia-stay'),
            'extras' => \__('Extras', 'amelia-stay'),
            /* translators: {name} is the extra name, {quantity} the number booked. */
            'extrasItemQuantity' => \__('{name} × {quantity}', 'amelia-stay'),
            'guests' => \__('Guests', 'amelia-stay'),
            'selectDate' => \__('Select date', 'amelia-stay'),
            'checkAvailability' => \__('Check availability', 'amelia-stay'),
            'update' => \__('Update', 'amelia-stay'),
            'chooseDates' => \__('Choose dates', 'amelia-stay'),
            'clear' => \__('Clear', 'amelia-stay'),
            'apply' => \__('Apply', 'amelia-stay'),
            'selectCheckIn' => \__('Select check-in', 'amelia-stay'),
            /* translators: {date}: formatted dates, counts or guest labels. */
            'selectCheckOutAfter' => \__('{date} → select check-out', 'amelia-stay'),
            /* translators: {from}, {to}, {nights}: formatted dates, counts or guest labels. */
            'datesSelected' => \__('{from} → {to} · {nights}', 'amelia-stay'),
            /* translators: {from}, {to}: formatted dates, counts or guest labels. */
            'dateRange' => \__('{from} to {to}', 'amelia-stay'),
            'previousMonth' => \__('Previous month', 'amelia-stay'),
            'nextMonth' => \__('Next month', 'amelia-stay'),
        );
    }
    /**
     * Calendar labels.
     *
     * @return array<string, string>
     */
    private static function calendar(): array
    {
        return array(
            'legendYourDates' => \__('Your dates', 'amelia-stay'),
            'legendNewDates' => \__('New dates', 'amelia-stay'),
            'legendUnavailable' => \__('Unavailable', 'amelia-stay'),
            /* translators: {nights}: formatted dates, counts or guest labels. */
            'minStayTitle' => \__('Minimum stay {nights}', 'amelia-stay'),
            /* translators: {date}, {firstValid}: formatted dates, counts or guest labels. */
            'minStayHint' => \__('for arrival on {date}. Choose {firstValid} or later as check-out.', 'amelia-stay'),
            'noCheckOutTitle' => \__('No check-out possible', 'amelia-stay'),
            /* translators: {date}: formatted dates, counts or guest labels. */
            'noCheckOutHint' => \__('for arrival on {date}. Pick another arrival day.', 'amelia-stay'),
            /* translators: {nights}: formatted dates, counts or guest labels. */
            'minStayLegend' => \__('Minimum stay {nights}', 'amelia-stay'),
            /* translators: {nights}: formatted dates, counts or guest labels. */
            'minNightsShort' => \__('Min. {nights}', 'amelia-stay'),
            'checkOutCleared' => \__('Your check-out date is not available for this arrival. Pick another check-out.', 'amelia-stay'),
            'checkingMinStay' => \__('Checking minimum stay…', 'amelia-stay'),
            'calendarHintPage' => \__('Tap a check-in date, then a check-out date. Unavailable nights cannot be selected.', 'amelia-stay'),
            'adults' => \__('Adults', 'amelia-stay'),
            'adultsHelp' => \__('Age 13 or older', 'amelia-stay'),
            'children' => \__('Children', 'amelia-stay'),
            'childrenHelp' => \__('Age 0 to 12', 'amelia-stay'),
            'addAdult' => \__('Add an adult', 'amelia-stay'),
            'removeAdult' => \__('Remove an adult', 'amelia-stay'),
            'addChild' => \__('Add a child', 'amelia-stay'),
            'removeChild' => \__('Remove a child', 'amelia-stay'),
            /* translators: {guests}: guest count, e.g. "4 guests". */
            'maxGuests' => \__('Up to {guests} per room.', 'amelia-stay'),
            /* translators: {guests}, {adults}: guest and adult counts, e.g. "4 guests", "2 adults". */
            'maxGuestsAdults' => \__('Up to {guests} per room, no more than {adults}.', 'amelia-stay'),
            /* translators: {guests}, {children}: guest and child counts, e.g. "4 guests", "2 children". */
            'maxGuestsChild' => \__('Up to {guests} per room, no more than {children}.', 'amelia-stay'),
            /* translators: {guests}, {adults}, {children}: guest, adult and child counts. */
            'maxGuestsBoth' => \__('Up to {guests} per room, no more than {adults} and {children}.', 'amelia-stay'),
            'dayCheckIn' => \__('check-in', 'amelia-stay'),
            'dayCheckOut' => \__('check-out', 'amelia-stay'),
            'dayInRange' => \__('selected night', 'amelia-stay'),
            'dayUnavailable' => \__('unavailable', 'amelia-stay'),
            /* translators: Guest-facing notice for a temporary inventory hold. */
            'dayHeld' => \__('on hold, may become available', 'amelia-stay'),
            'dayNoCheckOut' => \__('check-out not possible', 'amelia-stay'),
            'dayTooLong' => \__('longer than the maximum stay', 'amelia-stay'),
            'dayTooShort' => \__('too short a stay', 'amelia-stay'),
            'dayStartsStay' => \__('select to check in on this day', 'amelia-stay'),
            'dayPast' => \__('past date', 'amelia-stay'),
            /* translators: {date}: formatted dates, counts or guest labels. */
            'announceCheckIn' => \__('Check-in {date}. Now pick check-out.', 'amelia-stay'),
        );
    }
    /**
     * Messages labels.
     *
     * @return array<string, string>
     */
    private static function messages(): array
    {
        return array(
            /* translators: {from}, {to}: formatted dates, counts or guest labels. */
            'announceDates' => \__('{from} to {to} selected.', 'amelia-stay'),
            'datesInPast' => \__('These dates are in the past. Pick new dates.', 'amelia-stay'),
            'selectStayDates' => \__('Select your check-in and check-out dates.', 'amelia-stay'),
            /* translators: {nights}: formatted dates, counts or guest labels. */
            'rangeTooLong' => \__('Stays can be at most {nights}. Pick a shorter stay.', 'amelia-stay'),
            /* translators: {adults}, {children}: formatted dates, counts or guest labels. */
            'guestsSummary' => \__('{adults} · {children}', 'amelia-stay'),
            'totalUnit' => \__('total', 'amelia-stay'),
            'errorRateLimited' => \__('Too many requests. Wait a moment and try again.', 'amelia-stay'),
            'errorNetwork' => \__('Check your internet connection and try again.', 'amelia-stay'),
            'errorServer' => \__('Try again in a moment.', 'amelia-stay'),
            'errorAreaSearch' => \__('We could not check availability.', 'amelia-stay'),
            'errorAreaCalendar' => \__('We could not load availability. You can still pick dates.', 'amelia-stay'),
            'errorAreaRoom' => \__('We could not hold this room.', 'amelia-stay'),
            'errorCheckDates' => \__('We could not check these dates.', 'amelia-stay'),
            'errorAreaDetails' => \__('We could not check availability and price.', 'amelia-stay'),
            'errorAreaConfirmation' => \__('We could not load your booking.', 'amelia-stay'),
            /* translators: {value} is the room area. */
            'sizeSqm' => \__('{value} m²', 'amelia-stay'),
            /* translators: {value} is the room area. */
            'sizeSqft' => \__('{value} ft²', 'amelia-stay'),
            'calendarLoaded' => \__('Availability loaded.', 'amelia-stay'),
        );
    }
    /**
     * Hold and confirmation refusal messages.
     *
     * @return array<string, string>
     */
    private static function payment_states(): array
    {
        return array(
            'holdExpired' => \__('We held this room for 15 minutes and the time ran out. Check availability and price again to continue. Your details stay filled in.', 'amelia-stay'),
            'checkAvailabilityAndPrice' => \__('Check availability and price', 'amelia-stay'),
            'roomSold' => \__('This room was just booked by someone else. Nothing was charged. Choose another room for the same dates; your details stay filled in.', 'amelia-stay'),
            /* translators: Guest-facing notice for a temporary inventory hold. */
            'roomHeld' => \__('This room is now on hold for another booking in progress. Nothing was charged. Choose another room for the same dates; your details stay filled in. It may become available again if that booking is not completed.', 'amelia-stay'),
            'seeAvailableRooms' => \__('See available rooms', 'amelia-stay'),
            'bookingInProgress' => \__('You already have a booking in progress. Finish it before you book another room.', 'amelia-stay'),
            /* translators: {total}, {dueNow}: formatted booking amounts. */
            'priceChanged' => \__('The price has changed. The new total is {total} and you pay {dueNow} now.', 'amelia-stay'),
            /* translators: {total}, {dueNow}: formatted booking amounts. */
            'priceChangedNoDeposit' => \__('The price has changed. The new total is {total}.', 'amelia-stay'),
            /* translators: {total}, {dueNow}: formatted booking amounts. */
            'priceChangedToProperty' => \__('The price has changed. The new total is {total}. The property will ask you for the {dueNow} deposit.', 'amelia-stay'),
            /* translators: {total}: formatted booking amount. */
            'priceChangedToPropertyFull' => \__('The price has changed. The new total is {total}. The property will ask you for the full amount.', 'amelia-stay'),
            'stillAvailable' => \__('Still available. The price has not changed.', 'amelia-stay'),
        );
    }
}
