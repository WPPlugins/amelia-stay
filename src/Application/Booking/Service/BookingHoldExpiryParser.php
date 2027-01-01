<?php

/**
 * Strict booking hold-expiry parsing.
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
 * Enforces the admin booking ISO-8601 contract before date construction.
 */
final class BookingHoldExpiryParser
{
    /**
     * Parse an optional hold expiry into UTC.
     *
     * @param string|null $value Date-time value.
     *
     * @throws BookingException When the value is invalid.
     */
    public static function parse(?string $value): ?DateTimeImmutable
    {
        if (null === $value) {
            return null;
        }
        if (!self::matches_iso_contract($value)) {
            throw self::invalid_expiry();
        }
        $normalized = 'Z' === \substr($value, -1) ? \substr($value, 0, -1) . '+00:00' : $value;
        $format = \false !== \strpos($normalized, '.') ? '!Y-m-d\TH:i:s.uP' : '!Y-m-d\TH:i:sP';
        $expiry = DateTimeImmutable::createFromFormat($format, $normalized);
        $errors = DateTimeImmutable::getLastErrors();
        if (\false === $expiry || self::has_parse_errors($errors)) {
            throw self::invalid_expiry();
        }
        return $expiry->setTimezone(new DateTimeZone('UTC'));
    }
    /**
     * Require a complete ISO-8601 date-time with a timezone.
     *
     * @param string $value Date-time value.
     */
    private static function matches_iso_contract(string $value): bool
    {
        return 1 === \preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:\.\d{1,6})?(?:Z|[+-]\d{2}:\d{2})$/D', $value);
    }
    /**
     * Whether createFromFormat reported warnings or errors.
     *
     * @param array<string, int|array<int, string>>|false $errors Parser errors.
     */
    private static function has_parse_errors($errors): bool
    {
        return \is_array($errors) && ($errors['warning_count'] > 0 || $errors['error_count'] > 0);
    }
    /**
     * Build the established validation exception.
     */
    private static function invalid_expiry(): BookingException
    {
        return new BookingException('Hold expiry is invalid.', 'ameliastay_booking_invalid_hold_expiry', 422, array());
    }
}
