<?php

/**
 * Blocked dates labels.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\WP\Translations\Pages\Calendar;

defined( 'ABSPATH' ) || exit;

/**
 * Translations for blocked dates: create, edit and delete them on the calendar.
 */
final class CalendarBlockLabels
{
    /**
     * Get blocked dates labels.
     *
     * @return array<string, mixed>
     */
    public static function all(): array
    {
        return array('title' => \__('Blocked dates', 'amelia-stay'), 'createTitle' => \__('Block dates', 'amelia-stay'), 'editTitle' => \__('Edit blocked dates', 'amelia-stay'), 'createAction' => \__('Block dates', 'amelia-stay'), 'createDescription' => \__('Close dates without a booking', 'amelia-stay'), 'save' => \__('Save', 'amelia-stay'), 'edit' => \__('Edit', 'amelia-stay'), 'delete' => \__('Delete', 'amelia-stay'), 'accommodationType' => \__('Accommodation type', 'amelia-stay'), 'accommodation' => \__('Accommodation', 'amelia-stay'), 'anyAccommodation' => \__('Any {type}', 'amelia-stay'), 'startDate' => \__('First blocked night', 'amelia-stay'), 'endDate' => \__('Open again on', 'amelia-stay'), 'notes' => \__('Notes', 'amelia-stay'), 'noNotes' => \__('No notes', 'amelia-stay'), 'scopeHint' => \__('With any {type}, one {type} stays closed and Amelia Stay picks which one.', 'amelia-stay'), 'conflictTitle' => \__('Some of these nights are already booked', 'amelia-stay'), 'conflictBody' => \__('Blocking them leaves fewer accommodations than bookings. Move or cancel a booking to resolve it.', 'amelia-stay'), 'saveAnyway' => \__('Block anyway', 'amelia-stay'), 'deleteTitle' => \__('Delete these blocked dates?', 'amelia-stay'), 'deleteBody' => \__('The dates open for booking again.', 'amelia-stay'), 'assignmentBody' => \__('{number} is blocked on these dates. Choose another accommodation or change the dates.', 'amelia-stay'), 'assignmentCardMeta' => \__('Blocked · {range} · 1 night | Blocked · {range} · {nights} nights', 'amelia-stay'), 'validation' => array('accommodationType' => \__('Choose an accommodation type.', 'amelia-stay'), 'startDate' => \__('Choose the first blocked night.', 'amelia-stay'), 'endDate' => \__('Choose a date after the first blocked night.', 'amelia-stay')), 'messages' => array('saved' => \__('Blocked dates saved.', 'amelia-stay'), 'deleted' => \__('Blocked dates deleted.', 'amelia-stay'), 'saveFailed' => \__('Could not save the blocked dates. Please try again.', 'amelia-stay'), 'deleteFailed' => \__('Could not delete the blocked dates. Please try again.', 'amelia-stay'), 'loadFailed' => \__('Could not load the blocked dates. Please try again.', 'amelia-stay')));
    }
}
