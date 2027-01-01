<?php

/**
 * Booking pricing alert labels.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\WP\Translations\Pages\Calendar;

defined( 'ABSPATH' ) || exit;

/**
 * Labels for booking availability and pricing validation.
 */
final class CalendarBookingPricingAlertLabels
{
    /**
     * Get live booking price preview alert labels.
     *
     * @return array<string, string>
     */
    public static function all(): array
    {
        return array('externalBlockDescription' => \__('This accommodation is blocked on these dates. Choose another accommodation or change the dates.', 'amelia-stay'), 'roomUnavailableStayDescription' => \__('The selected accommodation overlaps another booking during this stay. Choose another accommodation or change the dates.', 'amelia-stay'), 'outOfOrderStayDescription' => \__('The selected accommodation is out of order during this stay. Choose another accommodation or change the dates.', 'amelia-stay'), 'bufferConflictStayDescription' => \__('Preparation or turnover nights overlap another booking. Change the stay dates or accommodation.', 'amelia-stay'), 'roomUnavailableTitle' => \__('Accommodation unavailable', 'amelia-stay'), 'roomUnavailableDescription' => \__('The selected accommodation overlaps another booking on {date}.', 'amelia-stay'), 'minimumStayTitle' => \__('Minimum stay is 1 night | Minimum stay is {count} nights', 'amelia-stay'), 'minimumStayDescription' => \__('The selected stay is 1 night. Choose a later check-out date. | The selected stay is {count} nights. Choose a later check-out date.', 'amelia-stay'), 'maximumStayTitle' => \__('Maximum stay is 1 night | Maximum stay is {count} nights', 'amelia-stay'), 'maximumStayDescription' => \__('The selected stay is 1 night. Choose an earlier check-out date. | The selected stay is {count} nights. Choose an earlier check-out date.', 'amelia-stay'), 'checkInUnavailableTitle' => \__('Check-in is unavailable', 'amelia-stay'), 'checkInUnavailableDescription' => \__('Check-in is closed on {date}. Choose a different check-in date.', 'amelia-stay'), 'checkOutUnavailableTitle' => \__('Check-out is unavailable', 'amelia-stay'), 'checkOutUnavailableDescription' => \__('Check-out is closed on {date}. Choose a different check-out date.', 'amelia-stay'), 'ratePlanUnavailableTitle' => \__('Rate plan unavailable', 'amelia-stay'), 'ratePlanClosedDescription' => \__('The selected rate plan is closed on {date}. Choose another rate plan or stay date.', 'amelia-stay'), 'ratePlanInvalidDescription' => \__('The selected rate plan is not valid for this stay. Choose another rate plan.', 'amelia-stay'), 'advanceNoticeTitle' => \__('Not enough advance notice', 'amelia-stay'), 'advanceNoticeDescription' => \__('This rate must be booked at least {hours} hours before check-in. Choose a later check-in date or another rate plan.', 'amelia-stay'), 'missingRateTitle' => \__('Nightly rate unavailable', 'amelia-stay'), 'missingRateDescription' => \__('A nightly rate is missing for {date}. Add a rate or change the stay dates.', 'amelia-stay'), 'inventoryUnavailableTitle' => \__('No accommodation available', 'amelia-stay'), 'inventoryUnavailableDescription' => \__('No accommodation is available for {date}, including preparation and turnover nights. Change the stay dates or accommodation type.', 'amelia-stay'), 'bufferConflictTitle' => \__('Turnover conflict', 'amelia-stay'), 'bufferConflictDescription' => \__('Preparation or turnover nights overlap another booking on {date}. Change the stay dates or accommodation.', 'amelia-stay'), 'outOfOrderTitle' => \__('Accommodation is out of order', 'amelia-stay'), 'outOfOrderDescription' => \__('The selected accommodation is unavailable on {date}. Choose another accommodation or change the stay dates.', 'amelia-stay'), 'occupancyTitle' => \__('Guest capacity exceeded', 'amelia-stay'), 'occupancyDescription' => \__('The selected accommodation cannot host this number of guests. Reduce the guest count or choose another accommodation type.', 'amelia-stay'), 'invalidDatesTitle' => \__('Invalid stay dates', 'amelia-stay'), 'invalidDatesDescription' => \__('Check-out must be after check-in.', 'amelia-stay'), 'accommodationTypeTitle' => \__('Accommodation unavailable', 'amelia-stay'), 'accommodationTypeDescription' => \__('Choose another accommodation type.', 'amelia-stay'), 'stayTooLongTitle' => \__('Stay is too long', 'amelia-stay'), 'stayTooLongDescription' => \__('A booking can be up to {count} nights. Choose an earlier check-out date.', 'amelia-stay'), 'pastCheckInTitle' => \__('Past check-in date', 'amelia-stay'), 'pastCheckInDescription' => \__('Choose today or a later date in the property timezone.', 'amelia-stay'), 'stayUnavailableTitle' => \__('Stay unavailable', 'amelia-stay'), 'stayUnavailableDescription' => \__('The requested stay is not available. Change the stay dates, accommodation type, or rate plan.', 'amelia-stay'));
    }
}
