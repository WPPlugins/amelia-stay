<?php

/**
 * Cancel booking / Mark as no-show financial preview translations (AMST-143).
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\WP\Translations\Pages\Calendar;

defined( 'ABSPATH' ) || exit;

/** Labels for the fee, refund and amount-due summary in the cancel and no-show dialogs. */
final class CalendarSettlementPreviewLabels
{
    /**
     * Return translated preview labels.
     *
     * @return array<string, mixed>
     */
    public static function all(): array
    {
        return array('matchedRule' => \__('Matched rule', 'amelia-stay'), 'calculating' => \__('Calculating fee…', 'amelia-stay'), 'emptyAmount' => \__('—', 'amelia-stay'), 'paidSoFar' => \__('Paid so far', 'amelia-stay'), 'cancellationFee' => \__('Cancellation fee', 'amelia-stay'), 'noShowFee' => \__('No-show fee', 'amelia-stay'), 'refund' => \__('Refund', 'amelia-stay'), 'amountDue' => \__('Amount due', 'amelia-stay'), 'rule' => self::rule_labels(), 'notes' => self::note_labels(), 'split' => array('automatic' => \__('{method} · refunded automatically', 'amelia-stay'), 'manual' => \__('{method} · refund manually', 'amelia-stay')), 'methods' => self::method_labels(), 'methodsInline' => self::inline_method_labels(), 'error' => array('title' => \__('Couldn’t calculate the fee', 'amelia-stay'), 'body' => \__('The booking hasn’t changed. Try again to see the fee and refund.', 'amelia-stay'), 'retry' => \__('Try again', 'amelia-stay')), 'noPolicy' => array('title' => \__('No booking policy saved on this booking', 'amelia-stay'), 'cancelBody' => \__('No fee can be calculated. Confirm that you want to cancel without a fee. Paid amounts are refunded in full.', 'amelia-stay'), 'noShowBody' => \__('No fee can be calculated. Confirm that you want to mark the booking as no-show without a fee. Paid amounts are refunded in full.', 'amelia-stay'), 'cancelOption' => \__('Cancel without a fee', 'amelia-stay'), 'noShowOption' => \__('Mark as no-show without a fee', 'amelia-stay')), 'changed' => array('title' => \__('The amounts changed', 'amelia-stay'), 'body' => \__('The fee or refund changed since you opened this dialog. Review the new amounts and confirm again.', 'amelia-stay')), 'waiveNoShowFee' => \__('Waive the no-show fee', 'amelia-stay'));
    }
    /**
     * Matched rule wording, built from the structured rule fields.
     *
     * @return array<string, string>
     */
    private static function rule_labels(): array
    {
        return array('withPenalty' => \__('{context} · {penalty}', 'amelia-stay'), 'cancelledDays' => \__('Cancelled on the check‑in day | Cancelled 1 day before check‑in | Cancelled {count} days before check‑in', 'amelia-stay'), 'noShow' => \__('No-show', 'amelia-stay'), 'penaltyNone' => \__('no fee', 'amelia-stay'), 'penaltyNights' => \__('{count} night fee | {count} night fee | {count} nights fee', 'amelia-stay'), 'penaltyPercentage' => \__('{value}% of accommodation price', 'amelia-stay'), 'penaltyFull' => \__('100% of accommodation price', 'amelia-stay'), 'waived' => \__('Fee waived · the booking policy fee is not applied', 'amelia-stay'), 'pendingWithoutPolicy' => \__('No fee · pending booking without a booking policy', 'amelia-stay'));
    }
    /**
     * Notes under the summary.
     *
     * @return array<string, string>
     */
    private static function note_labels(): array
    {
        return array('balanceDueCancel' => \__('{amount} will remain due on this booking. Collect it with Record payment after cancelling.', 'amelia-stay'), 'balanceDueNoShow' => \__('{amount} will remain due on this booking. Collect it with Record payment after marking as no-show.', 'amelia-stay'), 'refundMethods' => \__('Card payments are refunded automatically when possible. Refund cash, bank transfer and terminal payments manually.', 'amelia-stay'), 'manualRefundCancel' => \__('Refund {amount} {method} to the guest manually after cancelling.', 'amelia-stay'), 'manualRefundNoShow' => \__('Refund {amount} {method} to the guest manually after marking as no-show.', 'amelia-stay'), 'automaticRefund' => \__('The {method} refund of {amount} is sent automatically.', 'amelia-stay'));
    }
    /**
     * Payment method names for the refund rows.
     *
     * @return array<string, string>
     */
    private static function method_labels(): array
    {
        return array('card' => \__('Card', 'amelia-stay'), 'paypal' => \__('PayPal', 'amelia-stay'), 'woocommerce' => \__('WooCommerce', 'amelia-stay'), 'cash' => \__('Cash', 'amelia-stay'), 'bank_transfer' => \__('Bank transfer', 'amelia-stay'), 'external_terminal' => \__('Terminal', 'amelia-stay'), 'automatic' => \__('Card', 'amelia-stay'), 'manual' => \__('Other payments', 'amelia-stay'));
    }
    /**
     * Payment method names inside a sentence.
     *
     * @return array<string, string>
     */
    private static function inline_method_labels(): array
    {
        return array('card' => \__('card', 'amelia-stay'), 'paypal' => \__('PayPal', 'amelia-stay'), 'woocommerce' => \__('WooCommerce', 'amelia-stay'), 'cash' => \__('cash', 'amelia-stay'), 'bank_transfer' => \__('bank transfer', 'amelia-stay'), 'external_terminal' => \__('terminal', 'amelia-stay'), 'automatic' => \__('card', 'amelia-stay'), 'manual' => \__('remaining', 'amelia-stay'));
    }
}
