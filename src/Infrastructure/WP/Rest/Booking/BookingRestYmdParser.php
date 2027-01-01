<?php

/**
 * Parse Y-m-d REST parameters into date-only immutables.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Rest\Booking;

defined( 'ABSPATH' ) || exit;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
/**
 * Shared parser for admin booking JSON and query parameters.
 */
final class BookingRestYmdParser
{
    /**
     * Parse Y-m-d into a date-only immutable in the given zone.
     *
     * @param string       $value Raw date.
     * @param DateTimeZone $tz    Zone.
     *
     * @return DateTimeImmutable
     *
     * @throws InvalidArgumentException When invalid.
     */
    public static function parse_date_only(string $value, DateTimeZone $tz): DateTimeImmutable
    {
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $value, $tz);
        $errors = DateTimeImmutable::getLastErrors();
        $has_issues = \is_array($errors) && ($errors['warning_count'] > 0 || $errors['error_count'] > 0);
        if (\false === $parsed || $has_issues || $parsed->format('Y-m-d') !== $value) {
            throw new InvalidArgumentException(\sprintf(
                /* translators: %s: invalid date string. */
                \esc_html__('Invalid date format: %s. Expected Y-m-d.', 'amelia-stay'),
                \esc_html($value)
            ));
        }
        return $parsed->setTime(0, 0);
    }
}
