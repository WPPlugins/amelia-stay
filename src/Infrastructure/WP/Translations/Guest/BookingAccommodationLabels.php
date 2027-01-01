<?php

/**
 * Accommodation page guest labels.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Translations\Guest;

defined( 'ABSPATH' ) || exit;

/** Copy for the single-accommodation page and its booking box. */
final class BookingAccommodationLabels
{
    /**
     * Labels shared with the checkout store.
     *
     * @return array<string, string>
     */
    public static function all(): array
    {
        return array(
            'changeDatesOrGuests' => \__('Change dates or guests', 'amelia-stay'),
            'bookNow' => \__('Book now', 'amelia-stay'),
            /* translators: {amount}: formatted dates, prices or counts. */
            'bookNowTotal' => \__('Book now · {amount}', 'amelia-stay'),
            'notChargedYet' => \__('You won\'t be charged yet', 'amelia-stay'),
            /* translators: {nights}, {amount}: formatted dates, prices or counts. */
            'stayPriceLine' => \__('{nights} · taxes included · {amount} per night', 'amelia-stay'),
            /* translators: {nights}, {amount}: formatted dates, prices or counts. */
            'stayPriceLineAdded' => \__('{nights} · incl. added taxes & fees · {amount} per night', 'amelia-stay'),
            'notAvailableBoxTitle' => \__('Not available for these dates', 'amelia-stay'),
            /* translators: {from}, {to}: formatted dates, prices or counts. */
            'notAvailableBoxText' => \__('{from} to {to} is fully booked.', 'amelia-stay'),
            /* translators: {from}, {to} are stay dates. */
            'notAvailableBoxTextHeld' => \__('{from} to {to} is on hold for a booking in progress. It may become available again soon.', 'amelia-stay'),
            /* translators: {date}, {nights}, {picked}: formatted dates, prices or counts. */
            'minStayBoxText' => \__('For arrival on {date}, stays need at least {nights}. You picked {picked}.', 'amelia-stay'),
            /* translators: {range}: formatted dates, prices or counts. */
            'fullyBookedSubline' => \__('{range} · fully booked', 'amelia-stay'),
            /* translators: {range} is the formatted stay date range. */
            'heldSubline' => \__('{range} · on hold', 'amelia-stay'),
            /* translators: {range}, {picked}: formatted dates, prices or counts. */
            'pickedSubline' => \__('{range} · {picked} selected', 'amelia-stay'),
            'nightsTitle' => \__('Nights', 'amelia-stay'),
            'selectDates' => \__('Select dates', 'amelia-stay'),
            'pickDatesForPrices' => \__('Pick dates to see prices', 'amelia-stay'),
            'breadcrumbDetails' => \__('Details & payment', 'amelia-stay'),
        );
    }
}
