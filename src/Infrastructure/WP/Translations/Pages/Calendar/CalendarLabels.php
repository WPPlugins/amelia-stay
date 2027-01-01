<?php

/**
 * Calendar page translation labels.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\WP\Translations\Pages\Calendar;

defined( 'ABSPATH' ) || exit;

/**
 * Calendar page translation labels.
 */
final class CalendarLabels
{
    /**
     * Get calendar labels.
     *
     * @return array<string, mixed>
     */
    public static function all(): array
    {
        return self::navigation_labels() + array('overdue' => \AmeliaStay\Infrastructure\WP\Translations\Pages\Calendar\CalendarOverdueLabels::all(), 'externalBlockDialog' => \AmeliaStay\Infrastructure\WP\Translations\Pages\Calendar\CalendarExternalBlockDialogLabels::all(), 'externalBlock' => \AmeliaStay\Infrastructure\WP\Translations\Pages\Calendar\CalendarExternalBlockLabels::all(), 'block' => \AmeliaStay\Infrastructure\WP\Translations\Pages\Calendar\CalendarBlockLabels::all(), 'quickActions' => self::quick_actions(), 'bookingForm' => self::booking_form(), 'bookingPricing' => self::booking_pricing(), 'bookingDrawer' => self::booking_drawer(), 'recordPayment' => \AmeliaStay\Infrastructure\WP\Translations\Pages\Calendar\CalendarRecordPaymentLabels::all(), 'recordRefund' => \AmeliaStay\Infrastructure\WP\Translations\Pages\Calendar\CalendarRecordRefundLabels::all(), 'adjustBalance' => \AmeliaStay\Infrastructure\WP\Translations\Pages\Calendar\CalendarAdjustBalanceLabels::all(), 'settlementPreview' => \AmeliaStay\Infrastructure\WP\Translations\Pages\Calendar\CalendarSettlementPreviewLabels::all(), 'roomStatusDrawer' => self::room_status_drawer(), 'bookingEdit' => self::booking_edit(), 'serviceForm' => self::service_form(), 'scales' => self::scale_labels(), 'filters' => self::filter_labels(), 'statuses' => array('pending' => \__('Pending', 'amelia-stay'), 'confirmed' => \__('Confirmed', 'amelia-stay'), 'confirmedPaid' => \__('Confirmed · paid', 'amelia-stay'), 'confirmedBalanceDue' => \__('Confirmed · balance due', 'amelia-stay'), 'tentative' => \__('Tentative / on hold', 'amelia-stay'), 'checkedIn' => \__('Checked-in', 'amelia-stay'), 'checkedOut' => \__('Checked-out', 'amelia-stay'), 'cancelled' => \__('Cancelled', 'amelia-stay'), 'noShow' => \__('No-show', 'amelia-stay'), 'outOfOrder' => \__('Out of order', 'amelia-stay'), 'outOfService' => \__('Out of service', 'amelia-stay')), 'legend' => array('title' => \__('Legend', 'amelia-stay'), 'reservationStatus' => \__('Reservation status', 'amelia-stay'), 'roomAvailability' => \__('Accommodation availability', 'amelia-stay'), 'bookingSources' => \__('Booking source', 'amelia-stay'), 'calendarIndicators' => \__('Calendar indicators', 'amelia-stay'), 'outOfOrder' => \__('Out of order · unavailable', 'amelia-stay'), 'outOfService' => \__('Out of service · sellable with warning', 'amelia-stay'), 'ical' => \__('Imported', 'amelia-stay'), 'direct' => \__('Online · no mark', 'amelia-stay'), 'today' => \__('Today', 'amelia-stay'), 'weekend' => \__('Weekend', 'amelia-stay'), 'overbooking' => \__('Overbooking conflict', 'amelia-stay')), 'personalSettings' => self::personal_settings(), 'timeline' => array('rooms' => \__('Accommodations', 'amelia-stay'), 'physicalOverbooking' => \__('{count} overbooked · Physical capacity: {capacity} accommodations. Includes bookings and active temporary holds.', 'amelia-stay'), 'roomsLeft' => \__('{count} left', 'amelia-stay'), 'nightsAbbreviation' => \__('{count}n', 'amelia-stay'), 'baseRate' => \__('Nightly price · {plan}', 'amelia-stay'), 'baseRateMissingForDate' => \__('{plan} has no nightly rate for this date.', 'amelia-stay'), 'noBaseRatePlan' => \__('No rate plan is selected for nightly prices.', 'amelia-stay'), 'multipleBaseRatePlans' => \__('Choose a rate plan to show nightly prices.', 'amelia-stay'), 'roomConflict' => \__('Accommodation has a booking conflict', 'amelia-stay'), 'roomsShort' => \__('{count} short', 'amelia-stay'), 'roomTypeShortage' => \__('{type}: {count} short on {date}.', 'amelia-stay'), 'shortageRange' => \__('{count} short per night ({range})', 'amelia-stay'), 'roomTypeShortageSummary' => \__('{type}: {shortages}. {holds}', 'amelia-stay'), 'shortageIncludesHolds' => \__('Availability includes bookings and active temporary holds.', 'amelia-stay'), 'selectionHint' => \__('{nights} · out {date}', 'amelia-stay'), 'selectionOverlapOne' => \__('{nights} · out {date} · overlaps {name}', 'amelia-stay'), 'selectionOverlapMany' => \__('{nights} · out {date} · overlaps {count} events', 'amelia-stay')), 'preview' => array('dateRange' => \__('{start} → {end} · {nights}', 'amelia-stay'), 'openDateRange' => \__('{start} → {end}', 'amelia-stay'), 'nights' => \__('1 night | {count} nights', 'amelia-stay'), 'untilCleared' => \__('Until cleared', 'amelia-stay'), 'roomAndSource' => \__('{room} · {source}', 'amelia-stay'), 'unassignedAndSource' => \__('Unassigned · {source}', 'amelia-stay'), 'roomAndAvailability' => \__('{room} · {availability}', 'amelia-stay'), 'unavailable' => \__('Unavailable', 'amelia-stay'), 'sellableWithWarning' => \__('Sellable with warning', 'amelia-stay'), 'sources' => array('direct' => \__('Online', 'amelia-stay'), 'manual' => \__('Manual', 'amelia-stay'), 'phone' => \__('Phone', 'amelia-stay'), 'ical' => \__('Imported', 'amelia-stay'))), 'serviceReasons' => array('ownerBlock' => \__('Owner block', 'amelia-stay'), 'maintenance' => \__('Maintenance', 'amelia-stay'), 'damage' => \__('Damage', 'amelia-stay'), 'renovation' => \__('Renovation', 'amelia-stay'), 'other' => \__('Other', 'amelia-stay')), 'drag' => self::drag_labels(), 'changeDialog' => self::change_dialog_labels(), 'unassigned' => \AmeliaStay\Infrastructure\WP\Translations\Pages\Calendar\CalendarUnassignedLabels::all(), 'conflictDialog' => \AmeliaStay\Infrastructure\WP\Translations\Pages\Calendar\CalendarConflictLabels::all(), 'messages' => self::messages());
    }
    /**
     * Get calendar filter and price-plan labels.
     *
     * @return array<string, string>
     */
    private static function filter_labels(): array
    {
        return array('toggle' => \__('Calendar filters', 'amelia-stay'), 'status' => \__('Status', 'amelia-stay'), 'allStatuses' => \__('All statuses', 'amelia-stay'), 'chooseRatePlan' => \__('Choose rate plan', 'amelia-stay'));
    }
    /**
     * Get calendar scale labels.
     *
     * @return array<string, string>
     */
    private static function scale_labels(): array
    {
        return array('fourDays' => \__('4 days', 'amelia-stay'), 'oneWeek' => \__('1 week', 'amelia-stay'), 'twoWeeks' => \__('2 weeks', 'amelia-stay'), 'threeWeeks' => \__('3 weeks', 'amelia-stay'));
    }
    /**
     * Get calendar navigation labels.
     *
     * @return array<string, mixed>
     */
    private static function navigation_labels(): array
    {
        return array('title' => \__('Calendar', 'amelia-stay'), 'search' => \__('Search', 'amelia-stay'), 'attention' => \AmeliaStay\Infrastructure\WP\Translations\Pages\Calendar\CalendarAttentionLabels::all(), 'dateRange' => \__('{start} – {end}', 'amelia-stay'), 'actions' => array('more' => \__('More calendar actions', 'amelia-stay'), 'changeRange' => \__('Calendar range', 'amelia-stay'), 'previous' => \__('Previous period', 'amelia-stay'), 'today' => \__('Today', 'amelia-stay'), 'next' => \__('Next period', 'amelia-stay'), 'addToCalendar' => \__('Add to calendar', 'amelia-stay'), 'toggleGroup' => \__('Expand or collapse group', 'amelia-stay'), 'retry' => \__('Try again', 'amelia-stay')));
    }
    /**
     * Get personal calendar settings labels.
     *
     * @return array<string, mixed>
     */
    private static function personal_settings(): array
    {
        return array('title' => \__('Personal calendar settings', 'amelia-stay'), 'subtitle' => \__('Customize your calendar view. These settings are personal to you.', 'amelia-stay'), 'open' => \__('View settings', 'amelia-stay'), 'saveChanges' => \__('Save changes', 'amelia-stay'), 'messages' => array('loadFailed' => \__('Your personal calendar settings could not be loaded.', 'amelia-stay'), 'saveFailed' => \__('Your personal calendar settings could not be saved.', 'amelia-stay')), 'tabs' => array('display' => \__('Display', 'amelia-stay'), 'appearance' => \__('Appearance', 'amelia-stay'), 'behavior' => \__('Behavior', 'amelia-stay')), 'display' => array('statistics' => \__('Calendar statistics', 'amelia-stay'), 'occupancyPercentage' => \__('Occupancy percentage', 'amelia-stay'), 'occupancyPercentageDescription' => \__('Show occupancy beneath each date.', 'amelia-stay'), 'roomTypeAvailability' => \__('Accommodation type availability', 'amelia-stay'), 'roomTypeAvailabilityDescription' => \__('Show remaining accommodations for each accommodation type.', 'amelia-stay'), 'baseRoomRate' => \__('Nightly prices', 'amelia-stay'), 'baseRoomRateDescription' => \__('Show nightly prices for the selected rate plan.', 'amelia-stay'), 'bookingBars' => \__('Booking bars', 'amelia-stay'), 'bookingSourceIcon' => \__('Booking source icon', 'amelia-stay'), 'bookingSourceIconDescription' => \__('Show the reservation source.', 'amelia-stay'), 'stayLength' => \__('Stay length', 'amelia-stay'), 'stayLengthDescription' => \__('Show the number of nights.', 'amelia-stay')), 'appearance' => array('calendarLayout' => \__('Calendar layout', 'amelia-stay'), 'defaultRange' => \__('Default calendar range', 'amelia-stay'), 'visualHighlights' => \__('Visual highlights', 'amelia-stay'), 'highlightToday' => \__('Highlight today', 'amelia-stay'), 'highlightTodayDescription' => \__('Use the primary accent on the current day.', 'amelia-stay'), 'highlightWeekends' => \__('Highlight weekends', 'amelia-stay'), 'highlightWeekendsDescription' => \__('Use a subtle background on Saturdays and Sundays.', 'amelia-stay')), 'behavior' => array('rememberView' => \__('Remember my view', 'amelia-stay'), 'rememberStatusFilters' => \__('Remember status filters', 'amelia-stay'), 'rememberStatusFiltersDescription' => \__('Restore selected filters on your next visit.', 'amelia-stay'), 'rememberExpandedRoomTypes' => \__('Remember expanded accommodation types', 'amelia-stay'), 'rememberExpandedRoomTypesDescription' => \__('Restore expanded and collapsed accommodation types.', 'amelia-stay'), 'keyboardShortcuts' => \__('Keyboard shortcuts', 'amelia-stay'), 'enableKeyboardShortcuts' => \__('Enable keyboard shortcuts', 'amelia-stay'), 'enableKeyboardShortcutsDescription' => \__('Use keys to navigate search and dismiss panels.', 'amelia-stay'), 'searchReservations' => \__('Search reservations', 'amelia-stay'), 'nextResult' => \__('Next result', 'amelia-stay'), 'previousResult' => \__('Previous result', 'amelia-stay'), 'dismissSearch' => \__('Dismiss search or dialog', 'amelia-stay')));
    }
    /**
     * Get room-status drawer labels.
     *
     * @return array<string,mixed>
     */
    private static function room_status_drawer(): array
    {
        return array('title' => \__('Room status details', 'amelia-stay'), 'actions' => array('editPeriod' => \__('Edit period', 'amelia-stay'), 'changeToOutOfService' => \__('Change to Out of service', 'amelia-stay'), 'endEarly' => \__('End early', 'amelia-stay'), 'endPeriod' => \__('End period', 'amelia-stay'), 'deletePeriod' => \__('Delete period', 'amelia-stay'), 'openBooking' => \__('Open booking', 'amelia-stay'), 'moreActions' => \__('More actions', 'amelia-stay'), 'retry' => \__('Try again', 'amelia-stay'), 'saveChanges' => \__('Save changes', 'amelia-stay')), 'editTitle' => \__('Edit room status', 'amelia-stay'), 'untilCleared' => \__('Until cleared', 'amelia-stay'), 'overflow' => array('endTitle' => \__('End room status period', 'amelia-stay'), 'endWarning' => \__('End this room status period?', 'amelia-stay'), 'endDescription' => \__('The status will stop applying from today onward. Existing bookings will not be changed.', 'amelia-stay'), 'deleteTitle' => \__('Delete room status period', 'amelia-stay'), 'deleteWarning' => \__('Delete this room status period?', 'amelia-stay'), 'deleteDescription' => \__('This removes the period from the calendar. Existing bookings will not be changed.', 'amelia-stay')), 'overview' => array('periodMeta' => \__('{room} · {type} · {state} · SP-{reference}', 'amelia-stay'), 'scheduled' => \__('Scheduled', 'amelia-stay'), 'active' => \__('Active', 'amelia-stay'), 'ended' => \__('Ended', 'amelia-stay'), 'availability' => \__('Availability', 'amelia-stay'), 'unavailable' => \__('Unavailable', 'amelia-stay'), 'sellableWithWarning' => \__('Sellable with warning', 'amelia-stay'), 'affectedBookings' => \__('1 affected booking | {count} affected bookings', 'amelia-stay'), 'noBookingsAffected' => \__('No bookings affected', 'amelia-stay'), 'starts' => \__('Starts', 'amelia-stay'), 'nights' => \__('night | nights', 'amelia-stay'), 'duration' => \__('Duration', 'amelia-stay'), 'ongoing' => \__('Ongoing', 'amelia-stay'), 'ends' => \__('Ends', 'amelia-stay'), 'untilCleared' => \__('Until cleared', 'amelia-stay'), 'reason' => \__('Reason', 'amelia-stay'), 'accommodation' => \__('Accommodation', 'amelia-stay'), 'createdBy' => \__('Created by {name} · {date}', 'amelia-stay'), 'createdByLabel' => \__('Created by', 'amelia-stay'), 'creatorDetails' => \__('{name} · {date}', 'amelia-stay')), 'notes' => array('addNote' => \__('Add note', 'amelia-stay'), 'editNote' => \__('Edit note', 'amelia-stay'), 'internalNote' => \__('Internal note', 'amelia-stay')), 'conflict' => array('title' => \__('Conflict', 'amelia-stay'), 'bookingSummary' => \__('1 booking is affected by this Out of order period. | {count} bookings are affected by this Out of order period.', 'amelia-stay'), 'ownerBlockSummary' => \__('1 booking is affected by this owner block. | {count} bookings are affected by this owner block.', 'amelia-stay'), 'servicePeriod' => \__('Service period', 'amelia-stay'), 'ownerBlock' => \__('Owner block', 'amelia-stay'), 'affectedBooking' => \__('Affected booking', 'amelia-stay'), 'affectedBookings' => \__('Affected bookings', 'amelia-stay'), 'period' => \__('Period: {start} → {end}', 'amelia-stay'), 'openPeriod' => \__('Period: {start} → Until cleared', 'amelia-stay'), 'stay' => \__('Stay: {start} → {end}', 'amelia-stay'), 'bookingRow' => \__('{name} · Stay: {start} → {end}', 'amelia-stay'), 'periodImpact' => \__('Period impact: {range} · 1 night | Period impact: {range} · {count} nights', 'amelia-stay'), 'periodImpactMany' => \__('Period impact: {range} · {nights} nights · {count} affected bookings', 'amelia-stay'), 'recommendChange' => \__('Recommended: change the period to Out of service.', 'amelia-stay'), 'recommendChangeMany' => \__('Recommended: change the period to Out of service to keep all {count} bookings assigned.', 'amelia-stay'), 'noAutomaticOwnerBlock' => \__('No automatic resolution · owner blocks cannot become Out of service.', 'amelia-stay')), 'messages' => array('loadFailed' => \__('The room status details could not be loaded.', 'amelia-stay'), 'updateFailed' => \__('The room status could not be updated.', 'amelia-stay'), 'noteSaveFailed' => \__('The internal note could not be updated.', 'amelia-stay'), 'deleteFailed' => \__('The room status could not be deleted.', 'amelia-stay'), 'updated' => \__('Room status updated.', 'amelia-stay'), 'noteSaved' => \__('Internal note updated.', 'amelia-stay'), 'ended' => \__('Room status period ended.', 'amelia-stay'), 'deleted' => \__('Room status period deleted.', 'amelia-stay')));
    }
    /**
     * Get booking edit dialog labels.
     *
     * @return array<string,mixed>
     */
    private static function booking_edit(): array
    {
        return array('title' => \__('Edit booking', 'amelia-stay'), 'flatOverride' => \__('Flat nightly override', 'amelia-stay'), 'legacyRatesTitle' => \__('Variable legacy rates', 'amelia-stay'), 'legacyRatesDescription' => \__('The current nightly breakdown is preserved. Choose a rate plan or enter a new flat rate before making a price-bearing change.', 'amelia-stay'), 'extras' => \__('Extras', 'amelia-stay'), 'paymentNotice' => \__('Payments are not changed. Use the separate payment workflow after saving.', 'amelia-stay'), 'back' => \__('Back to editing', 'amelia-stay'), 'save' => \__('Save changes', 'amelia-stay'), 'reviewChanges' => \__('Review changes', 'amelia-stay'), 'fields' => array('check_in' => \__('Check-in', 'amelia-stay'), 'check_out' => \__('Check-out', 'amelia-stay'), 'accommodation_type_id' => \__('Accommodation type', 'amelia-stay'), 'accommodation_id' => \__('Accommodation', 'amelia-stay'), 'adults' => \__('Adults', 'amelia-stay'), 'children' => \__('Children', 'amelia-stay'), 'rate_plan_id' => \__('Rate plan', 'amelia-stay'), 'nightly_rate_override_cents' => \__('Flat nightly rate', 'amelia-stay'), 'hold_expires_at' => \__('Hold expiration', 'amelia-stay'), 'special_requests' => \__('Guest requests', 'amelia-stay'), 'admin_notes' => \__('Internal notes', 'amelia-stay')), 'messages' => array('previewFailed' => \__('The booking change could not be previewed.', 'amelia-stay'), 'previewRefreshed' => \__('The booking or price changed. Review the refreshed preview.', 'amelia-stay'), 'saveFailed' => \__('The booking changes could not be saved.', 'amelia-stay'), 'saved' => \__('Booking updated.', 'amelia-stay')));
    }
    /**
     * Get booking drawer labels.
     *
     * @return array<string, mixed>
     */
    private static function booking_drawer(): array
    {
        return array('title' => \__('Booking details', 'amelia-stay'), 'extras' => array('title' => __('Extras', 'amelia-stay'), 'personNight' => __('{guests} × {nights} × {price}', 'amelia-stay'), 'person' => __('{guests} × {price}', 'amelia-stay'), 'night' => __('{nights} × {price}', 'amelia-stay'), 'quantity' => __('{quantity} × {price}', 'amelia-stay'), 'free' => __('Free', 'amelia-stay'), 'guests' => __('1 guest | {count} guests', 'amelia-stay'), 'nights' => __('1 night | {count} nights', 'amelia-stay')), 'bookingMeta' => \__('#{number} · {source}', 'amelia-stay'), 'bookingMetaWithProperty' => \__('#{number} · {property} · {source}', 'amelia-stay'), 'actions' => self::booking_drawer_actions(), 'overflow' => self::booking_drawer_overflow(), 'capabilities' => array('invalidStatus' => \__('This action is not available for the booking status.', 'amelia-stay'), 'holdExpired' => \__('This hold has expired.', 'amelia-stay'), 'beforeArrival' => \__('Check-in is available from {date}.', 'amelia-stay'), 'noShowBeforeArrival' => \__('A booking can be marked as no-show from {date}.', 'amelia-stay'), 'stayEnded' => \__('This stay has already reached its departure date.', 'amelia-stay'), 'unassignedRoom' => \__('Assign a room first', 'amelia-stay'), 'invalidRoom' => \__('The assigned accommodation is no longer valid.', 'amelia-stay'), 'roomOutOfOrder' => \__('The assigned accommodation is out of order.', 'amelia-stay')), 'confirmation' => \AmeliaStay\Infrastructure\WP\Translations\Pages\Calendar\CalendarConfirmationLabels::all(), 'overview' => self::booking_drawer_overview(), 'guest' => self::booking_drawer_guest(), 'stay' => array('title' => \__('Stay', 'amelia-stay'), 'checkIn' => \__('Check-in', 'amelia-stay'), 'checkOut' => \__('Check-out', 'amelia-stay'), 'nights' => \__('Night | Nights', 'amelia-stay'), 'room' => \__('{room}', 'amelia-stay'), 'roomAndType' => \__('{room} · {type}', 'amelia-stay'), 'adults' => \__('1 adult | {count} adults', 'amelia-stay'), 'children' => \__('1 child | {count} children', 'amelia-stay'), 'maxGuests' => \__('Max {count} guests', 'amelia-stay'), 'metaSeparator' => \__(' · ', 'amelia-stay'), 'flatRatePlan' => \__('{plan} · {amount}/night', 'amelia-stay'), 'variableRatePlan' => \__('{plan} · avg {amount}/night', 'amelia-stay'), 'ratePlanUnavailable' => \__('Rate plan unavailable', 'amelia-stay'), 'showNightlyRates' => \__('Show nightly rates', 'amelia-stay'), 'hideNightlyRates' => \__('Hide nightly rates', 'amelia-stay')), 'nightlyRates' => array('title' => \__('Nightly rates', 'amelia-stay')), 'payment' => \AmeliaStay\Infrastructure\WP\Translations\Pages\Calendar\CalendarBookingDrawerPaymentLabels::all(), 'notes' => self::booking_drawer_notes(), 'conflict' => self::booking_drawer_conflict(), 'activity' => self::booking_drawer_activity(), 'actors' => array('admin' => \__('Staff', 'amelia-stay'), 'system' => \__('System', 'amelia-stay'), 'guest' => \__('Guest', 'amelia-stay')), 'gateways' => array('stripe' => \__('Stripe', 'amelia-stay'), 'paypal' => \__('PayPal', 'amelia-stay'), 'square' => \__('Square', 'amelia-stay'), 'woocommerce' => \__('WooCommerce', 'amelia-stay')), 'messages' => array('loadFailed' => \__('Booking details could not be loaded.', 'amelia-stay'), 'actionFailed' => \__('The booking status could not be updated.', 'amelia-stay'), 'confirmed' => \__('Booking confirmed.', 'amelia-stay'), 'checkedIn' => \__('Guest checked in.', 'amelia-stay'), 'checkedOut' => \__('Guest checked out.', 'amelia-stay'), 'referenceCopied' => \__('Booking reference copied.', 'amelia-stay'), 'linkCopied' => \__('Booking link copied.', 'amelia-stay'), 'copyFailed' => \__('The booking information could not be copied.', 'amelia-stay'), 'cancelled' => \__('Booking cancelled.', 'amelia-stay'), 'cancelFailed' => \__('The booking could not be cancelled.', 'amelia-stay'), 'noShow' => \__('Booking marked as no-show.', 'amelia-stay'), 'noShowFailed' => \__('The booking could not be marked as no-show.', 'amelia-stay'), 'manualRefundDue' => \__('Refund {amount} {method} to the guest, then record it on the booking.', 'amelia-stay'), 'noteSaved' => \__('Internal note updated.', 'amelia-stay'), 'noteSaveFailed' => \__('Internal note could not be updated.', 'amelia-stay'), 'periodUpdated' => \__('Room status updated to out of service.', 'amelia-stay'), 'periodFailed' => \__('The room status could not be updated.', 'amelia-stay')));
    }
    /**
     * Get booking drawer notes labels.
     *
     * @return array<string,string>
     */
    private static function booking_drawer_notes(): array
    {
        return array('title' => \__('Requests and notes', 'amelia-stay'), 'addNote' => \__('Add note', 'amelia-stay'), 'editNote' => \__('Edit note', 'amelia-stay'), 'guestRequest' => \__('Guest request', 'amelia-stay'), 'internalNote' => \__('Internal note', 'amelia-stay'));
    }
    /**
     * Get booking drawer conflict labels.
     *
     * @return array<string,string>
     */
    private static function booking_drawer_conflict(): array
    {
        return array('title' => \__('Conflict', 'amelia-stay'), 'booking' => \__('BOOKING', 'amelia-stay'), 'servicePeriod' => \__('SERVICE PERIOD', 'amelia-stay'), 'overlappingBooking' => \__('OVERLAPPING BOOKING', 'amelia-stay'), 'servicePeriodSummary' => \__('{room} is assigned during an Out of order period.', 'amelia-stay'), 'bookingSummary' => \__('Two bookings overlap in {room}.', 'amelia-stay'), 'affectedNights' => \__('Affected nights: {range} · 1 night | Affected nights: {range} · {count} nights', 'amelia-stay'), 'stay' => \__('Stay: {start} → {end}', 'amelia-stay'), 'period' => \__('Period: {start} → {end}', 'amelia-stay'), 'openPeriod' => \__('Period: {start} → until cleared', 'amelia-stay'), 'recommendChangeToOutOfService' => \__('Recommended: change the period to Out of service.', 'amelia-stay'), 'recommendEditBooking' => \__('Recommended: move {guest} to an available accommodation or change the stay dates.', 'amelia-stay'), 'noAutomaticResolution' => \__('No automatic resolution available · {reason}', 'amelia-stay'), 'currentBookingCheckedIn' => \__('current booking is checked in.', 'amelia-stay'), 'overlappingBookingCheckedIn' => \__('overlapping booking is checked in.', 'amelia-stay'), 'reviewManually' => \__('review the affected assignments manually.', 'amelia-stay'), 'openPeriodAction' => \__('Open period', 'amelia-stay'), 'openOtherBooking' => \__('Open other booking', 'amelia-stay'), 'moveBooking' => \__('Move {guest}', 'amelia-stay'), 'editDatesAndRoom' => \__('Edit dates & accommodation', 'amelia-stay'), 'changeToOutOfService' => \__('Change to Out of service', 'amelia-stay'));
    }
    /**
     * Get booking drawer activity labels.
     *
     * @return array<string,string>
     */
    private static function booking_drawer_activity(): array
    {
        return array('title' => \__('Recent activity', 'amelia-stay'), 'events' => \__('1 event | {count} events', 'amelia-stay'), 'show' => \__('Show recent activity', 'amelia-stay'), 'hide' => \__('Hide recent activity', 'amelia-stay'), 'loadOlder' => \__('Load older activity', 'amelia-stay'), 'empty' => \__('No activity recorded', 'amelia-stay'), 'today' => \__('Today', 'amelia-stay'), 'unknown' => \__('Booking updated', 'amelia-stay'), 'created' => \__('Booking created', 'amelia-stay'), 'confirmed' => \__('Booking confirmed', 'amelia-stay'), 'checkedIn' => \__('Guest checked in', 'amelia-stay'), 'checkedOut' => \__('Guest checked out', 'amelia-stay'), 'cancelled' => \__('Booking cancelled', 'amelia-stay'), 'noShow' => \__('Booking marked as no-show', 'amelia-stay'), 'cancellationFee' => \__('Cancellation fee charged · {amount}', 'amelia-stay'), 'noShowFee' => \__('No-show fee charged · {amount}', 'amelia-stay'), 'payment' => \__('Payment received · {amount}', 'amelia-stay'), 'paymentAfterCancellation' => \__('Payment received after cancellation · {amount} · refund due', 'amelia-stay'), 'paymentAfterHoldExpired' => \__('Payment received after the hold expired · {amount} · refund due', 'amelia-stay'), 'paymentFailed' => \__('Payment failed · {amount}', 'amelia-stay'), 'refunded' => \__('Payment refunded · {amount}', 'amelia-stay'), 'partialRefund' => \__('Payment partially refunded · {amount}', 'amelia-stay'), 'refundRecorded' => \__('Refund recorded · {amount} {method}', 'amelia-stay'), 'balanceAdjusted' => \__('Balance adjusted · {amount} · {reason}', 'amelia-stay'), 'balanceAdjustmentPending' => \__('Balance adjustment pending the refund · {amount} · {reason}', 'amelia-stay'), 'balanceAdjustmentDropped' => \__('Balance adjustment dropped · {amount} · {reason}', 'amelia-stay'), 'paymentVoided' => \__('Payment voided · {amount}', 'amelia-stay'), 'refundRequested' => \__('Refund requested · {amount}', 'amelia-stay'), 'refundFailed' => \__('Refund failed · {amount}', 'amelia-stay'), 'transferExpected' => \__('Bank transfer expected · {amount}', 'amelia-stay'), 'datesChanged' => \__('Stay dates changed', 'amelia-stay'), 'roomChanged' => \__('Room assignment changed', 'amelia-stay'), 'roomAssigned' => \__('Room assigned · {room}', 'amelia-stay'), 'roomMoved' => \__('Room changed · {from} → {to}', 'amelia-stay'), 'roomUnassigned' => \__('Room unassigned · previously {room}', 'amelia-stay'), 'roomTypeChanged' => \__('Accommodation type changed', 'amelia-stay'), 'occupancyChanged' => \__('Guest occupancy changed', 'amelia-stay'), 'pricingChanged' => \__('Pricing method changed', 'amelia-stay'), 'priceUpdated' => \__('Booking price recalculated', 'amelia-stay'), 'holdExpired' => \__('Hold expired automatically', 'amelia-stay'), 'holdChanged' => \__('Hold expiration changed', 'amelia-stay'), 'requestsUpdated' => \__('Guest requests updated', 'amelia-stay'), 'noteUpdated' => \__('Internal note updated', 'amelia-stay'));
    }
    /**
     * Get booking drawer overview labels.
     *
     * @return array<string, string>
     */
    private static function booking_drawer_overview(): array
    {
        return array('checkInNeedsConfirmation' => \__('Check-in needs confirmation', 'amelia-stay'), 'checkInUnavailable' => \__('Check-in unavailable', 'amelia-stay'), 'roomOutOfService' => \__('Out of service', 'amelia-stay'), 'roomOutOfServiceDetails' => \__('The accommodation remains sellable, but staff should review it before assigning.', 'amelia-stay'), 'outstanding' => \__('{amount} balance due', 'amelia-stay'), 'refundDue' => \__('{amount} refund due', 'amelia-stay'), 'refundDueDetails' => \__('Refund {method} to the guest', 'amelia-stay'), 'holdExpiresInLessThanMinute' => \__('Expires in less than a minute', 'amelia-stay'), 'holdExpiresInMinutes' => \__('Expires in 1 minute | Expires in {count} minutes', 'amelia-stay'), 'holdExpiresInHours' => \__('Expires in 1 hour | Expires in {count} hours', 'amelia-stay'), 'holdExpiresInDays' => \__('Expires in 1 day | Expires in {count} days', 'amelia-stay'), 'holdExpired' => \__('Hold expired', 'amelia-stay'), 'holdExpiryExact' => \__('{date} · {timezone}', 'amelia-stay'), 'holdExpiredDetails' => \__('{date} · Inventory released', 'amelia-stay'), 'holdExpiryDetails' => \__('{date} · Reserves inventory until expiry', 'amelia-stay'), 'holdUntilReleased' => \__('Held until released', 'amelia-stay'), 'holdReservesInventory' => \__('Reserves inventory until expiry', 'amelia-stay'), 'checkedIn' => \__('Checked in {date}', 'amelia-stay'), 'checkedInDetails' => \__('{room} · by {actor}', 'amelia-stay'), 'checkedOut' => \__('Checked out {date}', 'amelia-stay'), 'completedBy' => \__('Completed by {actor}', 'amelia-stay'), 'cancelled' => \__('Cancelled {date}', 'amelia-stay'), 'travelDatesChanged' => \__('Travel dates changed', 'amelia-stay'), 'medicalException' => \__('Medical exception', 'amelia-stay'), 'cancelledDetails' => \__('Reason: {reason} · by {actor}', 'amelia-stay'), 'cancelledBy' => \__('Cancelled by {actor}', 'amelia-stay'), 'noShow' => \__('Marked no-show {date}', 'amelia-stay'), 'noShowDetails' => \__('For arrival {arrival} · by {actor}', 'amelia-stay'), 'unassigned' => \__('Unassigned', 'amelia-stay'));
    }
    /**
     * Get booking drawer guest labels.
     *
     * @return array<string, string>
     */
    private static function booking_drawer_guest(): array
    {
        return array('title' => \__('Guest contact', 'amelia-stay'), 'repeatGuest' => \__('Repeat guest · 1 stay | Repeat guest · {count} stays', 'amelia-stay'), 'firstStay' => \__('First stay', 'amelia-stay'), 'copyContact' => \__('Copy contact information', 'amelia-stay'), 'noContactInformation' => \__('No contact information', 'amelia-stay'), 'viewProfile' => \__('View guest profile', 'amelia-stay'));
    }
    /**
     * Get booking drawer action labels.
     *
     * @return array<string,string>
     */
    private static function booking_drawer_actions(): array
    {
        return array('edit' => \__('Edit booking', 'amelia-stay'), 'assignRoom' => \__('Assign room', 'amelia-stay'), 'checkIn' => \__('Check in', 'amelia-stay'), 'confirm' => \__('Confirm', 'amelia-stay'), 'checkOut' => \__('Check out', 'amelia-stay'), 'copyReference' => \__('Copy booking reference', 'amelia-stay'), 'copyLink' => \__('Copy booking link', 'amelia-stay'), 'adjustBalance' => \__('Adjust balance', 'amelia-stay'), 'moreActions' => \__('More actions', 'amelia-stay'), 'markNoShow' => \__('Mark as no-show', 'amelia-stay'), 'cancelBooking' => \__('Cancel booking', 'amelia-stay'), 'retry' => \__('Try again', 'amelia-stay'));
    }
    /**
     * Get booking drawer overflow confirmation labels.
     *
     * @return array<string,string>
     */
    private static function booking_drawer_overflow(): array
    {
        return array('cancelTitle' => \__('Cancel booking', 'amelia-stay'), 'cancelWarning' => \__('This booking will be cancelled', 'amelia-stay'), 'cancelDescription' => \__('Availability will be released and the fee below will be applied.', 'amelia-stay'), 'cancelReason' => \__('Cancellation reason (optional)', 'amelia-stay'), 'waiveFee' => \__('Waive the cancellation fee', 'amelia-stay'), 'noShowTitle' => \__('Mark as no-show', 'amelia-stay'), 'noShowWarning' => \__('This booking will be marked as no-show', 'amelia-stay'), 'noShowDescription' => \__('Remaining nights will be released and the no-show fee below will be applied.', 'amelia-stay'));
    }
    /**
     * Get event interaction labels.
     *
     * @return array<string, string>
     */
    private static function drag_labels(): array
    {
        return array('checking' => \__('Checking availability…', 'amelia-stay'), 'saving' => \__('Saving…', 'amelia-stay'), 'openEndedSummary' => \__('From {date} · until cleared', 'amelia-stay'), 'bookingConflict' => \__('Another booking occupies these dates', 'amelia-stay'), 'bookingWarning' => \__('will affect an existing booking', 'amelia-stay'), 'bookingWarningNamed' => \__('will conflict with {name}', 'amelia-stay'), 'checkedInDatesLocked' => \__('Check-in date is locked', 'amelia-stay'), 'invalidRoom' => \__('Choose an accommodation row', 'amelia-stay'), 'minimumStay' => \__('Minimum stay is one night', 'amelia-stay'), 'outOfOrder' => \__('Out of order', 'amelia-stay'), 'outOfServiceWarning' => \__('out of service; staff confirmation required', 'amelia-stay'), 'serverCheckRequired' => \__('target accommodation will be checked', 'amelia-stay'), 'reviewChange' => \__('Review change before saving', 'amelia-stay'), 'checkedInReview' => \__('checked-in guest · confirm room change', 'amelia-stay'), 'priceRecalculation' => \__('price will be recalculated', 'amelia-stay'), 'moreReasons' => \__('+1 more | +{count} more', 'amelia-stay'), 'servicePeriodConflict' => \__('Room status periods cannot overlap', 'amelia-stay'));
    }
    /**
     * Get calendar-change confirmation labels.
     *
     * @return array<string, string>
     */
    private static function change_dialog_labels(): array
    {
        return array(
            'title' => \__('Review calendar change', 'amelia-stay'),
            'before' => \__('Before', 'amelia-stay'),
            'after' => \__('After', 'amelia-stay'),
            'bookingReference' => \__('Booking {reference}', 'amelia-stay'),
            'roomName' => \__('{room}', 'amelia-stay'),
            'roomAndType' => \__('Accommodation and type', 'amelia-stay'),
            'stayDates' => \__('Stay dates', 'amelia-stay'),
            'stayDatesNights' => \__('Stay dates · {nights}', 'amelia-stay'),
            'noPriceChange' => \__('No price change', 'amelia-stay'),
            'previously' => \__('Previously {total}', 'amelia-stay'),
            'paidInFull' => \__('Paid in full · nothing to collect', 'amelia-stay'),
            'balanceAfterChange' => \__('Balance after change', 'amelia-stay'),
            'noPaymentTaken' => \__('No payment is taken when you move this booking.', 'amelia-stay'),
            'noAutomaticRefund' => \__('No refund is issued when you move this booking.', 'amelia-stay'),
            'amountDue' => \__('{amount} due', 'amelia-stay'),
            'overpaid' => \__('{amount} overpaid', 'amelia-stay'),
            /* translators: {amount}: formatted discount. */
            'removesLosDiscount' => \__('This change removes the length-of-stay discount of {amount}.', 'amelia-stay'),
            /* translators: {code}: coupon code, {amount}: formatted discount. */
            'removesCoupon' => \__('This change removes the coupon {code} and its discount of {amount}.', 'amelia-stay'),
            /* translators: {amount}: formatted discount. */
            'removesUnknownCoupon' => \__('This change removes the coupon discount of {amount}.', 'amelia-stay'),
            'ratesDates' => \__('Nightly rates changed for the new dates.', 'amelia-stay'),
            'ratesType' => \__('Nightly rates changed for the new accommodation type.', 'amelia-stay'),
            'ratesDatesAndType' => \__('Nightly rates changed for the new dates and accommodation type.', 'amelia-stay'),
            'outOfService' => \__('{room} is out of service for {reason} through {date}. It can still be booked.', 'amelia-stay'),
            'outOfServiceOpen' => \__('{room} is out of service for {reason} until cleared. It can still be booked.', 'amelia-stay'),
            'bookingConflict' => \__('This room status will conflict with {name}.', 'amelia-stay'),
            'unassigned' => \__('Unassigned', 'amelia-stay'),
            'newTotal' => \__('New total', 'amelia-stay'),
            'moveBooking' => \__('Move booking', 'amelia-stay'),
            'moveServicePeriod' => \__('Move room status', 'amelia-stay'),
        );
    }
    /**
     * Get selected-date quick action labels.
     *
     * @return array<string, string>
     */
    private static function quick_actions(): array
    {
        return array('summary' => \__('{room} · {start} → {end} · {nights}', 'amelia-stay'), 'nights' => \__('1 night | {count} nights', 'amelia-stay'), 'newBooking' => \__('New booking', 'amelia-stay'), 'newBookingDescription' => \__('Confirmed or tentative / on hold', 'amelia-stay'), 'setRoomStatus' => \__('Set room status', 'amelia-stay'), 'setRoomStatusDescription' => \__('Out of order or out of service', 'amelia-stay'), 'clearSelection' => \__('Clear selected dates', 'amelia-stay'));
    }
    /**
     * Get booking dialog labels.
     *
     * @return array<string, mixed>
     */
    private static function booking_form(): array
    {
        return array('bookingTitle' => \__('New booking', 'amelia-stay'), 'tentativeTitle' => \__('Tentative booking', 'amelia-stay'), 'types' => array('confirmed' => \__('Confirmed', 'amelia-stay'), 'tentative' => \__('Tentative / on hold', 'amelia-stay')), 'selectionRoom' => \__('{room} · {type}', 'amelia-stay'), 'selectionDates' => \__('{nights} · {range}', 'amelia-stay'), 'accommodationType' => \__('Accommodation type', 'amelia-stay'), 'occupiedRoom' => \__('{room} — Occupied', 'amelia-stay'), 'outOfOrderRoom' => \__('{room} — Out of order', 'amelia-stay'), 'physicalRoom' => \__('Accommodation', 'amelia-stay'), 'anyAvailableRoom' => \__('Any available accommodation', 'amelia-stay'), 'checkIn' => \__('Check-in', 'amelia-stay'), 'checkOut' => \__('Check-out', 'amelia-stay'), 'guestSearch' => \AmeliaStay\Infrastructure\WP\Translations\Pages\Calendar\CalendarBookingGuestSearchLabels::all(), 'firstName' => \__('First name', 'amelia-stay'), 'lastName' => \__('Last name', 'amelia-stay'), 'email' => \__('Email', 'amelia-stay'), 'phone' => \__('Phone', 'amelia-stay'), 'adults' => \__('Adults', 'amelia-stay'), 'children' => \__('Children', 'amelia-stay'), 'ratePlan' => \__('Rate plan', 'amelia-stay'), 'rateForAllNights' => \__('Rate for all nights', 'amelia-stay'), 'rateForAllNightsTooltip' => \__('Applies one rate to every night, replacing the rate plan\'s nightly rates. Leave blank to use the rate plan.', 'amelia-stay'), 'capacityHint' => \__('Capacity · {guests} · {adults} · {children}', 'amelia-stay'), 'capacityGuests' => \__('1 guest | {count} guests', 'amelia-stay'), 'capacityAdults' => \__('Max 1 adult | Max {count} adults', 'amelia-stay'), 'capacityChildren' => \__('No children | Max 1 child | Max {count} children', 'amelia-stay'), 'source' => \__('Booking source', 'amelia-stay'), 'guestRequests' => \__('Guest requests', 'amelia-stay'), 'guestRequestsTooltip' => \__('Guest-facing stay requests', 'amelia-stay'), 'internalNotes' => \__('Internal notes', 'amelia-stay'), 'internalNotesTooltip' => \__('Visible to staff only', 'amelia-stay'), 'outOfServiceImpactTitle' => \__('Out of service', 'amelia-stay'), 'outOfServiceImpactDescription' => \__('These dates are flagged out of service but remain sellable. The booking will go through, so confirm the accommodation is usable before assigning a guest.', 'amelia-stay'), 'tentativeImpactTitle' => \__('Tentative hold', 'amelia-stay'), 'tentativeImpactDescription' => \__('Blocks these dates so the accommodation can\'t be double-booked. Set a date below to release it automatically, or leave blank to hold until you release it manually.', 'amelia-stay'), 'holdExpires' => \__('Hold through', 'amelia-stay'), 'holdExpiresTooltip' => \__('Expires at 11:59 PM on this date in the property timezone. Choose a date before check-in; leave empty for no deadline.', 'amelia-stay'), 'createBooking' => \__('Create booking', 'amelia-stay'), 'createHold' => \__('Create hold', 'amelia-stay'), 'sources' => array('manual' => \__('Manual', 'amelia-stay'), 'phone' => \__('Phone', 'amelia-stay')), 'payment' => \__('Payment', 'amelia-stay'), 'payments' => array('unpaid' => \__('Pay at property', 'amelia-stay'), 'bankTransfer' => \__('Bank transfer', 'amelia-stay')), 'bankTransferHint' => \__('Records an expected transfer of {amount}. Mark it received in Transactions when the money arrives.', 'amelia-stay'), 'validation' => array('firstName' => \__('Enter the guest first name.', 'amelia-stay'), 'lastName' => \__('Enter the guest last name.', 'amelia-stay'), 'accommodationType' => \__('Select an accommodation type.', 'amelia-stay'), 'checkIn' => \__('Select a valid check-in date.', 'amelia-stay'), 'checkOut' => \__('Check-out must be after check-in.', 'amelia-stay'), 'email' => \__('Enter a valid email address.', 'amelia-stay'), 'phone' => \__('Enter a valid phone number.', 'amelia-stay'), 'contact' => \__('Enter an email address or phone number.', 'amelia-stay'), 'holdExpires' => \__('Choose today or a later date before check-in. For arrival today, leave the deadline empty.', 'amelia-stay'), 'ratePlan' => \__('Select a rate plan.', 'amelia-stay'), 'nightlyOverride' => \__('Rate for all nights must be greater than zero.', 'amelia-stay'), 'maxAdults' => \__('This accommodation allows up to {count} adults.', 'amelia-stay'), 'maxChildren' => \__('This accommodation allows up to {count} children.', 'amelia-stay'), 'maxOccupancy' => \__('This accommodation allows up to {count} guests in total.', 'amelia-stay'), 'pastCheckIn' => \__('Check-in cannot be in the past for the property timezone.', 'amelia-stay'), 'maxNights' => \__('A stay cannot exceed {count} nights.', 'amelia-stay')));
    }
    /**
     * Get live booking price preview labels.
     *
     * @return array<string, mixed>
     */
    private static function booking_pricing(): array
    {
        return array('errorTitle' => \__('Price preview unavailable', 'amelia-stay'), 'errorDescription' => \__('We couldn\'t calculate the price. Check your connection and try again.', 'amelia-stay'), 'alerts' => \AmeliaStay\Infrastructure\WP\Translations\Pages\Calendar\CalendarBookingPricingAlertLabels::all(), 'retry' => \__('Try again', 'amelia-stay'), 'changeDates' => \__('Change dates', 'amelia-stay'), 'totalForNights' => \__('Total for 1 night | Total for {count} nights', 'amelia-stay'), 'los' => \AmeliaStay\Infrastructure\WP\Translations\Pages\Calendar\CalendarBookingLosLabels::all(), 'coupon' => \AmeliaStay\Infrastructure\WP\Translations\Pages\Calendar\CalendarBookingCouponLabels::all(), 'priceComposition' => \__('{room} accommodation + {added} added taxes & fees', 'amelia-stay'), 'priceCompositionWithIncluded' => \__('{room} accommodation + {added} added taxes & fees · {included} included taxes', 'amelia-stay'), 'expand' => \__('Show price breakdown', 'amelia-stay'), 'collapse' => \__('Hide price breakdown', 'amelia-stay'), 'roomCharges' => \__('Accommodation charges', 'amelia-stay'), 'roomSubtotal' => \__('Accommodation subtotal', 'amelia-stay'), 'adults' => \__('1 adult | {count} adults', 'amelia-stay'), 'children' => \__('1 child | {count} children', 'amelia-stay'), 'taxesAndFees' => \__('Taxes & fees', 'amelia-stay'), 'includedInRate' => \__('Included in rate', 'amelia-stay'), 'addedTaxesAndFees' => \__('Added taxes & fees', 'amelia-stay'), 'total' => \__('Total', 'amelia-stay'), 'pricedFor' => \__('Priced for {occupancy}', 'amelia-stay'), 'aggregatedRoomCharge' => \__('{plan} · 1 night | {plan} · {count} nights', 'amelia-stay'), 'uniformNightlyRate' => \__('Standard rate · {count} nights × {rate}', 'amelia-stay'), 'singleNightlyRate' => \__('{date} · {rate}', 'amelia-stay'), 'variableNightlyRate' => \__('{start}–{end} · 1 night × {rate} | {start}–{end} · {count} nights × {rate}', 'amelia-stay'), 'showAllNights' => \__('Show all {count} nights', 'amelia-stay'), 'showFewerNights' => \__('Show fewer nights', 'amelia-stay'), 'formulas' => array('percentage' => \__('{rate}% of {base}', 'amelia-stay'), 'ratePercent' => \__('{rate}%', 'amelia-stay'), 'inclusivePercentage' => \__('{rate}%, included in rates', 'amelia-stay'), 'grossAccommodation' => \__('gross accommodation', 'amelia-stay'), 'netAccommodation' => \__('accommodation excluding included taxes', 'amelia-stay'), 'plusPriorExclusiveTaxes' => \__('+ prior exclusive taxes', 'amelia-stay'), 'booking' => \__('{rate} × 1 booking', 'amelia-stay'), 'accommodation' => \__('{rate} × 1 accommodation', 'amelia-stay'), 'accommodationNights' => \__('{rate} × {nights} accommodation nights', 'amelia-stay'), 'guest' => \__('{rate} × {count} {guest}', 'amelia-stay'), 'guestPerNight' => \__('{rate} × {count} {guest} × {nights} {night}', 'amelia-stay'), 'adult' => \__('adult', 'amelia-stay'), 'adults' => \__('adults', 'amelia-stay'), 'child' => \__('child', 'amelia-stay'), 'children' => \__('children', 'amelia-stay'), 'night' => \__('night', 'amelia-stay'), 'nights' => \__('nights', 'amelia-stay'), 'plus' => \__('+', 'amelia-stay')));
    }
    /**
     * Get room service-period dialog labels.
     *
     * @return array<string, mixed>
     */
    private static function service_form(): array
    {
        return array('outOfOrderTitle' => \__('Set out of order', 'amelia-stay'), 'outOfServiceTitle' => \__('Set out of service', 'amelia-stay'), 'statuses' => array('outOfOrder' => \__('Out of order', 'amelia-stay'), 'outOfService' => \__('Out of service', 'amelia-stay')), 'outOfOrderAction' => \__('Set out of order', 'amelia-stay'), 'outOfServiceAction' => \__('Set out of service', 'amelia-stay'), 'outOfOrderImpactTitle' => \__('Out of order', 'amelia-stay'), 'outOfOrderImpactDescription' => \__('This accommodation is removed from sellable inventory for the selected dates. Existing bookings are flagged as critical conflicts.', 'amelia-stay'), 'outOfServiceImpactTitle' => \__('Out of service', 'amelia-stay'), 'outOfServiceImpactDescription' => \__('The accommodation remains sellable. Staff see a warning before assigning a booking.', 'amelia-stay'), 'outOfOrderNotesTooltip' => \__('Describe the issue and required work', 'amelia-stay'), 'outOfServiceNotesTooltip' => \__('Add operational details for staff', 'amelia-stay'), 'accommodationType' => \__('Accommodation type', 'amelia-stay'), 'physicalRoom' => \__('Accommodation', 'amelia-stay'), 'selectionDates' => \__('{nights} · {range}', 'amelia-stay'), 'startDate' => \__('Start date', 'amelia-stay'), 'endDate' => \__('End date', 'amelia-stay'), 'reason' => \__('Reason', 'amelia-stay'), 'notes' => \__('Internal note', 'amelia-stay'), 'validation' => array('accommodationType' => \__('Select an accommodation type.', 'amelia-stay'), 'physicalRoom' => \__('Select an accommodation.', 'amelia-stay'), 'startDate' => \__('Select a valid start date.', 'amelia-stay'), 'endDate' => \__('End date must be after start date.', 'amelia-stay'), 'reason' => \__('Select a reason.', 'amelia-stay'), 'reasonForStatus' => \__('Owner block requires Out of order.', 'amelia-stay')));
    }
    /**
     * Get calendar state and mutation messages.
     *
     * @return array<string, string>
     */
    private static function messages(): array
    {
        return array('loadFailed' => \__('The calendar could not be loaded.', 'amelia-stay'), 'conflictsLoadFailed' => \__('Calendar conflicts could not be refreshed.', 'amelia-stay'), 'conflictsLoading' => \__('Checking calendar conflicts and overdue departures…', 'amelia-stay'), 'selectProperty' => \__('Select a property to view its calendar.', 'amelia-stay'), 'noInventory' => \__('Add an accommodation type and an accommodation to start using the calendar.', 'amelia-stay'), 'noSearchResults' => \__('No calendar events match your search.', 'amelia-stay'), 'ratePlansLoadFailed' => \__('Rate plans could not be loaded.', 'amelia-stay'), 'bookingRefreshFailed' => \__('Booking saved, but the page could not be refreshed. Retry refreshing the page.', 'amelia-stay'), 'bookingSaveFailed' => \__('The booking could not be created.', 'amelia-stay'), 'servicePeriodSaveFailed' => \__('The room status could not be saved.', 'amelia-stay'), 'bookingSaved' => \__('Booking created.', 'amelia-stay'), 'tentativeSaved' => \__('Tentative hold created.', 'amelia-stay'), 'servicePeriodSaved' => \__('Room status saved.', 'amelia-stay'), 'servicePeriodSavedWithConflicts' => \__('Room status saved with 1 booking conflict. | Room status saved with {count} booking conflicts.', 'amelia-stay'), 'changePreviewFailed' => \__('The calendar change could not be checked.', 'amelia-stay'), 'changeCommitFailed' => \__('The calendar change could not be saved.', 'amelia-stay'), 'changeInvalid' => \__('This calendar change is no longer available.', 'amelia-stay'), 'bookingMoved' => \__('{name} moved to {room} · {dates}.', 'amelia-stay'), 'bookingDatesChanged' => \__('{name} updated · {dates}.', 'amelia-stay'), 'bookingMovedAndDatesChanged' => \__('{name} moved to {room} · {dates}.', 'amelia-stay'), 'servicePeriodChanged' => \__('Room status updated for {room}.', 'amelia-stay'), 'undoAction' => \__('Undo', 'amelia-stay'), 'undoSaved' => \__('{name} moved back to {room}.', 'amelia-stay'), 'undoUnavailable' => \__('Couldn’t undo: {former} is no longer available. The booking remains in {current}.', 'amelia-stay'), 'concurrentChange' => \__('This booking was changed by someone else. Reloading the calendar.', 'amelia-stay'), 'checkedOutLocked' => \__('Checked-out bookings can’t be moved.', 'amelia-stay'), 'cancelledLocked' => \__('Cancelled bookings can’t be moved.', 'amelia-stay'), 'noShowLocked' => \__('No-show bookings can’t be moved.', 'amelia-stay'));
    }
}
