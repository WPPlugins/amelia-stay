<?php

/**
 * Pure gateway selection for a frozen booking amount.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Booking\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Booking\Command\EnabledPaymentMethods;
use AmeliaStay\Application\Payment\Service\PaymentAmountTooSmall;
use AmeliaStay\Application\Payment\Service\PaymentGatewayRegistry;
use AmeliaStay\Domain\Exception\BookingException;
/** Select one enabled method or require an explicit guest choice. */
final class BookingPaymentMethodSelector
{
    /**
     * Select a method that can take the amount due now, before the booking is saved.
     *
     * @param EnabledPaymentMethods  $methods          Enabled methods.
     * @param string|null            $chosen           Guest choice.
     * @param int                    $amount_due_cents Frozen policy amount.
     * @param string                 $currency         Booking (property) currency.
     * @param PaymentGatewayRegistry $gateways Registered gateways.
     * @throws BookingException When the choice is unavailable or required, or the amount is below the method's minimum.
     */
    public static function select_chargeable(EnabledPaymentMethods $methods, ?string $chosen, int $amount_due_cents, string $currency, PaymentGatewayRegistry $gateways): ?string
    {
        $method = self::select($methods, $chosen, $amount_due_cents);
        PaymentAmountTooSmall::assert_chargeable($method, $amount_due_cents, $currency, $gateways);
        return $method;
    }
    /**
     * Select a method after the policy amount is known, inside the booking transaction.
     *
     * @param EnabledPaymentMethods $methods          Enabled methods.
     * @param string|null           $chosen           Guest choice.
     * @param int                   $amount_due_cents Frozen policy amount.
     * @throws BookingException When the choice is unavailable or required.
     */
    public static function select(EnabledPaymentMethods $methods, ?string $chosen, int $amount_due_cents): ?string
    {
        $names = $methods->names();
        if (null !== $chosen && !$methods->has($chosen)) {
            $exception = new BookingException(\__('The selected payment method is not enabled.', 'amelia-stay'), 'ameliastay_payment_method_not_enabled', 422, array('payment_method' => $chosen, 'enabled_methods' => $names));
            throw $exception;
        }
        if (0 === $amount_due_cents || array() === $names) {
            return null;
        }
        if (null !== $chosen) {
            return $chosen;
        }
        if (1 === \count($names)) {
            return $names[0];
        }
        $exception = new BookingException(\__('Choose a payment method to complete the booking.', 'amelia-stay'), 'ameliastay_payment_method_required', 422, array('enabled_methods' => $names));
        throw $exception;
    }
}
