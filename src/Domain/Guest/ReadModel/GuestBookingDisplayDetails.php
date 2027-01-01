<?php

/**
 * Display fields for guest booking history rows.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Guest\ReadModel;

defined( 'ABSPATH' ) || exit;

/**
 * Optional labels used by admin booking history UI.
 */
final class GuestBookingDisplayDetails
{
    /**
     * @var string|null
     */
    public ?string $property_name = null;
    /**
     * @var string|null
     */
    public ?string $accommodation_type_name = null;
    /**
     * @var string|null
     */
    public ?string $booking_number = null;
    /**
     * @var string|null
     */
    public ?string $currency = null;
    /**
     * @var string|null
     */
    public ?string $property_timezone = null;
    /**
     * Constructor.
     *
     * @param string|null $property_name  Property name.
     * @param string|null $accommodation_type_name Accommodation type name.
     * @param string|null $booking_number Booking number.
     * @param string|null $currency       Booking currency.
     * @param string|null $property_timezone Property timezone.
     */
    public function __construct(?string $property_name = null, ?string $accommodation_type_name = null, ?string $booking_number = null, ?string $currency = null, ?string $property_timezone = null)
    {
        $this->property_name = $property_name;
        $this->accommodation_type_name = $accommodation_type_name;
        $this->booking_number = $booking_number;
        $this->currency = $currency;
        $this->property_timezone = $property_timezone;
    }
}
