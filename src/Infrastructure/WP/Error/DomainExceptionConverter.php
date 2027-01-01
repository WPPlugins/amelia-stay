<?php

/**
 * Domain exception conversion helpers.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\WP\Error;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\DomainException;
use WP_Error;
/**
 * Converts typed domain exceptions into WordPress-facing structures.
 */
final class DomainExceptionConverter
{
    /**
     * Convert a domain exception to WP_Error.
     *
     * @param DomainException $exception Domain exception.
     */
    public static function to_wp_error(DomainException $exception): WP_Error
    {
        return new WP_Error(\AmeliaStay\Infrastructure\WP\Error\DomainExceptionMapper::to_error_code($exception), self::message($exception), array('status' => \AmeliaStay\Infrastructure\WP\Error\DomainExceptionMapper::to_status($exception), 'data' => \AmeliaStay\Infrastructure\WP\Error\DomainExceptionMapper::to_data($exception)));
    }
    /**
     * Convert a domain exception to one REST error item.
     *
     * @param DomainException $exception Domain exception.
     *
     * @return array<string,mixed>
     */
    public static function to_rest_error_item(DomainException $exception): array
    {
        return array('code' => \AmeliaStay\Infrastructure\WP\Error\DomainExceptionMapper::to_error_code($exception), 'message' => self::message($exception), 'data' => \AmeliaStay\Infrastructure\WP\Error\DomainExceptionMapper::to_data($exception));
    }
    /**
     * Localize and escape an exception message for WordPress output.
     *
     * @param DomainException $exception Domain exception.
     */
    public static function message(DomainException $exception): string
    {
        if ('Pricing operation is invalid.' === $exception->getMessage()) {
            $data = \AmeliaStay\Infrastructure\WP\Error\DomainExceptionMapper::to_data($exception);
            return \AmeliaStay\Infrastructure\WP\Error\PricingErrorMessages::for_reason((string) ($data['reason'] ?? ''), \sanitize_key((string) ($data['field'] ?? '')));
        }
        return self::message_text($exception->getMessage());
    }
    /**
     * Translate a known application message and safely escape unknown fallbacks.
     *
     * @param string $message Application message.
     */
    public static function message_text(string $message): string
    {
        $creation_failure_prefix = 'Booking creation failed: ';
        if (0 === \strpos($message, $creation_failure_prefix)) {
            return \sprintf(
                /* translators: %s: escaped underlying error message. */
                \esc_html__('Booking creation failed: %s', 'amelia-stay'),
                \substr($message, \strlen($creation_failure_prefix))
            );
        }
        if (1 === \preg_match('/\ADate range must not exceed (\d+) days\.\z/', $message, $range)) {
            return \sprintf(
                /* translators: %d: maximum number of days in one request. */
                \esc_html__('Date range must not exceed %d days.', 'amelia-stay'),
                \absint($range[1])
            );
        }
        return \AmeliaStay\Infrastructure\WP\Error\BookingConfirmErrorMessages::translate($message) ?? self::standard_message($message);
    }
    /**
     * Translate core errors and escape unknown messages.
     *
     * @param string $message Original message.
     */
    private static function standard_message(string $message): string
    {
        switch ($message) {
            case 'Property not found.':
                return \esc_html__('Property not found.', 'amelia-stay');
            case 'Accommodation type not found or not available for this property.':
                return \esc_html__('Accommodation type not found or not available for this property.', 'amelia-stay');
            case 'Invalid date format, expected Y-m-d.':
                return \esc_html__('Invalid date format, expected Y-m-d.', 'amelia-stay');
            case 'End date must be on or after start date.':
                return \esc_html__('End date must be on or after start date.', 'amelia-stay');
            case 'The amount of this payment can no longer change.':
                return \esc_html__('The amount of this payment can no longer change.', 'amelia-stay');
            case 'The amount must be greater than zero.':
                return \esc_html__('The amount must be greater than zero.', 'amelia-stay');
            case 'The captured amount cannot be negative.':
                return \esc_html__('The captured amount cannot be negative.', 'amelia-stay');
            case 'Payment method or currency is invalid.':
                return \esc_html__('Payment method or currency is invalid.', 'amelia-stay');
            case 'Amount must be greater than zero and no greater than the outstanding balance.':
                return \esc_html__('Amount must be greater than zero and no greater than the balance due.', 'amelia-stay');
            case 'This submission has already recorded a different payment. Reopen the payment dialog.':
                return \esc_html__('This submission has already recorded a different payment. Reopen the payment dialog.', 'amelia-stay');
            case 'property_id is required.':
                return \esc_html__('property_id is required.', 'amelia-stay');
            case 'booking_ids must contain unique positive integers.':
                return \esc_html__('booking_ids must contain unique positive integers.', 'amelia-stay');
            case 'Auto-assignment supports at most 250 bookings per preview.':
                return \esc_html__('Auto-assignment supports at most 250 bookings per preview.', 'amelia-stay');
            case 'The booking is not eligible for automatic room assignment.':
                return \esc_html__('The booking is not eligible for automatic room assignment.', 'amelia-stay');
            case 'Only rooms requiring manual warning review are available.':
                return \esc_html__('Only rooms requiring manual warning review are available.', 'amelia-stay');
            case 'No automatically assignable room is available.':
                return \esc_html__('No automatically assignable room is available.', 'amelia-stay');
            case 'Auto-assignment requests require unique positive booking ids and valid preview proposals.':
                return \esc_html__('Auto-assignment requests require unique positive booking ids and valid preview proposals.', 'amelia-stay');
            case 'The auto-assignment preview expired or no longer matches this request.':
                return \esc_html__('The auto-assignment preview expired or no longer matches this request.', 'amelia-stay');
            case 'Could not commit automatic room assignments.':
                return \esc_html__('Could not commit automatic room assignments.', 'amelia-stay');
            case 'accommodation_id is required and may be null.':
                return \esc_html__('accommodation_id is required and may be null.', 'amelia-stay');
            case 'accommodation_id must be a positive integer or null.':
                return \esc_html__('accommodation_id must be a positive integer or null.', 'amelia-stay');
            case 'expected_version must be a UTC timestamp returned by assignment options.':
                return \esc_html__('expected_version must be a UTC timestamp returned by assignment options.', 'amelia-stay');
            case 'Invalid target accommodation.':
                return \esc_html__('Invalid target accommodation.', 'amelia-stay');
            case 'Accommodation is invalid or inactive.':
                return \esc_html__('Accommodation is invalid or inactive.', 'amelia-stay');
            case 'Accommodation does not belong to this booking property and type.':
                return \esc_html__('Accommodation does not belong to this booking property and type.', 'amelia-stay');
            case 'The accommodation already has an assigned booking for these dates.':
                return \esc_html__('The accommodation already has an assigned booking for these dates.', 'amelia-stay');
            case 'The accommodation is out of order for these dates.':
                return \esc_html__('The accommodation is out of order for these dates.', 'amelia-stay');
            case 'The accommodation is out of service but remains sellable.':
                return \esc_html__('The accommodation is out of service but remains sellable.', 'amelia-stay');
            case 'This booking status cannot be moved or resized.':
                return \esc_html__('This booking status cannot be moved or resized.', 'amelia-stay');
            case 'The check-in date of a checked-in booking cannot be changed.':
                return \esc_html__('The check-in date of a checked-in booking cannot be changed.', 'amelia-stay');
            case 'The booking changed after preview. Review the latest calendar state.':
                return \esc_html__('The booking changed after preview. Review the latest calendar state.', 'amelia-stay');
            case 'This booking status cannot be assigned.':
                return \esc_html__('This booking status cannot be assigned.', 'amelia-stay');
            case 'The booking changed after room options were loaded. Review the latest assignment options.':
                return \esc_html__('The booking changed after room options were loaded. Review the latest assignment options.', 'amelia-stay');
            case 'Could not assign accommodation.':
                return \esc_html__('Could not assign accommodation.', 'amelia-stay');
            case 'This booking cannot be edited.':
                return \esc_html__('This booking cannot be edited.', 'amelia-stay');
            case 'A locked booking field was changed.':
                return \esc_html__('A locked booking field was changed.', 'amelia-stay');
            case 'Accommodation type and occupancy are invalid.':
                return \esc_html__('Accommodation type and occupancy are invalid.', 'amelia-stay');
            case 'Accommodation type does not belong to this property.':
                return \esc_html__('Accommodation type does not belong to this property.', 'amelia-stay');
            case 'Guest counts exceed the accommodation type capacity.':
                return \esc_html__('Guest counts exceed the accommodation type capacity.', 'amelia-stay');
            case 'Check-out must be after check-in.':
                return \esc_html__('Check-out must be after check-in.', 'amelia-stay');
            case 'Hold expiry can only be changed for tentative bookings.':
                return \esc_html__('Hold expiry can only be changed for tentative bookings.', 'amelia-stay');
            case 'Choose either a rate plan or a flat nightly override.':
                return \esc_html__('Choose either a rate plan or a flat nightly override.', 'amelia-stay');
            case 'The property timezone is invalid.':
                return \esc_html__('The property timezone is invalid.', 'amelia-stay');
            case 'Booking dates must use Y-m-d format.':
                return \esc_html__('Booking dates must use Y-m-d format.', 'amelia-stay');
            case 'Hold expiry is invalid.':
                return \esc_html__('Hold expiry is invalid.', 'amelia-stay');
            case 'The requested stay is not available.':
                return \esc_html__('The requested stay is not available.', 'amelia-stay');
            case 'No booking changes were provided.':
                return \esc_html__('No booking changes were provided.', 'amelia-stay');
            case 'Booking not found.':
                return \esc_html__('Booking not found.', 'amelia-stay');
            case 'The booking changed after preview. Review the refreshed booking.':
                return \esc_html__('The booking changed after preview. Review the refreshed booking.', 'amelia-stay');
            case 'Availability or pricing changed after preview. Review the refreshed price.':
                return \esc_html__('Availability or pricing changed after preview. Review the refreshed price.', 'amelia-stay');
            case 'Could not create the booking edit fingerprint.':
                return \esc_html__('Could not create the booking edit fingerprint.', 'amelia-stay');
            case 'Review and confirm the booking warnings before continuing.':
                return \esc_html__('Review and confirm the booking warnings before continuing.', 'amelia-stay');
            case 'This hold has expired.':
                return \esc_html__('This hold has expired.', 'amelia-stay');
            case 'Check-in is not available before the arrival date.':
                return \esc_html__('Check-in is not available before the arrival date.', 'amelia-stay');
            case 'A booking cannot be marked as a no-show before the arrival date.':
                return \esc_html__('A booking cannot be marked as a no-show before the arrival date.', 'amelia-stay');
            case 'This stay has already reached its departure date.':
                return \esc_html__('This stay has already reached its departure date.', 'amelia-stay');
            case 'Assign a room before check-in.':
                return \esc_html__('Assign a room before check-in.', 'amelia-stay');
            case 'The assigned room is no longer valid.':
                return \esc_html__('The assigned room is no longer valid.', 'amelia-stay');
            case 'The assigned room is out of order.':
                return \esc_html__('The assigned room is out of order.', 'amelia-stay');
            case 'This action is not available for the booking status.':
                return \esc_html__('This action is not available for the booking status.', 'amelia-stay');
            case 'The guest count exceeds this accommodation type capacity.':
                return \esc_html__('The guest count exceeds this accommodation type capacity.', 'amelia-stay');
            case 'No accommodation is available for the selected dates, including preparation and turnover nights.':
                return \esc_html__('No accommodation is available for the selected dates, including preparation and turnover nights.', 'amelia-stay');
            case 'A nightly rate is missing for one or more selected dates.':
                return \esc_html__('A nightly rate is missing for one or more selected dates.', 'amelia-stay');
            case 'Preparation or turnover nights conflict with an existing booking.':
                return \esc_html__('Preparation or turnover nights conflict with an existing booking.', 'amelia-stay');
            case 'The stay is shorter than the minimum length of stay for the arrival date.':
                return \esc_html__('The stay is shorter than the minimum length of stay for the arrival date.', 'amelia-stay');
            case 'The stay exceeds the maximum length of stay for the arrival date.':
                return \esc_html__('The stay exceeds the maximum length of stay for the arrival date.', 'amelia-stay');
            case 'Check-in is closed on the selected arrival date.':
                return \esc_html__('Check-in is closed on the selected arrival date.', 'amelia-stay');
            case 'Check-out is closed on the selected departure date.':
                return \esc_html__('Check-out is closed on the selected departure date.', 'amelia-stay');
            case 'The selected rate plan is closed for one or more stay dates.':
                return \esc_html__('The selected rate plan is closed for one or more stay dates.', 'amelia-stay');
            case 'The requested stay is no longer available.':
                return \esc_html__('The requested stay is no longer available.', 'amelia-stay');
            case 'The selected rate plan is not valid for this stay.':
                return \esc_html__('The selected rate plan is not valid for this stay.', 'amelia-stay');
            case 'Inconsistent extra amounts.':
                return \esc_html__('Inconsistent extra amounts.', 'amelia-stay');
            default:
                return \esc_html(self::other_text($message));
        }
    }
    /**
     * Text of an error this plugin does not throw.
     *
     * @param string $message Original message.
     */
    private static function other_text(string $message): string
    {
        /**
         * Filters the text of an error another plugin threw through Amelia Stay.
         *
         * @param string $message Message of the exception, not escaped.
         */
        return (string) \apply_filters('ameliastay_error_text', $message);
    }
}
