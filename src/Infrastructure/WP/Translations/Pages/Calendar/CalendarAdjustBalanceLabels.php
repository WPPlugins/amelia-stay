<?php

/**
 * Balance adjustment translations.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\WP\Translations\Pages\Calendar;

defined( 'ABSPATH' ) || exit;

/** Labels for writing off what a guest owes, standalone or together with a refund (AMST-159). */
final class CalendarAdjustBalanceLabels
{
    /**
     * Return translated labels.
     *
     * @return array<string, string>
     */
    public static function all(): array
    {
        return array('title' => \__('Adjust balance', 'amelia-stay'), 'adjustAmount' => \__('Adjust {amount}', 'amelia-stay'), 'subtitle' => \__('{guest} · #{number}', 'amelia-stay'), 'bookingTotal' => \__('Booking total', 'amelia-stay'), 'paid' => \__('Paid', 'amelia-stay'), 'adjusted' => \__('Already adjusted', 'amelia-stay'), 'outstanding' => \__('Balance due', 'amelia-stay'), 'amount' => \__('Amount', 'amelia-stay'), 'reason' => \__('Reason', 'amelia-stay'), 'reasonPlaceholder' => \__('Why does the guest owe less?', 'amelia-stay'), 'reasonRequired' => \__('Enter a reason for adjusting the balance.', 'amelia-stay'), 'invalidAmount' => \__('Enter an amount greater than zero and no greater than the balance due.', 'amelia-stay'), 'balanceDueAfter' => \__('Balance due after', 'amelia-stay'), 'ledgerNotice' => \__('Adds an immutable adjustment to the booking ledger. Collected and refunded totals do not change.', 'amelia-stay'), 'gatewayNotice' => \__('Reduces what the guest owes. No money is moved and nothing is sent to the gateway.', 'amelia-stay'), 'alsoAdjust' => \__('Also reduce what the guest owes by {amount}', 'amelia-stay'), 'alsoAdjustDetails' => \__('The stay is finished. Without this, the booking shows {amount} balance due after the refund.', 'amelia-stay'), 'adjustedNotice' => \__('Refund and balance adjustment are recorded together. Transactions still shows the payment and the refund.', 'amelia-stay'), 'saveFailed' => \__('Could not adjust the balance. Retry with the same details to avoid adjusting it twice.', 'amelia-stay'), 'saved' => \__('Balance adjusted.', 'amelia-stay'));
    }
}
