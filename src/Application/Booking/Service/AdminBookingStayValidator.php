<?php

/**
 * Shared property-local stay-date validation for admin booking flows.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Booking\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\BookingException;
use DateTimeImmutable;
use DateTimeZone;
/**
 * Validates date-only hotel stays against a property's operational calendar.
 */
final class AdminBookingStayValidator
{
    /**
     * Absolute safety limit shared with availability search.
     */
    public const MAX_NIGHTS = 90;
    /**
     * Parse and strictly validate one date-only hotel value.
     *
     * @param string $value Calendar date in Y-m-d format.
     * @param string $field Source field for error context.
     *
     * @throws BookingException When the date is invalid or normalizes to another day.
     */
    public static function parse_hotel_date(string $value, string $field = 'date'): DateTimeImmutable
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value, new DateTimeZone('UTC'));
        $errors = (array) DateTimeImmutable::getLastErrors();
        if (\false === $date || $date->format('Y-m-d') !== $value || 0 < (int) ($errors['warning_count'] ?? 0) + (int) ($errors['error_count'] ?? 0)) {
            $exception = new BookingException('Booking dates must use Y-m-d format.', 'ameliastay_booking_invalid_dates', 422, array('field' => $field));
            throw $exception;
        }
        return $date;
    }
    /**
     * Validate a stay in the property timezone.
     *
     * @param DateTimeImmutable      $check_in    Inclusive arrival hotel date.
     * @param DateTimeImmutable      $check_out   Exclusive departure hotel date.
     * @param string                 $timezone    Property IANA timezone.
     * @param DateTimeImmutable|null $current_utc Testable current instant.
     *
     * @throws BookingException When the stay dates are invalid.
     */
    public function validate(DateTimeImmutable $check_in, DateTimeImmutable $check_out, string $timezone, ?DateTimeImmutable $current_utc = null): void
    {
        $property_timezone = $this->timezone($timezone);
        $local_check_in = new DateTimeImmutable($check_in->format('Y-m-d'), $property_timezone);
        $local_check_out = new DateTimeImmutable($check_out->format('Y-m-d'), $property_timezone);
        $now = $current_utc ?? new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $today = $now->setTimezone($property_timezone)->setTime(0, 0, 0);
        if ($local_check_in < $today) {
            throw new BookingException(\esc_html__('Check-in date cannot be in the past for the property timezone.', 'amelia-stay'), 'ameliastay_booking_past_check_in', 422, array('timezone' => \esc_attr($timezone), 'today' => \esc_attr($today->format('Y-m-d')), 'violations' => array(array('code' => 'ameliastay_booking_past_check_in', 'stay_date' => \esc_attr($local_check_in->format('Y-m-d')), 'detail' => array('timezone' => \esc_attr($timezone), 'today' => \esc_attr($today->format('Y-m-d')))))));
        }
        if ($local_check_out <= $local_check_in) {
            throw new BookingException(\esc_html__('Check-out must be after check-in.', 'amelia-stay'), 'ameliastay_booking_invalid_dates', 422, array('violations' => array(array('code' => 'ameliastay_booking_invalid_dates', 'stay_date' => null, 'detail' => array()))));
        }
        $nights = (int) $local_check_in->diff($local_check_out)->days;
        if ($nights > self::MAX_NIGHTS) {
            throw new BookingException(\sprintf(
                /* translators: %d: maximum allowed stay nights. */
                \esc_html__('A booking cannot exceed %d nights.', 'amelia-stay'),
                \absint(self::MAX_NIGHTS)
            ), 'ameliastay_booking_max_nights_exceeded', 422, array('max_nights' => \absint(self::MAX_NIGHTS), 'requested_nights' => \absint($nights), 'violations' => array(array('code' => 'ameliastay_booking_max_nights_exceeded', 'stay_date' => \esc_attr($local_check_in->format('Y-m-d')), 'detail' => array('max_nights' => \absint(self::MAX_NIGHTS), 'requested_nights' => \absint($nights))))));
        }
    }
    /**
     * Build a validated property timezone.
     *
     * @param string $timezone Property IANA timezone identifier.
     *
     * @throws BookingException When the configured timezone is invalid.
     */
    private function timezone(string $timezone): DateTimeZone
    {
        try {
            return new DateTimeZone($timezone);
        } catch (\Throwable $exception) {
            throw new BookingException(\esc_html__('The property timezone is invalid.', 'amelia-stay'), 'ameliastay_property_timezone_invalid', 422, array('timezone' => \esc_attr($timezone)));
        }
    }
}
