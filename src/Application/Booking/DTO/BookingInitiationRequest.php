<?php

/**
 * Public booking initiation request.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Booking\DTO;

defined( 'ABSPATH' ) || exit;

use DateTimeImmutable;
/**
 * Request DTO for public quote + session lock creation.
 */
final class BookingInitiationRequest
{
    /**
     * @var int
     */
    public int $property_id;
    /**
     * @var int
     */
    public int $accommodation_type_id;
    /**
     * @var int
     */
    public int $rate_plan_id;
    /**
     * @var DateTimeImmutable
     */
    public DateTimeImmutable $check_in;
    /**
     * @var DateTimeImmutable
     */
    public DateTimeImmutable $check_out;
    /**
     * @var int
     */
    public int $adults;
    /**
     * @var int
     */
    public int $children;
    /**
     * @var BookingInitiationQuoteOptions
     */
    public \AmeliaStay\Application\Booking\DTO\BookingInitiationQuoteOptions $quote_options;
    /**
     * @var PreviousCheckout|null
     */
    public ?\AmeliaStay\Application\Booking\DTO\PreviousCheckout $previous_checkout = null;
    /**
     * Constructor.
     *
     * @param int                           $property_id  Property id.
     * @param int                           $accommodation_type_id Accommodation type id.
     * @param int                           $rate_plan_id Rate plan id; 0 when the guest did not choose a plan; the service picks one.
     * @param DateTimeImmutable             $check_in     Check-in date.
     * @param DateTimeImmutable             $check_out    Check-out date.
     * @param int                           $adults       Adults.
     * @param int                           $children     Children.
     * @param BookingInitiationQuoteOptions $quote_options Optional quote context.
     * @param PreviousCheckout|null         $previous_checkout Session token of the hold this session already has (the new hold replaces it), and the pending booking it abandons.
     */
    public function __construct(int $property_id, int $accommodation_type_id, int $rate_plan_id, DateTimeImmutable $check_in, DateTimeImmutable $check_out, int $adults, int $children, ?\AmeliaStay\Application\Booking\DTO\BookingInitiationQuoteOptions $quote_options = null, ?\AmeliaStay\Application\Booking\DTO\PreviousCheckout $previous_checkout = null)
    {
        $quote_options ??= new \AmeliaStay\Application\Booking\DTO\BookingInitiationQuoteOptions();
        $this->property_id = $property_id;
        $this->accommodation_type_id = $accommodation_type_id;
        $this->rate_plan_id = $rate_plan_id;
        $this->check_in = $check_in;
        $this->check_out = $check_out;
        $this->adults = $adults;
        $this->children = $children;
        $this->quote_options = $quote_options;
        $this->previous_checkout = $previous_checkout;
    }
}
