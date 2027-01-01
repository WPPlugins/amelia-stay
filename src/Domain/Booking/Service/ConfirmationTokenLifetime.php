<?php

/**
 * Calendar-date lifetime of a booking confirmation link.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Booking\Service;

defined( 'ABSPATH' ) || exit;

use DateTimeImmutable;
/** Stay dates are property-local calendar dates, never UTC instants. */
final class ConfirmationTokenLifetime
{
    /** Last accessible calendar day follows check-out by this many days. */
    public const DAYS_AFTER_CHECK_OUT = 30;
    /**
     * Check the inclusive local calendar deadline.
     *
     * @param DateTimeImmutable $check_out Stored departure date.
     * @param DateTimeImmutable $property_today Today in the property timezone.
     */
    public function is_open(DateTimeImmutable $check_out, DateTimeImmutable $property_today): bool
    {
        return $property_today->format('Y-m-d') <= $check_out->modify('+' . self::DAYS_AFTER_CHECK_OUT . ' days')->format('Y-m-d');
    }
}
