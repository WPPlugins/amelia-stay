<?php

/**
 * Calendar booking drawer payment translations.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\WP\Translations\Pages\Calendar;

defined( 'ABSPATH' ) || exit;

/** Labels for the Payment card of the booking drawer. */
final class CalendarBookingDrawerPaymentLabels
{
    /**
     * Return translated payment card labels.
     *
     * @return array<string,mixed>
     */
    public static function all(): array
    {
        return array(
            'title' => \__('Payment', 'amelia-stay'),
            'balanceDue' => \__('Balance due', 'amelia-stay'),
            'refundDue' => \__('Refund due', 'amelia-stay'),
            'refunded' => \__('Refunded', 'amelia-stay'),
            'adjustments' => \__('Adjustments', 'amelia-stay'),
            'owedToGuest' => \__('Owed to the guest', 'amelia-stay'),
            'settled' => \__('Settled', 'amelia-stay'),
            'dueOnArrival' => \__('Due on arrival', 'amelia-stay'),
            'dueByDate' => \__('Due by {date}', 'amelia-stay'),
            'deposit' => \__('Deposit', 'amelia-stay'),
            /* translators: {policy}: booking policy name. */
            'depositWithPolicy' => \__('Deposit · {policy}', 'amelia-stay'),
            'depositDue' => \__('Deposit due', 'amelia-stay'),
            'remainingBalance' => \__('Remaining balance', 'amelia-stay'),
            'atProperty' => \__('At the property', 'amelia-stay'),
            /* translators: {amount}: formatted amount. */
            'depositOutstanding' => \__('{amount} deposit due', 'amelia-stay'),
            'states' => array('unpaid' => \__('Unpaid', 'amelia-stay'), 'paymentPending' => \__('Payment pending', 'amelia-stay'), 'depositDue' => \__('Deposit due', 'amelia-stay'), 'depositHeld' => \__('Deposit held', 'amelia-stay'), 'partiallyPaid' => \__('Partially paid', 'amelia-stay'), 'noPayment' => \__('No payment', 'amelia-stay'), 'paidInFull' => \__('Paid', 'amelia-stay'), 'refundDue' => \__('Refund due', 'amelia-stay'), 'refunded' => \__('Refunded', 'amelia-stay')),
            'roomSubtotalWithLos' => \__('{subtotal} · {discount}', 'amelia-stay'),
            'roomSubtotalCoupon' => array(
                /* translators: {subtotal}: "Accommodation subtotal" label, {code}: coupon code. */
                'only' => \__('{subtotal} · coupon {code}', 'amelia-stay'),
                /* translators: {subtotal}: "Accommodation subtotal" label, {discount}: length-of-stay discount caption, {code}: coupon code. */
                'withLos' => \__('{subtotal} · {discount}, coupon {code}', 'amelia-stay'),
            ),
            'roomSubtotal' => \__('Accommodation subtotal', 'amelia-stay'),
            'extras' => \__('Extras', 'amelia-stay'),
            'addedTaxesAndFees' => \__('Added taxes & fees', 'amelia-stay'),
            'total' => \__('Total', 'amelia-stay'),
            'originalTotal' => \__('Original total', 'amelia-stay'),
            'cancellationFee' => \__('Cancellation fee', 'amelia-stay'),
            'noShowFee' => \__('No-show fee', 'amelia-stay'),
            'paid' => \__('Paid', 'amelia-stay'),
            'showPricingBreakdown' => \__('Show pricing breakdown', 'amelia-stay'),
            'hidePricingBreakdown' => \__('Hide pricing breakdown', 'amelia-stay'),
        );
    }
}
