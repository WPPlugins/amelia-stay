<?php

/**
 * Domain exception mapping helper.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\WP\Error;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\BookingException;
use AmeliaStay\Domain\Exception\ConfigurationException;
use AmeliaStay\Domain\Exception\DomainException;
use AmeliaStay\Domain\Exception\FinanceException;
use AmeliaStay\Domain\Exception\PaymentException;
use AmeliaStay\Domain\Exception\PricingException;
use AmeliaStay\Domain\Exception\PropertyException;
use AmeliaStay\Domain\Exception\RestrictionException;
use AmeliaStay\Domain\Exception\AccommodationException;
use AmeliaStay\Domain\Exception\AccommodationTypeException;
/**
 * Centralized mapping for domain exception metadata.
 */
final class DomainExceptionMapper
{
    /**
     * Return HTTP status for a domain exception.
     *
     * @param DomainException $exception Domain exception.
     */
    public static function to_status(DomainException $exception): int
    {
        $status = $exception->get_http_status();
        if ($status >= 400 && $status <= 599) {
            return $status;
        }
        if ($exception instanceof BookingException) {
            return 409;
        }
        if ($exception instanceof PricingException) {
            return 422;
        }
        if ($exception instanceof RestrictionException) {
            return 422;
        }
        if ($exception instanceof PaymentException) {
            return 502;
        }
        if ($exception instanceof ConfigurationException) {
            return 500;
        }
        return 400;
    }
    /**
     * Return machine-readable code for a domain exception.
     *
     * @param DomainException $exception Domain exception.
     */
    public static function to_error_code(DomainException $exception): string
    {
        $code = $exception->get_error_code();
        if ('' !== $code) {
            return $code;
        }
        return self::fallback_error_code($exception);
    }
    /**
     * Default codes when the exception carries an empty machine code.
     *
     * @param DomainException $exception Domain exception.
     */
    private static function fallback_error_code(DomainException $exception): string
    {
        switch (\true) {
            case $exception instanceof BookingException:
                return 'ameliastay_booking_conflict';
            case $exception instanceof FinanceException:
                return 'ameliastay_finance_error';
            case $exception instanceof PricingException:
                return 'ameliastay_pricing_error';
            case $exception instanceof PropertyException:
                return 'ameliastay_property_invalid_field';
            case $exception instanceof RestrictionException:
                return 'ameliastay_restriction_validation_failed';
            case $exception instanceof AccommodationTypeException:
                return 'ameliastay_accommodation_type_invalid_field';
            case $exception instanceof AccommodationException:
                return 'ameliastay_accommodation_invalid_field';
            case $exception instanceof PaymentException:
                return 'ameliastay_payment_error';
            case $exception instanceof ConfigurationException:
                return 'ameliastay_configuration_error';
            default:
                return 'ameliastay_domain_error';
        }
    }
    /**
     * Return structured data payload for a domain exception.
     *
     * @param DomainException $exception Domain exception.
     *
     * @return array<string,mixed>
     */
    public static function to_data(DomainException $exception): array
    {
        $data = $exception->get_data();
        if (isset($data['conflicting_numbers']) && \is_array($data['conflicting_numbers'])) {
            $sanitized = array();
            foreach ($data['conflicting_numbers'] as $value) {
                $sanitized[] = \sanitize_text_field((string) $value);
            }
            $data['conflicting_numbers'] = $sanitized;
        }
        return $data;
    }
}
