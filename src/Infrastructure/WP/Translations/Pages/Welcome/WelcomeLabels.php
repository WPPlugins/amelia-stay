<?php

/**
 * Welcome page translation labels (AI setup and manual setup).
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\WP\Translations\Pages\Welcome;

defined( 'ABSPATH' ) || exit;

/**
 * Provides WordPress-localized labels for the welcome page: the choice between the AI setup and
 * the manual form, the AI chat with its step cards, review and result, and the manual form.
 */
final class WelcomeLabels
{
    /**
     * Get welcome page labels.
     *
     * @return array<string, mixed>
     */
    public static function all(): array
    {
        return array('title' => \__('Welcome', 'amelia-stay'), 'choice' => self::choice(), 'ai' => self::ai(), 'fields' => self::fields(), 'validation' => self::validation(), 'propertyTypes' => self::property_types(), 'policies' => self::policies(), 'penalties' => self::penalties(), 'chargeKinds' => array('tax' => \__('Tax', 'amelia-stay'), 'fee' => \__('Fee', 'amelia-stay')), 'chargeTypes' => self::charge_types(), 'entities' => self::entities(), 'receipt' => self::receipt(), 'paymentsNote' => array('title' => \__('Payments', 'amelia-stay'), 'text' => \__('Guests can pay at the property, by bank transfer or by card with Square. Set these up in Settings › Payments.', 'amelia-stay')), 'manual' => self::manual());
    }
    /**
     * Get the welcome choice labels.
     *
     * @return array<string, string>
     */
    private static function choice(): array
    {
        return array('title' => \__('Let\'s set up your property', 'amelia-stay'), 'subtitle' => \__('Add your property, its accommodations and prices. You can change everything later.', 'amelia-stay'), 'loading' => \__('Checking whether the setup assistant is available', 'amelia-stay'), 'aiTitle' => \__('Set up with AI', 'amelia-stay'), 'aiRecommended' => \__('Recommended', 'amelia-stay'), 'aiDescription' => \__('Describe your property in a few sentences. The assistant sets everything up, you just review it.', 'amelia-stay'), 'aiBenefitRooms' => \__('Accommodation types, accommodations and nightly prices', 'amelia-stay'), 'aiBenefitPolicies' => \__('Cancellation and booking policies', 'amelia-stay'), 'aiBenefitTaxes' => \__('Taxes and fees', 'amelia-stay'), 'aiAction' => \__('Set up with AI', 'amelia-stay'), 'aiUsedUp' => \__('The setup assistant has reached its limit for this site for now. Set up your property with the manual form — you can change everything later.', 'amelia-stay'), 'manualTitle' => \__('Set up manually', 'amelia-stay'), 'manualDescription' => \__('A few short steps: your property, its accommodation types, prices and cancellation policy, then your booking page.', 'amelia-stay'), 'manualAction' => \__('Set up manually', 'amelia-stay'));
    }
    /**
     * Get the AI setup labels.
     *
     * @return array<string, mixed>
     */
    private static function ai(): array
    {
        return array('loading' => \__('Opening the setup assistant', 'amelia-stay'), 'connectFailed' => \__('The setup assistant could not be reached. Try again, or set up your property manually.', 'amelia-stay'), 'continueManually' => \__('Continue manually', 'amelia-stay'), 'startAgain' => \__('Start again', 'amelia-stay'), 'cancel' => \__('Cancel', 'amelia-stay'), 'confirm' => \__('Confirm setup', 'amelia-stay'), 'somethingWrong' => \__('Something went wrong. Please try again.', 'amelia-stay'), 'consent' => self::consent(), 'chat' => self::chat(), 'panel' => self::panel(), 'card' => self::card(), 'review' => self::review(), 'done' => self::done());
    }
    /**
     * Get the AI consent labels.
     *
     * @return array<string, string>
     */
    private static function consent(): array
    {
        return array('title' => \__('Before you start', 'amelia-stay'), 'description' => \__('The setup assistant runs on the Melograno AI service. Nothing has been sent to it yet.', 'amelia-stay'), 'sentTitle' => \__('What is sent after you agree', 'amelia-stay'), 'sentSite' => \__('About this site: its address, title, time zone (your browser\'s if the site has none set) and country, the language of your WordPress admin, whether it is a live or a test site, and whether it already has a property.', 'amelia-stay'), 'sentPlugin' => \__('About the plugin: its version, whether Amelia Stay Pro is active, a random ID for this site, and which terms you accepted and when.', 'amelia-stay'), 'sentSetup' => \__('What you, or other people who can change the plugin\'s settings, enter here: messages and the property, accommodations, prices, policies and taxes in the setup.', 'amelia-stay'), 'sentResult' => \__('The result: when the setup was created, how many items it created and any errors.', 'amelia-stay'), 'notSentTitle' => \__('What is never sent', 'amelia-stay'), 'notSent' => \__('Names and email addresses of WordPress accounts, and guests, bookings, payments and passwords stored on this site.', 'amelia-stay'), 'whereTitle' => \__('Where it is processed', 'amelia-stay'), 'where' => \__('On the Melograno AI service, hosted on Cloudflare, outside this site.', 'amelia-stay'), 'privacyPolicy' => \__('Privacy policy', 'amelia-stay'), 'terms' => \__('Terms of service', 'amelia-stay'), 'agree' => \__('I agree, continue', 'amelia-stay'), 'decline' => \__('Set up manually instead', 'amelia-stay'), 'notEligible' => \__('This site cannot be connected to the setup assistant (for example, it has a local or private address). Set up your property manually.', 'amelia-stay'));
    }
    /**
     * Get the AI chat labels.
     *
     * @return array<string, string|array<string, string>>
     */
    private static function chat(): array
    {
        return array('title' => \__('Setup assistant', 'amelia-stay'), 'subtitle' => \__('Write the way you would to a colleague, in any language.', 'amelia-stay'), 'introTitle' => \__('How it works', 'amelia-stay'), 'introDescribe' => \__('Describe your place', 'amelia-stay'), 'introDescribeText' => \__('The kind of property, its name and address, the accommodations you rent.', 'amelia-stay'), 'introCheck' => \__('Check each part', 'amelia-stay'), 'introCheckText' => \__('Your setup on the right is what gets created. Edit any part there, or just tell me here.', 'amelia-stay'), 'introCreate' => \__('Create it', 'amelia-stay'), 'introCreateText' => \__('Nothing is saved until you confirm. Payments are set up afterwards.', 'amelia-stay'), 'privacy' => \__('Guests, bookings and payments stored on this site are not sent to the assistant.', 'amelia-stay'), 'welcomeBack' => \__('Welcome back — you were at {step}.', 'amelia-stay'), 'thinking' => \__('Thinking', 'amelia-stay'), 'stillWorking' => \__('Still working on it', 'amelia-stay'), 'savingEdits' => \__('Saving your changes…', 'amelia-stay'), 'describePlaceholder' => \__('Describe your property — any kind, any language', 'amelia-stay'), 'messagePlaceholder' => \__('Type a message', 'amelia-stay'), 'placeholders' => array('property' => \__('Say ok, or tell me what to change about the property', 'amelia-stay'), 'room_types' => \__('Say ok, or change the accommodation types', 'amelia-stay'), 'prices' => \__('Say ok, or give your prices', 'amelia-stay'), 'policies' => \__('Say ok, or describe your cancellation policy', 'amelia-stay'), 'taxes' => \__('Say ok, or tell me your taxes and fees', 'amelia-stay'), 'review' => \__('Tell me if anything should change', 'amelia-stay')), 'send' => \__('Send', 'amelia-stay'), 'needsWords' => \__('Write at least one letter or number. A message of only emoji or punctuation cannot be sent.', 'amelia-stay'), 'characterCount' => \__('{count} / {max} characters', 'amelia-stay'), 'characterLimit' => \__('{count} / {max} characters: the limit. Anything longer was cut here; send the rest in another message.', 'amelia-stay'), 'tryAgain' => \__('Try again', 'amelia-stay'), 'reload' => \__('Reload page', 'amelia-stay'), 'loggedOut' => \__('You were logged out. Reload the page and log in again.', 'amelia-stay'), 'staleAction' => \__('This setup was changed in another tab or window, so your last action was not applied. The chat now shows the latest version.', 'amelia-stay'), 'sessionReplaced' => \__('A new setup was started in another tab or window. You are now in that one; your last action was not applied.', 'amelia-stay'), 'sessionClosed' => \__('This setup was finished in another tab or window. Reload the page to see it.', 'amelia-stay'), 'sessionExpired' => \__('This setup expired. Start again, or set up your property manually.', 'amelia-stay'), 'unavailable' => \__('The assistant is unavailable right now — your draft is saved. You can keep editing the cards.', 'amelia-stay'), 'unavailableLater' => \__('The assistant has reached its limit for now — your draft is saved. Messages come back later; the cards still work.', 'amelia-stay'), 'unavailableClosed' => \__('The assistant is not available for this site — your draft is saved. Finish with the cards or continue manually.', 'amelia-stay'), 'toSetup' => \__('See your setup', 'amelia-stay'));
    }
    /**
     * Get the AI setup panel labels.
     *
     * @return array<string, string>
     */
    private static function panel(): array
    {
        return array('title' => \__('Your setup', 'amelia-stay'), 'draft' => \__('Draft', 'amelia-stay'), 'confirmedBadge' => \__('Confirmed', 'amelia-stay'), 'partsConfirmed' => \__('{confirmed} of {total} parts confirmed', 'amelia-stay'), 'partsSkipped' => \__('skipped: {count}', 'amelia-stay'), 'partsEditable' => \__('confirmed parts can still be edited', 'amelia-stay'), 'suggested' => \__('Suggested', 'amelia-stay'), 'notYet' => \__('Not yet', 'amelia-stay'), 'startOver' => \__('Start over', 'amelia-stay'), 'startOverConfirm' => \__('Start a new setup? This draft will be replaced.', 'amelia-stay'), 'confirmHintParts' => \__('Steps left before you can confirm: {count}', 'amelia-stay'), 'confirmHintReview' => \__('Fix the items marked in the review to confirm.', 'amelia-stay'), 'waitingHint' => \__('Opens when the setup reaches this step.', 'amelia-stay'));
    }
    /**
     * Get the AI step card labels.
     *
     * @return array<string, string>
     */
    private static function card(): array
    {
        return array('looksGood' => \__('Looks good, continue', 'amelia-stay'), 'doneEditing' => \__('Done editing', 'amelia-stay'), 'toContinue' => \__('To continue:', 'amelia-stay'), 'unsaved' => \__('Some edits are not saved yet — complete or remove them.', 'amelia-stay'), 'notSaved' => \__('Your last change here was not saved. Please make it again.', 'amelia-stay'), 'startingPoints' => \__('Starting points, not market data — change what does not fit.', 'amelia-stay'), 'typeChangeWarning' => \__('A different property type puts its own starting accommodations, prices and taxes in place of the suggestions you have not touched. Anything you changed or confirmed is kept.', 'amelia-stay'), 'typeChangeConfirm' => \__('Change type', 'amelia-stay'), 'baseGuestsHint' => \__('How many guests the nightly price covers.', 'amelia-stay'), 'addBed' => \__('Add bed', 'amelia-stay'), 'removeBed' => \__('Remove bed', 'amelia-stay'), 'addRoomType' => \__('Add accommodation type', 'amelia-stay'), 'removeRoomType' => \__('Remove {name}', 'amelia-stay'), 'add' => \__('Add', 'amelia-stay'), 'removeAmenity' => \__('Remove {name}', 'amelia-stay'), 'auto' => \__('Auto', 'amelia-stay'), 'unitStartHint' => \__('Leave empty to continue numbering after the accommodation types before this one.', 'amelia-stay'), 'unitsAuto' => \__('Accommodations are numbered automatically.', 'amelia-stay'), 'unitsRange' => \__('{first} to {last}', 'amelia-stay'), 'pricePerNight' => \__('{name} — price per night ({currency})', 'amelia-stay'), 'weekendUplift' => \__('Charge more on Friday and Saturday nights', 'amelia-stay'), 'nonRefundable' => \__('Add a non-refundable rate', 'amelia-stay'), 'nonRefundableHint' => \__('A cheaper rate that guests pay in full and cannot cancel.', 'amelia-stay'), 'noTaxes' => \__('No taxes or fees. Add one, or skip this step.', 'amelia-stay'), 'inclusive' => \__('Already included in the price', 'amelia-stay'), 'removeTax' => \__('Remove {name}', 'amelia-stay'), 'addTax' => \__('Add tax or fee', 'amelia-stay'));
    }
    /**
     * Get the AI review labels.
     *
     * @return array<string, string>
     */
    private static function review(): array
    {
        return array('title' => \__('Review your setup', 'amelia-stay'), 'loading' => \__('Preparing the review', 'amelia-stay'), 'edit' => \__('Edit', 'amelia-stay'), 'senderNameHint' => \__('Shown as the sender of guest emails. Leave empty to use the property name.', 'amelia-stay'), 'notifyEmailHint' => \__('Where new booking notifications go. Leave empty to use the WordPress admin email.', 'amelia-stay'), 'readyTitle' => \__('Everything is ready', 'amelia-stay'), 'readyText' => \__('Confirm the setup to continue. Nothing is created on your site until the next step.', 'amelia-stay'), 'optionalTitle' => \__('Optional', 'amelia-stay'), 'optionalHint' => \__('Leave empty to use the defaults.', 'amelia-stay'), 'editStep' => \__('Edit {step}', 'amelia-stay'));
    }
    /**
     * Get the AI confirmation and apply labels.
     *
     * @return array<string, string|array<string, string>>
     */
    private static function done(): array
    {
        return array('title' => \__('Setup confirmed', 'amelia-stay'), 'description' => \__('Ready to create your property. This is what will be created:', 'amelia-stay'), 'apply' => \__('Create my property', 'amelia-stay'), 'applying' => \__('Creating your property…', 'amelia-stay'), 'openDashboard' => \__('Open dashboard', 'amelia-stay'), 'confirmAgain' => \__('Confirm again', 'amelia-stay'), 'changeSomething' => \__('Change something', 'amelia-stay'), 'alreadyApplied' => \__('This site is already set up. Make further changes from the dashboard.', 'amelia-stay'), 'expired' => \__('This confirmation expired. Confirm it again to create your property.', 'amelia-stay'), 'invalid' => \__('This confirmed setup is no longer valid. Confirm it again to create your property.', 'amelia-stay'), 'planChanged' => \__('The active plugins of this site changed after the setup was confirmed. Start over to set it up again, or continue manually.', 'amelia-stay'), 'applyInProgress' => \__('Another setup is still running. Please wait a moment and try again.', 'amelia-stay'));
    }
    /**
     * Get the form field labels shared by the AI cards and the manual form.
     *
     * @return array<string, string>
     */
    private static function fields(): array
    {
        return array('propertyName' => \__('Property name', 'amelia-stay'), 'propertyType' => \__('Property type', 'amelia-stay'), 'address' => \__('Street address', 'amelia-stay'), 'city' => \__('City', 'amelia-stay'), 'country' => \__('Country', 'amelia-stay'), 'timezone' => \__('Time zone', 'amelia-stay'), 'currency' => \__('Currency', 'amelia-stay'), 'checkIn' => \__('Check-in from', 'amelia-stay'), 'checkOut' => \__('Check-out until', 'amelia-stay'), 'roomTypeName' => \__('Accommodation type name', 'amelia-stay'), 'maxGuests' => \__('Max guests', 'amelia-stay'), 'baseGuests' => \__('Guests in the price', 'amelia-stay'), 'maxAdults' => \__('Max adults', 'amelia-stay'), 'maxChildren' => \__('Max children', 'amelia-stay'), 'beds' => \__('Beds', 'amelia-stay'), 'bedType' => \__('Bed type', 'amelia-stay'), 'bedCount' => \__('Number of beds', 'amelia-stay'), 'sizeSqm' => \__('Size (m²)', 'amelia-stay'), 'amenities' => \__('Amenities', 'amelia-stay'), 'customAmenity' => \__('Other amenity', 'amelia-stay'), 'units' => \__('Number of accommodations', 'amelia-stay'), 'unitPrefix' => \__('Prefix', 'amelia-stay'), 'unitStart' => \__('Start from', 'amelia-stay'), 'ratePlanName' => \__('Rate plan name', 'amelia-stay'), 'weekendUpliftPercent' => \__('Weekend increase (%)', 'amelia-stay'), 'minNights' => \__('Minimum stay', 'amelia-stay'), 'discountPercent' => \__('Non-refundable discount (%)', 'amelia-stay'), 'freeUntilDays' => \__('Free cancellation until (days before check-in)', 'amelia-stay'), 'penalty' => \__('After the free period, charge', 'amelia-stay'), 'taxName' => \__('Name', 'amelia-stay'), 'chargeKind' => \__('Kind', 'amelia-stay'), 'chargeType' => \__('Charged as', 'amelia-stay'), 'ratePercent' => \__('Rate (%)', 'amelia-stay'), 'amount' => \__('Amount ({currency})', 'amelia-stay'), 'senderName' => \__('Email sender name', 'amelia-stay'), 'notifyEmail' => \__('Booking notification email', 'amelia-stay'), 'cancellationPolicy' => \__('Cancellation policy', 'amelia-stay'));
    }
    /**
     * Get the validation messages.
     *
     * @return array<string, string>
     */
    private static function validation(): array
    {
        return array('required' => \__('Required', 'amelia-stay'), 'tooLong' => \__('At most {max} characters', 'amelia-stay'), 'range' => \__('Enter a whole number from {min} to {max}', 'amelia-stay'), 'units' => \__('Enter a whole number from {min} to {max}. You can add more accommodations later in Property.', 'amelia-stay'), 'baseOverMax' => \__('At most {max}, the guests this accommodation holds', 'amelia-stay'), 'email' => \__('Enter a valid email address', 'amelia-stay'), 'duplicateName' => \__('Another accommodation type has this name', 'amelia-stay'), 'occupancy' => \__('Check the guests: adults and children must fit the maximum, and the guests in the price must be between 1 and the maximum.', 'amelia-stay'), 'bedsRequired' => \__('Add at least one bed.', 'amelia-stay'), 'priceAboveZero' => \__('Enter a price above 0', 'amelia-stay'), 'amountDecimals' => \__('Use at most two decimals and no thousands separator, for example 1000 or 1000.50', 'amelia-stay'), 'priceInvalid' => \__('Enter the price in digits, with a dot or comma for decimals', 'amelia-stay'), 'valueAboveZero' => \__('Enter a value above 0', 'amelia-stay'), 'valueInvalid' => \__('Enter a number; a rate is at most 100', 'amelia-stay'));
    }
    /**
     * Get the property type labels (`PropertyType`).
     *
     * @return array<string, string>
     */
    private static function property_types(): array
    {
        return array('hotel' => \__('Hotel', 'amelia-stay'), 'bnb' => \__('Bed and breakfast', 'amelia-stay'), 'vacation_rental' => \__('Vacation rental', 'amelia-stay'), 'hostel' => \__('Hostel', 'amelia-stay'), 'resort' => \__('Resort', 'amelia-stay'));
    }
    /**
     * Get the cancellation preset labels.
     *
     * @return array<string, array<string, string>>
     */
    private static function policies(): array
    {
        return array('free_until' => array('title' => \__('Free cancellation', 'amelia-stay'), 'description' => \__('Free until the chosen number of days before check-in; after that, the full stay or only the first night is charged.', 'amelia-stay')), 'moderate' => array('title' => \__('Moderate', 'amelia-stay'), 'description' => \__('Free until 30 days before check-in, 30% of the stay until 14 days before, the full stay after that.', 'amelia-stay')), 'non_refundable' => array('title' => \__('Non-refundable', 'amelia-stay'), 'description' => \__('Guests pay the full stay whenever they cancel.', 'amelia-stay')));
    }
    /**
     * Get the labels of what "free until" charges after the free period.
     *
     * @return array<string, string>
     */
    private static function penalties(): array
    {
        return array('full_stay' => \__('The full stay', 'amelia-stay'), 'first_night' => \__('The first night only', 'amelia-stay'));
    }
    /**
     * Get the charge type labels (`ChargeType`).
     *
     * @return array<string, string>
     */
    private static function charge_types(): array
    {
        return array('percentage_of_accommodation' => \__('Percentage of the stay', 'amelia-stay'), 'flat_per_person' => \__('Per guest, once', 'amelia-stay'), 'flat_per_person_per_night' => \__('Per guest per night', 'amelia-stay'), 'flat_per_booking' => \__('Per booking', 'amelia-stay'), 'flat_per_accommodation_night' => \__('Per accommodation per night', 'amelia-stay'), 'flat_per_accommodation' => \__('Per accommodation, once', 'amelia-stay'));
    }
    /**
     * Get the labels of what a setup creates (apply plan entities and receipt counts).
     *
     * @return array<string, string>
     */
    private static function entities(): array
    {
        return array('property' => \__('Property', 'amelia-stay'), 'accommodation_type' => \__('Accommodation types', 'amelia-stay'), 'accommodation' => \__('Accommodations', 'amelia-stay'), 'accommodations' => \__('Accommodations', 'amelia-stay'), 'rate_plan' => \__('Rate plans', 'amelia-stay'), 'restrictions' => \__('Availability rules', 'amelia-stay'), 'cancellation_policy' => \__('Booking policies', 'amelia-stay'), 'charge_rule' => \__('Taxes and fees', 'amelia-stay'), 'settings' => \__('Settings', 'amelia-stay'));
    }
    /**
     * Get the setup result labels.
     *
     * @return array<string, mixed>
     */
    private static function receipt(): array
    {
        return array(
            'applied' => array('title' => \__('Your property is ready', 'amelia-stay'), 'description' => \__('Everything in your setup was created. Check the calendar and the prices next.', 'amelia-stay')),
            'skipped' => array('title' => \__('Your property is ready', 'amelia-stay'), 'description' => \__('The items below were not created. Everything else in your setup was.', 'amelia-stay')),
            'partial' => array('title' => \__('Your property is partly set up', 'amelia-stay'), 'description' => \__('Some items could not be created. Add them from the related pages.', 'amelia-stay')),
            'failed' => array('title' => \__('Nothing was created', 'amelia-stay'), 'description' => \__('The setup could not be applied. Try again or set up your property manually.', 'amelia-stay')),
            'created' => \__('Created', 'amelia-stay'),
            'updated' => \__('Updated', 'amelia-stay'),
            'errors' => \__('Not created', 'amelia-stay'),
            /* translators: {fields}: comma separated names of settings, e.g. "quiet hours". */
            'notApplied' => \__('Not used on this site: {fields}', 'amelia-stay'),
            'notSupported' => \__('This item is not supported on this site', 'amelia-stay'),
            'payments' => \__('Payments are set up separately, in Settings. Until then, guests pay at the property.', 'amelia-stay'),
            'openCalendar' => \__('Open calendar', 'amelia-stay'),
            'openPricing' => \__('Review prices', 'amelia-stay'),
        );
    }
    /**
     * Get the manual setup labels.
     *
     * @return array<string, mixed>
     */
    private static function manual(): array
    {
        return array('stepOf' => \__('Step {current} of {total}', 'amelia-stay'), 'steps' => self::manual_steps(), 'sections' => array('roomType' => \__('Accommodation type', 'amelia-stay'), 'roomTypeNumbered' => \__('Accommodation type {number}', 'amelia-stay')), 'fields' => array('addressOptional' => \__('Address (optional)', 'amelia-stay'), 'notifyEmailHint' => \__('New bookings are announced here. Your site\'s admin email unless you change it.', 'amelia-stay')), 'setUp' => array('title' => \__('Set up my property', 'amelia-stay'), 'description' => \__('Your property, its accommodations, prices and cancellation policy, in five short steps.', 'amelia-stay'), 'action' => \__('Start', 'amelia-stay')), 'demo' => array('title' => \__('Explore with demo data', 'amelia-stay'), 'description' => \__('A sample hotel with rooms, prices and bookings, to look around first. Remove it in one click when you are ready.', 'amelia-stay'), 'action' => \__('Explore', 'amelia-stay'), 'failed' => \__('The demo data could not be created. Please try again.', 'amelia-stay')), 'defaultRoomType' => \__('Standard room', 'amelia-stay'), 'defaultWholeProperty' => \__('Whole property', 'amelia-stay'), 'unnamedRoomType' => \__('Unnamed accommodation type', 'amelia-stay'), 'unitsHint' => \__('How many accommodations of this type you rent out.', 'amelia-stay'), 'baseGuestsShort' => \__('Price for', 'amelia-stay'), 'baseGuestsHint' => \__('The price per night is for this many guests.', 'amelia-stay'), 'basePrice' => \__('Price per night ({currency})', 'amelia-stay'), 'priceFor' => \__('For 1 guest per night | For {count} guests per night', 'amelia-stay'), 'priceOf' => \__('Price per night for {name}', 'amelia-stay'), 'pricesHint' => \__('One base price per accommodation type. Seasonal and weekend prices come later, in Pricing.', 'amelia-stay'), 'addRoomType' => \__('Add accommodation type', 'amelia-stay'), 'removeRoomType' => \__('Remove accommodation type {number}', 'amelia-stay'), 'maxRoomTypes' => \__('You can add up to {max} accommodation types here, and more later.', 'amelia-stay'), 'policy' => self::manual_policies(), 'back' => \__('Back', 'amelia-stay'), 'continue' => \__('Continue', 'amelia-stay'), 'page' => array(
            /* translators: {name} is the property's name; {roomTypes} and {units} are the counts below, e.g. "2 accommodation types", "9 accommodations". */
            'created' => \__('{name} is set up: {roomTypes} with {units}, their prices and a cancellation policy.', 'amelia-stay'),
            'roomTypes' => \__('1 accommodation type | {count} accommodation types', 'amelia-stay'),
            'units' => \__('1 accommodation | {count} accommodations', 'amelia-stay'),
            'pageTitle' => \__('Book your stay', 'amelia-stay'),
            'draft' => \__('Draft', 'amelia-stay'),
            'published' => \__('Published', 'amelia-stay'),
            'hint' => \__('A page with the booking form. Rename it or move it later from Pages.', 'amelia-stay'),
            'preview' => \__('Preview', 'amelia-stay'),
            'retry' => \__('Try again', 'amelia-stay'),
            'publish' => \__('Publish', 'amelia-stay'),
            'loading' => \__('Creating the booking page', 'amelia-stay'),
            'roomsTitle' => \__('On the booking form', 'amelia-stay'),
            'finish' => \__('Finish and open the dashboard', 'amelia-stay'),
            'failed' => \__('The booking page could not be created. Try again, or add the [ameliastay_booking] shortcode to a page yourself.', 'amelia-stay'),
        ), 'submit' => \__('Create my property', 'amelia-stay'), 'draftRestored' => \__('We kept what you entered earlier.', 'amelia-stay'), 'draftFromAi' => \__('We filled in what you gave the setup assistant: your property, accommodation types and prices. Check it and add what is missing. Other details, such as check-in times, amenities, fees and taxes, can be added later in the settings.', 'amelia-stay'), 'startEmpty' => \__('Start with an empty form', 'amelia-stay'));
    }
    /**
     * Get the manual wizard's steps: each one's name (the indicator), title and subtitle.
     *
     * @return array<string, array<string, string>>
     */
    private static function manual_steps(): array
    {
        return array('welcome' => array('name' => \__('Welcome', 'amelia-stay'), 'title' => \__('Welcome to Amelia Stay', 'amelia-stay'), 'subtitle' => \__('Set up your own property, or look around with sample data first.', 'amelia-stay')), 'property' => array('name' => \__('Property', 'amelia-stay'), 'title' => \__('Your property', 'amelia-stay'), 'subtitle' => \__('What you rent out and where. We filled in what your site already knows.', 'amelia-stay')), 'rooms' => array('name' => \__('Accommodations', 'amelia-stay'), 'title' => \__('Accommodation types', 'amelia-stay'), 'subtitle' => \__('The accommodation types guests can book, and how many of each you have.', 'amelia-stay')), 'prices' => array('name' => \__('Prices', 'amelia-stay'), 'title' => \__('Base prices', 'amelia-stay'), 'subtitle' => \__('One price per night for each accommodation type. You can refine them later.', 'amelia-stay')), 'policy' => array('name' => \__('Policy', 'amelia-stay'), 'title' => \__('Cancellation policy', 'amelia-stay'), 'subtitle' => \__('What guests may cancel for free. Flexible applies unless you pick another.', 'amelia-stay')), 'page' => array('name' => \__('Booking page', 'amelia-stay'), 'title' => \__('Your booking page', 'amelia-stay'), 'subtitle' => \__('Preview the page guests will book on, then publish it when it looks right.', 'amelia-stay')));
    }
    /**
     * Get the manual wizard's cancellation presets: title, description and what guests read.
     *
     * @return array<string, mixed>
     */
    private static function manual_policies(): array
    {
        return array('default' => \__('Default', 'amelia-stay'), 'fromAssistant' => \__('The setup assistant\'s cancellation terms are shown as the closest preset. Check that it is the policy you want before you continue.', 'amelia-stay'), 'previewTitle' => \__('What your guests see', 'amelia-stay'), 'hint' => \__('You can change the rules, or add more policies, later in Pricing.', 'amelia-stay'), 'flexible' => array('title' => \__('Flexible', 'amelia-stay'), 'description' => \__('Free cancellation at any time before check-in.', 'amelia-stay'), 'guestText' => \__('Cancel for free at any time before your arrival.', 'amelia-stay')), 'moderate' => array('title' => \__('Moderate', 'amelia-stay'), 'description' => \__('Free until 14 days before check-in, 50% of the stay until 7 days before, the full stay after that.', 'amelia-stay'), 'guestText' => \__('Cancel for free until 14 days before your arrival. Between 14 and 7 days before, 50% of the stay is charged. After that, the full stay is charged.', 'amelia-stay')), 'strict' => array('title' => \__('Strict', 'amelia-stay'), 'description' => \__('50% of the stay until 30 days before check-in, the full stay after that.', 'amelia-stay'), 'guestText' => \__('Cancellations up to 30 days before your arrival are charged 50% of the stay. After that, the full stay is charged.', 'amelia-stay')));
    }
}
