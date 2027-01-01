<?php

/**
 * Square booking payment initiation.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Booking\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Booking\Command\SquareBookingOptions;
use AmeliaStay\Application\Payment\DTO\BookingPaymentContext;
use AmeliaStay\Domain\Payment\ValueObject\PaymentIntentResult;
/** Charges the browser token through the registered Square adapter. */
final class SquarePaymentInitiator
{
    /**
     * Start the Square charge using unchanged checkout metadata.
     *
     * @param BookingPaymentContext $context Frozen checkout inputs.
     */
    public static function initiate(BookingPaymentContext $context): PaymentIntentResult
    {
        $booking = $context->booking;
        $amount = $context->amount;
        $type = $context->type;
        $payment_service = $context->payments;
        $square = $context->options_for(SquareBookingOptions::class);
        return $payment_service->initiate_payment((int) $booking->id, $booking->property_id, $amount, \strtolower($booking->financials->get_currency()), $type, $square->credentials, array(
            // Charged at once; a declined card fails the checkout (SquareAdapter).
            'source_id' => (string) $square->source_id,
            'verification_token' => (string) $square->verification_token,
        ), 'square');
    }
}
