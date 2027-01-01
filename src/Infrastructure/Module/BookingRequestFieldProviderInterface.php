<?php

/**
 * Optional module contract: booking request fields the module owns.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Module;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\WP\Rest\Booking\Request\BookingRequestField;
/**
 * A module that implements it adds fields to the guest and staff booking requests of the blog it
 * is accepted on. It is a separate interface, so modules that add no field need no change.
 */
interface BookingRequestFieldProviderInterface
{
    /**
     * Fields the module reads from a booking request.
     *
     * @return list<BookingRequestField>
     */
    public function booking_request_fields(): array;
}
