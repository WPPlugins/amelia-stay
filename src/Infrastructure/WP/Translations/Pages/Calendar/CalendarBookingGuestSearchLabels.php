<?php

/**
 * Booking dialog guest search translations.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\WP\Translations\Pages\Calendar;

defined( 'ABSPATH' ) || exit;

/** Labels for finding an existing guest in the New booking dialog. */
final class CalendarBookingGuestSearchLabels
{
    /**
     * Return translated guest search labels.
     *
     * @return array<string, string>
     */
    public static function all(): array
    {
        return array('label' => \__('Guest', 'amelia-stay'), 'placeholder' => \__('Search guests by name, email or phone', 'amelia-stay'), 'minCharacters' => \__('Type at least 2 characters', 'amelia-stay'), 'loading' => \__('Searching guests…', 'amelia-stay'), 'noResults' => \__('No guests match “{query}”', 'amelia-stay'), 'searchFailed' => \__('Guest search is unavailable. You can still enter the guest below.', 'amelia-stay'), 'addNew' => \__('Add “{query}” as new guest', 'amelia-stay'), 'stays' => \__('No stays | 1 stay | {count} stays', 'amelia-stay'), 'existingGuest' => \__('Existing guest', 'amelia-stay'), 'linkedDetails' => \__('{stays} · Guest #{id}', 'amelia-stay'), 'unlink' => \__('Unlink', 'amelia-stay'), 'profileUpdateHint' => \__('Changes will be saved to {name}’s guest profile.', 'amelia-stay'), 'matchTitle' => \__('{name} is already a guest · {stays}', 'amelia-stay'), 'emailMatch' => \__('Same email. This booking will be linked to the existing profile.', 'amelia-stay'), 'phoneMatch' => \__('Same phone', 'amelia-stay'), 'lastStay' => \__('Last stay {date}', 'amelia-stay'), 'useGuest' => \__('Use this guest', 'amelia-stay'), 'emailConflictTitle' => \__('This email belongs to {name}.', 'amelia-stay'), 'emailConflictMessage' => \__('You entered {enteredName}. By default, this booking uses {name} and keeps the guest profile unchanged.', 'amelia-stay'), 'updateGuestName' => \__('Update guest name', 'amelia-stay'), 'keepExistingName' => \__('Keep existing name', 'amelia-stay'), 'createExistingGuest' => \__('Create with existing guest', 'amelia-stay'), 'createUpdateName' => \__('Create & update guest name', 'amelia-stay'), 'holdExistingGuest' => \__('Create hold with existing guest', 'amelia-stay'), 'holdUpdateName' => \__('Create hold & update guest name', 'amelia-stay'), 'checkingEmail' => \__('Checking guest details…', 'amelia-stay'), 'contactCheckFailed' => \__('The email could not be checked. Try again before creating the booking.', 'amelia-stay'), 'retryContactCheck' => \__('Try again', 'amelia-stay'), 'nameChangedTitle' => \__('Guest name will be updated', 'amelia-stay'), 'nameChangedMessage' => \__('Creating this booking changes {name} to {enteredName}. This updates the shared guest profile and the name shown on previous bookings.', 'amelia-stay'), 'addAsNewGuest' => \__('Add as new guest', 'amelia-stay'));
    }
}
