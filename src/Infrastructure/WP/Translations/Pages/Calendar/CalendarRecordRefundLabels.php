<?php

/**
 * Calendar record refund translations.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\WP\Translations\Pages\Calendar;

defined( 'ABSPATH' ) || exit;

/** Labels for recording money already returned to the guest (AMST-184). */
final class CalendarRecordRefundLabels
{
    /**
     * Return translated form labels.
     *
     * @return array<string, string>
     */
    public static function all(): array
    {
        return array('title' => \__('Record refund', 'amelia-stay'), 'recordAmount' => \__('Record refund {amount}', 'amelia-stay'), 'subtitle' => \__('{guest} · #{number}', 'amelia-stay'), 'paid' => \__('Paid', 'amelia-stay'), 'refundable' => \__('Refundable on this payment', 'amelia-stay'), 'refundDue' => \__('Refund due on booking', 'amelia-stay'), 'payment' => \__('Payment', 'amelia-stay'), 'paymentOption' => \__('{method} · {amount} · {date}', 'amelia-stay'), 'amount' => \__('Amount', 'amelia-stay'), 'method' => \__('Method', 'amelia-stay'), 'cash' => \__('Cash', 'amelia-stay'), 'externalTerminal' => \__('External terminal', 'amelia-stay'), 'bankTransfer' => \__('Bank transfer', 'amelia-stay'), 'refundedOn' => \__('Refunded on', 'amelia-stay'), 'reference' => \__('Reference (optional)', 'amelia-stay'), 'note' => \__('Note (optional)', 'amelia-stay'), 'refundDueAfter' => \__('Refund due after', 'amelia-stay'), 'balanceDueAfter' => \__('Balance due after', 'amelia-stay'), 'settlesNotice' => \__('Nothing more is due to the guest.', 'amelia-stay'), 'remainingNotice' => \__('{amount} stays due to the guest. Record another refund when the rest is returned.', 'amelia-stay'), 'reopensNotice' => \__('The booking will show {amount} as balance due again.', 'amelia-stay'), 'enterAmountNotice' => \__('Enter a valid amount to see what the refund changes.', 'amelia-stay'), 'gatewayNotice' => \__('Records money already returned to the guest. Nothing is sent to the gateway.', 'amelia-stay'), 'paymentsFailed' => \__('Could not load refundable payments. Retry before recording this refund.', 'amelia-stay'), 'noPayments' => \__('No cash, terminal or bank transfer payment on this booking has money left to refund.', 'amelia-stay'), 'invalidAmount' => \__('Enter an amount greater than zero and no greater than the refundable balance.', 'amelia-stay'), 'saveFailed' => \__('Could not record or refresh the refund. Retry with the same details to avoid recording it twice.', 'amelia-stay'), 'saved' => \__('Refund recorded.', 'amelia-stay'));
    }
}
