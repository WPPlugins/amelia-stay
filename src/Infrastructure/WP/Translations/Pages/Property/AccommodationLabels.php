<?php

/**
 * Accommodations tab translation labels.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\WP\Translations\Pages\Property;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\WP\Translations\TranslationSupport;
/**
 * Labels for the Property > Accommodations tab.
 */
final class AccommodationLabels
{
    /**
     * Get accommodations tab labels.
     *
     * @return array<string, mixed>
     */
    public static function all(): array
    {
        return array('search' => \__('Search by name', 'amelia-stay'), 'addButton' => \__('Add accommodations', 'amelia-stay'), 'fields' => self::fields(), 'filters' => array('accommodationType' => \__('Accommodation type', 'amelia-stay')), 'service' => self::service(), 'status' => array('active' => \__('Active', 'amelia-stay'), 'inactive' => \__('Inactive', 'amelia-stay')), 'group' => array('count' => \__('1 accommodation | {count} accommodations', 'amelia-stay')), 'emptyGroup' => array('title' => \__('No accommodations in this type yet', 'amelia-stay'), 'subtitle' => \__('This type can’t be booked until it has at least one accommodation.', 'amelia-stay'), 'action' => \__('Add accommodation', 'amelia-stay')), 'empty' => array('title' => \__('No accommodations yet', 'amelia-stay'), 'subtitle' => \__('Add the accommodations guests stay in. Each one belongs to an accommodation type and can be assigned to bookings.', 'amelia-stay'), 'filteredTitle' => \__('No accommodations found', 'amelia-stay'), 'filteredSubtitle' => \__('Try adjusting your search or filters.', 'amelia-stay'), 'errorSubtitle' => \__('Check your connection and try again.', 'amelia-stay'), 'retry' => \__('Try again', 'amelia-stay')), 'editTable' => array('title' => \__('Edit accommodations table', 'amelia-stay'), 'subtitle' => \__('Choose which accommodation columns are visible and reorder them.', 'amelia-stay')), 'actions' => self::actions(), 'form' => array('nameHint' => \__('Must be unique in this property.', 'amelia-stay'), 'floorHint' => \__('Optional. Shown in the accommodations list.', 'amelia-stay'), 'notesHint' => \__('Visible to staff only.', 'amelia-stay'), 'housekeepingHint' => \__('Inspected and clean accommodations are assigned first. Staff see a warning at check-in when one needs cleaning.', 'amelia-stay'), 'statusHint' => \__('Inactive accommodations can’t be booked or assigned and don’t appear on the calendar.', 'amelia-stay')), 'add' => self::add(), 'edit' => array('title' => \__('Edit accommodation', 'amelia-stay'), 'typeChangeTitle' => \__('1 upcoming booking on {name} | {count} upcoming bookings on {name}', 'amelia-stay'), 'typeChangeDescription' => \__('They stay on {name}. Check that guests and rates still fit {type}.', 'amelia-stay'), 'inactiveDescription' => \__('Bookings stay on {name}, but the calendar won’t show them. Move them to another accommodation first.', 'amelia-stay')), 'delete' => array('title' => \__('Delete accommodation {name}?', 'amelia-stay'), 'description' => \__('It will be removed from {type} and from the calendar. Past bookings keep their records.', 'amelia-stay'), 'upcomingTitle' => \__('1 upcoming booking is assigned to {name} | {count} upcoming bookings are assigned to {name}', 'amelia-stay'), 'upcomingDescription' => \__('They will move to Unassigned.', 'amelia-stay'), 'blocksTitle' => \__('{name} has 1 blocked date range | {name} has {count} blocked date ranges', 'amelia-stay'), 'blocksChoice' => \__('Blocked dates', 'amelia-stay'), 'blocksMove' => \__('Keep them closed for any {type}', 'amelia-stay'), 'blocksDelete' => \__('Delete them and open the dates', 'amelia-stay')), 'validation' => self::validation(), 'messages' => self::messages());
    }
    /**
     * Table column labels used by the edit-table defaults.
     *
     * @return array<string, string>
     */
    public static function columns(): array
    {
        if (!TranslationSupport::can_translate()) {
            return array('name' => 'Name', 'accommodationType' => 'Accommodation type', 'status' => 'Status', 'floor' => 'Floor', 'notes' => 'Notes');
        }
        return array('name' => \__('Name', 'amelia-stay'), 'accommodationType' => \__('Accommodation type', 'amelia-stay'), 'status' => \__('Status', 'amelia-stay'), 'floor' => \__('Floor', 'amelia-stay'), 'notes' => \__('Notes', 'amelia-stay'));
    }
    /**
     * Form field labels.
     *
     * @return array<string, string>
     */
    private static function fields(): array
    {
        return array('name' => \__('Name', 'amelia-stay'), 'accommodationType' => \__('Accommodation type', 'amelia-stay'), 'floor' => \__('Floor', 'amelia-stay'), 'housekeeping' => \__('Housekeeping', 'amelia-stay'), 'status' => \__('Status', 'amelia-stay'), 'notes' => \__('Notes', 'amelia-stay'));
    }
    /**
     * Row, drawer and status menu actions.
     *
     * @return array<string, mixed>
     */
    private static function actions(): array
    {
        return array('edit' => \__('Edit', 'amelia-stay'), 'delete' => \__('Delete', 'amelia-stay'), 'editTable' => \__('Edit table', 'amelia-stay'), 'more' => \__('More actions', 'amelia-stay'), 'setPeriod' => array('outOfOrder' => \__('Set out of order…', 'amelia-stay'), 'outOfService' => \__('Set out of service…', 'amelia-stay')), 'editPeriod' => array('outOfOrder' => \__('Edit out of order period…', 'amelia-stay'), 'outOfService' => \__('Edit out of service period…', 'amelia-stay')), 'endPeriod' => array('outOfOrder' => \__('End out of order', 'amelia-stay'), 'outOfService' => \__('End out of service', 'amelia-stay')));
    }
    /**
     * Out of order / out of service chip and its tooltip.
     *
     * @return array<string, mixed>
     */
    private static function service(): array
    {
        return array(
            'out_of_order' => \__('Out of order', 'amelia-stay'),
            'out_of_service' => \__('Out of service', 'amelia-stay'),
            /* translators: {status}: service status, {date}: short end date */
            'until' => \__('{status} · until {date}', 'amelia-stay'),
            /* translators: {date}: period start date */
            'since' => \__('Since {date}', 'amelia-stay'),
            'impact' => array('out_of_order' => \__('Not available for booking', 'amelia-stay'), 'out_of_service' => \__('Bookable with a warning', 'amelia-stay')),
        );
    }
    /**
     * Add dialog labels.
     *
     * @return array<string, string>
     */
    private static function add(): array
    {
        return array('title' => \__('Add accommodations', 'amelia-stay'), 'count' => \__('Number of accommodations', 'amelia-stay'), 'namingPattern' => \__('Naming pattern', 'amelia-stay'), 'sequential' => \__('Sequential numbers', 'amelia-stay'), 'prefix' => \__('Prefix + number', 'amelia-stay'), 'prefixExample' => \__('Garden-1, Garden-2…', 'amelia-stay'), 'prefixField' => \__('Prefix', 'amelia-stay'), 'startFrom' => \__('Start from', 'amelia-stay'), 'preview' => \__('Preview', 'amelia-stay'), 'more' => \__('…and {count} more', 'amelia-stay'), 'submitOne' => \__('Add accommodation', 'amelia-stay'), 'submitMany' => \__('Add {count} accommodations', 'amelia-stay'), 'submitShort' => \__('Add', 'amelia-stay'), 'submitShortMany' => \__('Add {count}', 'amelia-stay'));
    }
    /**
     * Validation messages.
     *
     * @return array<string, string>
     */
    private static function validation(): array
    {
        return array('typeRequired' => \__('Select an accommodation type.', 'amelia-stay'), 'nameRequired' => \__('Name is required.', 'amelia-stay'), 'nameTaken' => \__('“{name}” is already in use.', 'amelia-stay'), 'nameUnavailable' => \__('This name is already in use in this property.', 'amelia-stay'), 'namesTaken' => \__('Already in use: {names}.', 'amelia-stay'), 'namesUnavailable' => \__('Some of these names are already in use in this property.', 'amelia-stay'), 'prefixRequired' => \__('Prefix is required.', 'amelia-stay'), 'startInvalid' => \__('Enter a whole number.', 'amelia-stay'));
    }
    /**
     * Toast messages.
     *
     * @return array<string, string>
     */
    private static function messages(): array
    {
        return array('loadFailed' => \__('Accommodations could not be loaded.', 'amelia-stay'), 'createdOne' => \__('Accommodation added.', 'amelia-stay'), 'createdMany' => \__('1 accommodation added. | {count} accommodations added.', 'amelia-stay'), 'updated' => \__('Accommodation updated.', 'amelia-stay'), 'deleted' => \__('Accommodation {name} deleted.', 'amelia-stay'), 'deletedWithBookings' => \__('Accommodation {name} deleted. 1 booking moved to Unassigned. | Accommodation {name} deleted. {count} bookings moved to Unassigned.', 'amelia-stay'), 'saveFailed' => \__('Accommodation could not be saved.', 'amelia-stay'), 'deleteFailed' => \__('Accommodation could not be deleted.', 'amelia-stay'), 'inHouse' => \__('A guest is checked in to this accommodation. Move the stay before deleting it.', 'amelia-stay'), 'notFound' => \__('This accommodation no longer exists. Refresh the page.', 'amelia-stay'), 'periodSaved' => \__('Service period saved.', 'amelia-stay'), 'periodEnded' => \__('Service period ended.', 'amelia-stay'), 'periodSaveFailed' => \__('Service period could not be saved.', 'amelia-stay'));
    }
}
