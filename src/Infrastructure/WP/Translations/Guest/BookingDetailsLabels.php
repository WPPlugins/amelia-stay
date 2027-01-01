<?php

/**
 * Guest details and booking summary labels.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Translations\Guest;

defined( 'ABSPATH' ) || exit;

/** Text used by the details step. */
final class BookingDetailsLabels
{
    /**
     * Details labels.
     *
     * @return array<string, string>
     */
    public static function all(): array
    {
        return \array_merge(self::fields(), self::summary(), self::validation());
    }
    /**
     * Fields labels.
     *
     * @return array<string, string>
     */
    private static function fields(): array
    {
        return array(
            'roomJustBooked' => \__('This room was just booked for your dates. Choose another room.', 'amelia-stay'),
            /* translators: Guest-facing notice for a temporary inventory hold. */
            'roomJustHeld' => \__('This room is on hold for another booking in progress for your dates. Choose another room, or check again shortly in case it becomes available.', 'amelia-stay'),
            'completeBooking' => \__('Complete your booking', 'amelia-stay'),
            'yourDetails' => \__('Your details', 'amelia-stay'),
            'noAccountIntro' => \__('No account needed. We only use these to manage your stay.', 'amelia-stay'),
            'firstName' => \__('First name', 'amelia-stay'),
            'lastName' => \__('Last name', 'amelia-stay'),
            'email' => \__('Email', 'amelia-stay'),
            'phone' => \__('Phone', 'amelia-stay'),
            'emailHelp' => \__('Your confirmation is sent here.', 'amelia-stay'),
            'idDocumentType' => \__('ID document type', 'amelia-stay'),
            'idDocumentNumber' => \__('ID document number', 'amelia-stay'),
            'idDocumentCountry' => \__('Issuing country', 'amelia-stay'),
            'idDocumentOptional' => \__('(optional)', 'amelia-stay'),
            'nationalId' => \__('National ID card', 'amelia-stay'),
            'passport' => \__('Passport', 'amelia-stay'),
            'other' => \__('Other', 'amelia-stay'),
            'idDocumentHelp' => \__('The property needs it to register your stay.', 'amelia-stay'),
            'errorDocumentType' => \__('Select your ID document type.', 'amelia-stay'),
            'errorDocumentNumber' => \__('Enter your ID document number.', 'amelia-stay'),
            'errorDocumentCountry' => \__('Select the issuing country.', 'amelia-stay'),
            'errorDocumentLength' => \__('Use 40 characters or fewer.', 'amelia-stay'),
            'phoneHelp' => \__('The host may call you about your arrival.', 'amelia-stay'),
            'countryCode' => \__('Country code', 'amelia-stay'),
            'message' => \__('Message to the host (optional)', 'amelia-stay'),
            'messagePlaceholder' => \__('Anything the host should know, e.g. your arrival time or a baby cot', 'amelia-stay'),
            'checkInAndCancellation' => \__('Check-in and cancellation', 'amelia-stay'),
            'cancellationPolicyLead' => \__('Cancellation policy.', 'amelia-stay'),
            'noAccountNote' => \__('No account needed.', 'amelia-stay'),
            'yourBooking' => \__('Your booking', 'amelia-stay'),
            'changeRate' => \__('Change rate', 'amelia-stay'),
        );
    }
    /**
     * Summary labels.
     *
     * @return array<string, string>
     */
    private static function summary(): array
    {
        return array(
            'rowNights' => \__('Nights', 'amelia-stay'),
            'rowGuests' => \__('Guests', 'amelia-stay'),
            'rowTotal' => \__('Total', 'amelia-stay'),
            /* translators: {time}: formatted booking values. */
            'checkInFrom' => \__('from {time}', 'amelia-stay'),
            /* translators: {time}: formatted booking values. */
            'checkOutUntil' => \__('until {time}', 'amelia-stay'),
            /* translators: {nights}, {amount}: formatted booking values. */
            'nightsTimesAverage' => \__('{nights} × {amount}', 'amelia-stay'),
            /* translators: {range}, {nights}, {guests}: formatted booking values. */
            'stickySubline' => \__('{range} · {nights} · {guests}', 'amelia-stay'),
            'showSummary' => \__('Details', 'amelia-stay'),
            'errorFixFields' => \__('Check the highlighted fields.', 'amelia-stay'),
        );
    }
    /**
     * Validation labels.
     *
     * @return array<string, string>
     */
    private static function validation(): array
    {
        return array(
            'errorFirstNameRequired' => \__('Enter your first name.', 'amelia-stay'),
            'errorLastNameRequired' => \__('Enter your last name.', 'amelia-stay'),
            'errorNameTooLong' => \__('Use at most 100 characters.', 'amelia-stay'),
            'errorEmailRequired' => \__('Enter your email address.', 'amelia-stay'),
            'errorEmailInvalid' => \__('Enter a valid email address, e.g. name@example.com.', 'amelia-stay'),
            'errorPhoneRequired' => \__('Enter your phone number.', 'amelia-stay'),
            /* translators: {example}: formatted booking values. */
            'errorPhoneInvalid' => \__('Enter a valid phone number, e.g. {example}.', 'amelia-stay'),
            'errorPhoneInvalidPlain' => \__('Enter a valid phone number with the area code.', 'amelia-stay'),
            'errorFieldGeneric' => \__('Check this field.', 'amelia-stay'),
            /* translators: {date}: formatted booking values. */
            'noAccountFreeCancel' => \__('No account needed. You can cancel for free until {date}.', 'amelia-stay'),
        );
    }
}
