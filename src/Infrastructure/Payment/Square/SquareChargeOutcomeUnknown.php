<?php

/**
 * Marks a Square charge whose outcome is unknown.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Payment\Square;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\PaymentException;
/**
 * Previous exception of the checkout error when no Square answer said whether the payment was
 * made. The guest still gets ameliastay_square_payment_failed; this only tells the payment flow
 * to keep the attempt and the booking pending (SquareAdapter::charge_outcome_unknown()).
 */
final class SquareChargeOutcomeUnknown extends \RuntimeException
{
    /**
     * Whether a charge failure leaves it unknown if the money was taken: the failure carries this
     * marker, or it is not a gateway error at all (the request died somewhere unexpected).
     *
     * @param \Throwable $failure What the charge threw.
     */
    public static function marks(\Throwable $failure): bool
    {
        return !$failure instanceof PaymentException || $failure->getPrevious() instanceof self;
    }
}
