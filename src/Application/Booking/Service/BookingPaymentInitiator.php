<?php

/**
 * Booking payment initiation helper.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Booking\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Booking\Command\BookingRequest;
use AmeliaStay\Application\Payment\Service\PaymentService;
use AmeliaStay\Application\Payment\DTO\BookingPaymentContext;
use AmeliaStay\Domain\Booking\Entity\Booking;
use AmeliaStay\Domain\Booking\ValueObject\BookingConfirmationToken;
use AmeliaStay\Domain\Exception\PaymentException;
use AmeliaStay\Domain\Payment\ValueObject\PaymentIntentResult;
use AmeliaStayVendor\Psr\Log\LoggerInterface;
/**
 * Starts the online payment of a newly created booking with the registered gateway the guest chose,
 * always in the booking currency.
 */
final class BookingPaymentInitiator
{
    /**
     * Start online payment for the booking when gateway config is present.
     *
     * @param Booking                       $booking         Persisted booking.
     * @param BookingRequest                $request         Checkout request.
     * @param PaymentService|null           $payment_service Payment service with runtime gateway resolution.
     * @param string|null                   $payment_method Selected method from the booking transaction.
     * @param BookingConfirmationToken|null $confirmation_token Booking confirmation secret.
     * @param string|null                   $return_page_url Validated guest return page.
     * @param LoggerInterface|null          $logger Safe URL-length diagnostics.
     * @throws PaymentException When the selected gateway has no registered initiator.
     */
    public static function initiate_for_booking(Booking $booking, BookingRequest $request, ?PaymentService $payment_service, ?string $payment_method, ?BookingConfirmationToken $confirmation_token = null, ?string $return_page_url = null, ?LoggerInterface $logger = null): ?PaymentIntentResult
    {
        $amount = $booking->financials->get_deposit_amount_cents();
        $options = null === $payment_method ? null : $request->payment_methods->get($payment_method);
        if (null === $payment_service || null === $options || 0 === $amount) {
            return null;
        }
        $descriptor = $payment_service->gateway_registry()->get((string) $payment_method);
        $initiate = ($nullsafeVariable1 = $descriptor) ? $nullsafeVariable1->checkout->initiate : null;
        if (null === $initiate) {
            throw new PaymentException(\esc_html__('Payment gateway is not configured.', 'amelia-stay'), 'ameliastay_payment_gateway_not_configured', 422);
        }
        return $initiate(new BookingPaymentContext($booking, $request, $payment_service, $options, $confirmation_token, $return_page_url, $logger));
    }
    /**
     * Charge the card or wallet token the guest's browser got from Square.
     *
     * @param BookingPaymentContext $context Frozen checkout inputs.
     */
    public static function initiate_square(BookingPaymentContext $context): PaymentIntentResult
    {
        return \AmeliaStay\Application\Booking\Service\SquarePaymentInitiator::initiate($context);
    }
}
