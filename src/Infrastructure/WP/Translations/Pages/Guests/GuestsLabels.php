<?php

/**
 * Guest page translation labels.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\WP\Translations\Pages\Guests;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\WP\Translations\TranslationSupport;
/**
 * Guest page translation labels.
 */
final class GuestsLabels
{
    /**
     * Get guest management labels.
     *
     * @return array<string, mixed>
     */
    public static function all(): array
    {
        return array('title' => \__('Guests', 'amelia-stay'), 'guest' => \__('Guest', 'amelia-stay'), 'search' => \__('Search guests', 'amelia-stay'), 'nationality' => \__('Nationality', 'amelia-stay'), 'repeat' => \__('Repeat', 'amelia-stay'), 'noResultsSubtitle' => \__('Try a different search or clear your filters.', 'amelia-stay'), 'clearSearchAndFilters' => \__('Clear search and filters', 'amelia-stay'), 'emptyTitle' => \__('No guests found', 'amelia-stay'), 'emptySubtitle' => \__('Guests will appear here after they are created or attached to bookings.', 'amelia-stay'), 'guestNote' => \__('Guest note', 'amelia-stay'), 'drawer' => self::drawer(), 'idDocument' => array('type' => \__('ID document type', 'amelia-stay'), 'number' => \__('ID document number', 'amelia-stay'), 'country' => \__('Issuing country', 'amelia-stay'), 'national_id' => \__('National ID card', 'amelia-stay'), 'passport' => \__('Passport', 'amelia-stay'), 'other' => \__('Other', 'amelia-stay'), 'missing' => \__('No ID document', 'amelia-stay'), 'add' => \__('Add', 'amelia-stay'), 'summary' => \__('{type} {number} · {country}', 'amelia-stay'), 'incomplete' => \__('Fill in the document type, number and issuing country, or leave all three empty.', 'amelia-stay'), 'tooLong' => \__('Use 40 characters or fewer.', 'amelia-stay'), 'unreadable' => \__('The saved document number cannot be read. Enter it again to replace it.', 'amelia-stay')), 'manage' => self::manage(), 'statuses' => self::statuses(), 'editTable' => array('title' => \__('Edit table', 'amelia-stay'), 'subtitle' => \__('Choose visible columns and drag them into the order you prefer.', 'amelia-stay')), 'filters' => array('repeatGuests' => \__('Repeat guests (2+ stays)', 'amelia-stay'), 'firstTimeGuests' => \__('First-time guests', 'amelia-stay')), 'actions' => array('edit' => \__('Edit', 'amelia-stay'), 'editTable' => \__('Edit table', 'amelia-stay'), 'newBooking' => \__('New booking', 'amelia-stay'), 'delete' => \__('Delete', 'amelia-stay')), 'sort' => array('guestAsc' => \__('Guest asc', 'amelia-stay'), 'guestDesc' => \__('Guest desc', 'amelia-stay'), 'totalStaysAsc' => \__('Total stays asc', 'amelia-stay'), 'totalStaysDesc' => \__('Total stays desc', 'amelia-stay'), 'totalNightsAsc' => \__('Total nights asc', 'amelia-stay'), 'totalNightsDesc' => \__('Total nights desc', 'amelia-stay'), 'totalSpendAsc' => \__('Total spend asc', 'amelia-stay'), 'totalSpendDesc' => \__('Total spend desc', 'amelia-stay'), 'firstStayAsc' => \__('First stay asc', 'amelia-stay'), 'firstStayDesc' => \__('First stay desc', 'amelia-stay'), 'lastStayAsc' => \__('Last stay asc', 'amelia-stay'), 'lastStayDesc' => \__('Last stay desc', 'amelia-stay'), 'oldest' => \__('Oldest', 'amelia-stay'), 'newest' => \__('Newest', 'amelia-stay')), 'mobile' => array('stays' => \__('{count} stays', 'amelia-stay')), 'deleteDialog' => array('title' => \__('Delete guest', 'amelia-stay'), 'subtitle' => \__('This guest will be removed from your list.', 'amelia-stay'), 'namedSubtitle' => \__('Remove {name} from your guest list?', 'amelia-stay')), 'messages' => self::messages());
    }
    /**
     * Get guest table column labels.
     *
     * @return array<string, string>
     */
    public static function columns(): array
    {
        if (!TranslationSupport::can_translate()) {
            return array('cancelledBookings' => 'Cancelled bookings', 'created' => 'Created', 'email' => 'Email', 'firstStay' => 'First stay', 'guest' => 'Guest', 'id' => 'ID', 'lastStay' => 'Last stay', 'nationality' => 'Nationality', 'note' => 'Note', 'phone' => 'Phone', 'totalNights' => 'Total nights', 'totalSpend' => 'Total spend', 'totalStays' => 'Total stays');
        }
        return array('cancelledBookings' => \__('Cancelled bookings', 'amelia-stay'), 'created' => \__('Created', 'amelia-stay'), 'email' => \__('Email', 'amelia-stay'), 'firstStay' => \__('First stay', 'amelia-stay'), 'guest' => \__('Guest', 'amelia-stay'), 'id' => \__('ID', 'amelia-stay'), 'lastStay' => \__('Last stay', 'amelia-stay'), 'nationality' => \__('Nationality', 'amelia-stay'), 'note' => \__('Note', 'amelia-stay'), 'phone' => \__('Phone', 'amelia-stay'), 'totalNights' => \__('Total nights', 'amelia-stay'), 'totalSpend' => \__('Total spend', 'amelia-stay'), 'totalStays' => \__('Total stays', 'amelia-stay'));
    }
    /**
     * Guest drawer labels.
     *
     * @return array<string, mixed>
     */
    private static function drawer(): array
    {
        return array('title' => \__('Guest details', 'amelia-stay'), 'notes' => \__('Notes', 'amelia-stay'), 'linked' => \__('Linked', 'amelia-stay'), 'editGuest' => \__('Edit guest', 'amelia-stay'), 'bookingHistory' => \__('Booking history', 'amelia-stay'), 'viewAllBookings' => \__('View all bookings', 'amelia-stay'), 'totalStays' => \__('Total stays', 'amelia-stay'), 'totalNights' => \__('Total nights', 'amelia-stay'), 'totalSpend' => \__('Total spend', 'amelia-stay'), 'lastStay' => \__('Last stay', 'amelia-stay'), 'emptyBookingHistory' => \__('No bookings yet.', 'amelia-stay'), 'nights' => \__('{count} nights', 'amelia-stay'), 'amountLabels' => array('retained' => \__('retained', 'amelia-stay'), 'refunded' => \__('refunded', 'amelia-stay'), 'no_show_fee' => \__('fee', 'amelia-stay')));
    }
    /**
     * Guest add/edit labels.
     *
     * @return array<string, mixed>
     */
    private static function manage(): array
    {
        return array('addTitle' => \__('Add guest', 'amelia-stay'), 'editTitle' => \__('Edit guest', 'amelia-stay'), 'fields' => array('firstName' => \__('First name', 'amelia-stay'), 'lastName' => \__('Last name', 'amelia-stay'), 'email' => \__('Email', 'amelia-stay'), 'phone' => \__('Phone number', 'amelia-stay'), 'nationality' => \__('Nationality', 'amelia-stay'), 'preferredLanguage' => \__('Preferred language', 'amelia-stay'), 'dateOfBirth' => \__('Date of birth', 'amelia-stay'), 'gender' => \__('Gender', 'amelia-stay'), 'addressLine1' => \__('Address line 1', 'amelia-stay'), 'addressLine2' => \__('Address line 2', 'amelia-stay'), 'city' => \__('City', 'amelia-stay'), 'postalCode' => \__('Postal code', 'amelia-stay'), 'countryOfResidence' => \__('Country of residence', 'amelia-stay'), 'note' => \__('Note (Internal)', 'amelia-stay')), 'gender' => array('female' => \__('Female', 'amelia-stay'), 'male' => \__('Male', 'amelia-stay'), 'other' => \__('Other', 'amelia-stay'), 'preferNotToSay' => \__('Prefer not to say', 'amelia-stay')), 'menu' => array('details' => \__('Details', 'amelia-stay')), 'messages' => array('created' => \__('Guest created.', 'amelia-stay'), 'updated' => \__('Guest updated.', 'amelia-stay'), 'invalidLink' => \__('This guest link is invalid.', 'amelia-stay'), 'loadFailed' => \__('Guest could not be loaded.', 'amelia-stay'), 'saveFailed' => \__('Guest could not be saved.', 'amelia-stay'), 'emailTaken' => \__('A guest with this email already exists.', 'amelia-stay')), 'tooltips' => array('preferredLanguage' => \__('Used for notifications and guest communications, such as booking confirmations and pre-arrival messages.', 'amelia-stay')), 'validation' => array('phoneInvalid' => \__('Enter a valid phone number with country code.', 'amelia-stay'), 'addressTooLong' => \__('Use 255 characters or fewer.', 'amelia-stay'), 'nameTooLong' => \__('Use 100 characters or fewer.', 'amelia-stay'), 'firstNameRequired' => \__('Enter first name.', 'amelia-stay'), 'lastNameRequired' => \__('Enter last name.', 'amelia-stay'), 'emailInvalid' => \__('Enter a valid email address.', 'amelia-stay'), 'emailTaken' => \__('This email is already used by another guest.', 'amelia-stay'), 'countryCodeInvalid' => \__('Select a valid country.', 'amelia-stay'), 'dateOfBirthInvalid' => \__('Enter a valid past date.', 'amelia-stay'), 'genderInvalid' => \__('Select a valid gender.', 'amelia-stay'), 'invalid' => \__('Enter a valid value.', 'amelia-stay')));
    }
    /**
     * Guest booking status labels.
     *
     * @return array<string, string>
     */
    private static function statuses(): array
    {
        return array('pending' => \__('Pending', 'amelia-stay'), 'tentative' => \__('Tentative / on hold', 'amelia-stay'), 'confirmed' => \__('Confirmed', 'amelia-stay'), 'confirmedPaid' => \__('Confirmed · paid', 'amelia-stay'), 'confirmedBalanceDue' => \__('Confirmed · balance due', 'amelia-stay'), 'checkedIn' => \__('Checked-in', 'amelia-stay'), 'checkedOut' => \__('Checked-out', 'amelia-stay'), 'cancelled' => \__('Cancelled', 'amelia-stay'), 'noShow' => \__('No-show', 'amelia-stay'), 'unknown' => \__('Unknown', 'amelia-stay'));
    }
    /**
     * Guest feedback messages.
     *
     * @return array<string, string>
     */
    private static function messages(): array
    {
        return array('deleted' => \__('Guest deleted.', 'amelia-stay'), 'deleteFailed' => \__('Guest could not be deleted.', 'amelia-stay'), 'bulkDeleted' => \__('{count} guests deleted.', 'amelia-stay'), 'bulkDeleteFailed' => \__('{count} guests could not be deleted.', 'amelia-stay'), 'loadFailed' => \__('Guests could not be loaded.', 'amelia-stay'), 'noteSaved' => \__('Guest note updated.', 'amelia-stay'), 'noteSaveFailed' => \__('Guest note could not be updated.', 'amelia-stay'), 'bookingHistoryLoadFailed' => \__('Booking history could not be loaded.', 'amelia-stay'), 'phoneCopied' => \__('Phone copied to clipboard.', 'amelia-stay'), 'emailCopied' => \__('Email copied to clipboard.', 'amelia-stay'), 'copyFailed' => \__('Copy to clipboard failed.', 'amelia-stay'));
    }
}
