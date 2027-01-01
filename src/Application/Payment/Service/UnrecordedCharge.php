<?php

/**
 * A gateway charge whose payment row was not saved.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Payment\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\PaymentException;
use AmeliaStay\Domain\Payment\Port\PaymentGatewayInterface;
use AmeliaStay\Domain\Payment\ValueObject\PaymentIntentResult;
use AmeliaStay\Domain\Payment\ValueObject\PaymentStatus;
/**
 * Gives back a charge the checkout can no longer record.
 */
final class UnrecordedCharge
{
    /**
     * A gateway that charged at once (Square) must not keep money for a checkout that is
     * discarded because its payment row was not saved: refund it, and keep the charge
     * reference on the error when the refund fails too.
     *
     * @param PaymentGatewayInterface $gateway   Gateway that made the payment.
     * @param PaymentIntentResult     $result    Payment the gateway made.
     * @param \Throwable              $exception Why the payment row was not saved.
     */
    public static function compensate(PaymentGatewayInterface $gateway, PaymentIntentResult $result, \Throwable $exception): \Throwable
    {
        // A completed bank debit has no charge ID (it does not confirm a booking) but the money was taken.
        if (null === $result->charge_id && !$result->completed) {
            return $exception;
        }
        $reference = array('gateway' => $gateway->get_gateway_name(), 'payment_id' => $result->payment_intent_id);
        try {
            $refund = $gateway->refund($result->payment_intent_id, null, $result->currency, 'unrecorded|' . $result->payment_intent_id);
        } catch (\Throwable $refund_failure) {
            return self::unrecorded($reference + array('refund_error' => $refund_failure->getMessage()), $exception);
        }
        // A refund that is pending or failed has not given the money back: keep both references.
        if (PaymentStatus::Refunded() !== $refund->resulting_status) {
            return self::unrecorded($reference + array('refund_id' => $refund->refund_id, 'refund_status' => $refund->resulting_status->value), $exception);
        }
        return $exception;
    }
    /**
     * Error for a charge that was neither recorded nor given back.
     *
     * @param array<string, string> $data      Charge and refund references.
     * @param \Throwable            $exception Why the payment row was not saved.
     */
    private static function unrecorded(array $data, \Throwable $exception): PaymentException
    {
        return new PaymentException(\esc_html__('The payment was taken but could not be recorded or refunded.', 'amelia-stay'), 'ameliastay_payment_unrecorded_charge', 500, $data, $exception);
    }
}
