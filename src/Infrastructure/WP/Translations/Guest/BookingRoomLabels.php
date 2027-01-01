<?php

/**
 * Room-details guest labels.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Translations\Guest;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\WP\Translations\MealPlanLabels;
/** Copy for room rates, prices and picking new dates. */
final class BookingRoomLabels
{
    /**
     * Room labels.
     *
     * @return array<string, string>
     */
    public static function all(): array
    {
        return \array_merge(self::rates(), self::meal_plans());
    }
    /**
     * Meal line of a rate card, one label per meal plan key, read from the shared source so the
     * booking form shows the text the admin shows.
     *
     * @return array<string, string>
     */
    private static function meal_plans(): array
    {
        $labels = array();
        foreach (MealPlanLabels::all() as $key => $label) {
            $labels['mealPlan' . \str_replace('_', '', \ucwords($key, '_'))] = $label;
        }
        return $labels;
    }
    /**
     * Rate, price and new-dates labels.
     *
     * @return array<string, string>
     */
    private static function rates(): array
    {
        return array(
            /* translators: {percent}, {count}: formatted discount amounts, terms or minimum nights. */
            'losTermsPercent' => \__('{percent}% for {count}+ nights', 'amelia-stay'),
            /* translators: {amount}, {count}: formatted discount amounts, terms or minimum nights. */
            'losTermsFixed' => \__('{amount}/night for {count}+ nights', 'amelia-stay'),
            /* translators: {amount}: formatted discount amounts, terms or minimum nights. */
            'losNegativeAmount' => \__('−{amount}', 'amelia-stay'),
            'roomDetails' => \__('Room details', 'amelia-stay'),
            'aboutRoom' => \__('About this room', 'amelia-stay'),
            'amenities' => \__('Amenities', 'amelia-stay'),
            'availability' => \__('Availability', 'amelia-stay'),
            'cancellation' => \__('Cancellation', 'amelia-stay'),
            'checkInOutTitle' => \__('Check-in and check-out', 'amelia-stay'),
            /* translators: {from}, {until}: formatted dates, amounts or counts. */
            'checkInOutLine' => \__('Check-in from {from} · Check-out until {until}', 'amelia-stay'),
            /* translators: {time}: formatted dates, amounts or counts. */
            'checkInFromOnly' => \__('Check-in from {time}', 'amelia-stay'),
            /* translators: {time}: formatted dates, amounts or counts. */
            'checkOutUntilOnly' => \__('Check-out until {time}', 'amelia-stay'),
            'chooseYourRate' => \__('Choose your rate', 'amelia-stay'),
            'onePerBooking' => \__('1 room per booking', 'amelia-stay'),
            /* translators: {amount}: formatted dates, amounts or counts. */
            'perNight' => \__('{amount} / night', 'amelia-stay'),
            'priceForStay' => \__('Price for your stay', 'amelia-stay'),
            /* translators: {date}: formatted dates, amounts or counts. */
            'nightLine' => \__('{date} · 1 night', 'amelia-stay'),
            'taxesAndFees' => \__('Taxes and fees', 'amelia-stay'),
            'included' => \__('Included', 'amelia-stay'),
            /* translators: {nights}: formatted dates, amounts or counts. */
            'totalForNights' => \__('Total for {nights}', 'amelia-stay'),
            'payNow' => \__('Pay now', 'amelia-stay'),
            'payAtProperty' => \__('Pay at the property', 'amelia-stay'),
            /* translators: {date}: formatted dates, amounts or counts. */
            'payBy' => \__('Pay by {date}', 'amelia-stay'),
            'depositToPropertyRow' => \__('Deposit, paid to the property', 'amelia-stay'),
            'fullToPropertyRow' => \__('Full amount, paid to the property', 'amelia-stay'),
            'bookThisRoom' => \__('Book this room', 'amelia-stay'),
            /* translators: {amount}: formatted dates, amounts or counts. */
            'bookThisRoomTotal' => \__('Book this room · {amount}', 'amelia-stay'),
            /* translators: {from}, {to}, {guests}: formatted dates, amounts or counts. */
            'roomCaption' => \__('{from} → {to} · {guests}', 'amelia-stay'),
            'previousPhoto' => \__('Previous photo', 'amelia-stay'),
            'nextPhoto' => \__('Next photo', 'amelia-stay'),
            /* translators: {index}, {count}: formatted dates, amounts or counts. */
            'photoCounter' => \__('{index} / {count}', 'amelia-stay'),
            /* translators: {count}: formatted dates, amounts or counts. */
            'morePhotos' => \__('+{count}', 'amelia-stay'),
            /* translators: {range}: formatted dates, amounts or counts. */
            'notAvailableLead' => \__('Not available for {range}.', 'amelia-stay'),
            'pickNewDates' => \__('Pick new dates in the calendar.', 'amelia-stay'),
            'checkingPrice' => \__('Checking price…', 'amelia-stay'),
            /* translators: {amount}: formatted dates, amounts or counts. */
            'fromAmount' => \__('from {amount}', 'amelia-stay'),
            'notAvailable' => \__('Not available', 'amelia-stay'),
            'useDatesAndChooseRate' => \__('Use these dates and choose rate', 'amelia-stay'),
            'useDates' => \__('Use these dates', 'amelia-stay'),
            /* translators: {range}: formatted dates, amounts or counts. */
            'searchChangesTo' => \__('Your search changes to {range} and other rooms are checked again.', 'amelia-stay'),
            /* translators: {range}: formatted dates, amounts or counts. */
            'newDatesSubline' => \__('{range} · new dates', 'amelia-stay'),
            /* translators: {date}: formatted dates, amounts or counts. */
            'cancelFreeUntil' => \__('Free cancellation until {date}', 'amelia-stay'),
            'cancelFreeBeforeArrival' => \__('Free cancellation before arrival', 'amelia-stay'),
            'cancelNonRefundablePaidInFull' => \__('Non-refundable · paid in full when you book', 'amelia-stay'),
            'cancelNonRefundable' => \__('Non-refundable', 'amelia-stay'),
            /* translators: {amount}: formatted dates, amounts or counts. */
            'cancelFeeNow' => \__('Cancelling costs {amount}', 'amelia-stay'),
            /* translators: {date}: last day of free cancellation; {amount}: the fee for cancelling now. */
            'cancelFeeAfterFree' => \__('Free cancellation ended {date} · cancelling costs {amount}', 'amelia-stay'),
        );
    }
}
