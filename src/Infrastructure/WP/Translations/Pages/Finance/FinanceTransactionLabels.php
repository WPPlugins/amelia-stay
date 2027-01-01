<?php

/**
 * Finance transactions translation labels.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\WP\Translations\Pages\Finance;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\WP\Translations\TranslationSupport;
/**
 * Labels for the Finance → Transactions ledger list, drawer and actions.
 */
final class FinanceTransactionLabels
{
    /**
     * Get transaction labels.
     *
     * @return array<string, mixed>
     */
    public static function all(): array
    {
        return array_merge(self::list_labels(), self::drawer_labels(), self::dialog_labels());
    }
    /**
     * Table column labels, also used for the default column settings.
     *
     * @return array<string, string>
     */
    public static function columns(): array
    {
        if (!TranslationSupport::can_translate()) {
            return array('date' => 'Date', 'booking' => 'Booking', 'guest' => 'Guest', 'type' => 'Type', 'method' => 'Method', 'status' => 'Status', 'amount' => 'Amount');
        }
        return array('date' => \__('Date', 'amelia-stay'), 'booking' => \__('Booking', 'amelia-stay'), 'guest' => \__('Guest', 'amelia-stay'), 'type' => \__('Type', 'amelia-stay'), 'method' => \__('Method', 'amelia-stay'), 'status' => \__('Status', 'amelia-stay'), 'amount' => \__('Amount', 'amelia-stay'));
    }
    /**
     * List, toolbar, filter and summary labels.
     *
     * @return array<string, mixed>
     */
    private static function list_labels(): array
    {
        return array(
            'search' => \__('Search transactions', 'amelia-stay'),
            'empty' => array('title' => \__('No transactions yet', 'amelia-stay'), 'subtitle' => \__('Payments and refunds will appear here after bookings are processed.', 'amelia-stay'), 'filteredTitle' => \__('No transactions found', 'amelia-stay'), 'filteredSubtitle' => \__('Try another period or search, or clear the filters.', 'amelia-stay')),
            'error' => array('title' => \__('Transactions could not be loaded', 'amelia-stay'), 'subtitle' => \__('Check your connection and try again.', 'amelia-stay'), 'retry' => \__('Try again', 'amelia-stay')),
            'summary' => array('label' => \__('Totals for all matching transactions', 'amelia-stay'), 'collected' => \__('Collected', 'amelia-stay'), 'refunded' => \__('Refunded', 'amelia-stay'), 'pending' => \__('Pending', 'amelia-stay'), 'excluded' => \__('Totals are in {currency}. Transactions in {others} are listed but not included.', 'amelia-stay')),
            'filters' => array('period' => \__('Period', 'amelia-stay'), 'type' => \__('Type', 'amelia-stay'), 'method' => \__('Method', 'amelia-stay'), 'status' => \__('Status', 'amelia-stay')),
            'periods' => array('today' => \__('Today', 'amelia-stay'), 'last7Days' => \__('Last 7 days', 'amelia-stay'), 'thisMonth' => \__('This month', 'amelia-stay'), 'lastMonth' => \__('Last month', 'amelia-stay'), 'thisYear' => \__('This year', 'amelia-stay')),
            'columns' => self::columns(),
            'editTable' => array('title' => \__('Edit transactions table', 'amelia-stay'), 'subtitle' => \__('Reorder columns and choose which transaction details are visible.', 'amelia-stay')),
            'types' => array('payment' => \__('Payment', 'amelia-stay'), 'deposit' => \__('Deposit', 'amelia-stay'), 'refund' => \__('Refund', 'amelia-stay')),
            'methods' => array('card' => \__('Card', 'amelia-stay'), 'paypal' => \__('PayPal', 'amelia-stay'), 'woocommerce' => \__('WooCommerce', 'amelia-stay'), 'cash' => \__('Cash', 'amelia-stay'), 'externalTerminal' => \__('External terminal', 'amelia-stay'), 'bankTransfer' => \__('Bank transfer', 'amelia-stay')),
            'gateways' => array('stripe' => \__('Stripe', 'amelia-stay'), 'paypal' => \__('PayPal', 'amelia-stay'), 'square' => \__('Square', 'amelia-stay'), 'woocommerce' => \__('WooCommerce', 'amelia-stay')),
            'statuses' => array('pending' => \__('Pending', 'amelia-stay'), 'completed' => \__('Completed', 'amelia-stay'), 'failed' => \__('Failed', 'amelia-stay'), 'refunded' => \__('Refunded', 'amelia-stay'), 'partiallyRefunded' => \__('Partially refunded', 'amelia-stay'), 'voided' => \__('Voided', 'amelia-stay')),
            'refundOf' => \__('Of {date} payment', 'amelia-stay'),
            'unknownGuest' => \__('Unknown guest', 'amelia-stay'),
            // A gateway payment the cleanup could not verify because its gateway was not available.
            'unverified' => array(
                'status' => \__('Could not be verified', 'amelia-stay'),
                /* translators: {gateway} is a payment provider such as Stripe or PayPal. */
                'hint' => \__('{gateway} payments were not available on this site when this payment was checked. Check your {gateway} account.', 'amelia-stay'),
                'notice' => \__('1 payment could not be verified. | {count} payments could not be verified.', 'amelia-stay'),
                'noticeText' => \__('The guest may have been charged. Check your payment provider account.', 'amelia-stay'),
                'viewPayments' => \__('View payments', 'amelia-stay'),
            ),
        );
    }
    /**
     * Drawer, action and activity labels.
     *
     * @return array<string, mixed>
     */
    private static function drawer_labels(): array
    {
        return array('actions' => array('recordPayment' => \__('Record payment', 'amelia-stay'), 'markReceived' => \__('Mark as received', 'amelia-stay'), 'refund' => \__('Refund', 'amelia-stay'), 'recordRefund' => \__('Record refund', 'amelia-stay'), 'adjustBalance' => \__('Adjust balance', 'amelia-stay'), 'void' => \__('Void', 'amelia-stay'), 'openBooking' => \__('Open booking', 'amelia-stay'), 'openGateway' => \__('Open in {gateway}', 'amelia-stay'), 'more' => \__('More actions', 'amelia-stay'), 'editTable' => \__('Edit table', 'amelia-stay')), 'drawer' => array('title' => \__('Transaction details', 'amelia-stay'), 'type' => \__('Type', 'amelia-stay'), 'method' => \__('Method', 'amelia-stay'), 'date' => \__('Date', 'amelia-stay'), 'recordedBy' => \__('Recorded by', 'amelia-stay'), 'onlineCheckout' => \__('Guest, online checkout', 'amelia-stay'), 'received' => \__('Received', 'amelia-stay'), 'notReceived' => \__('Not received yet', 'amelia-stay'), 'reference' => \__('Reference', 'amelia-stay'), 'refunded' => \__('Refunded', 'amelia-stay'), 'failureReason' => \__('Failure reason', 'amelia-stay'), 'voided' => \__('Voided', 'amelia-stay'), 'voidReason' => \__('Void reason', 'amelia-stay'), 'voidedBy' => \__('{date} by {name}', 'amelia-stay'), 'booking' => \__('Booking', 'amelia-stay'), 'bookingNumber' => \__('Booking number', 'amelia-stay'), 'guest' => \__('Guest', 'amelia-stay'), 'stay' => \__('Stay', 'amelia-stay'), 'nights' => \__('{count} night | {count} nights', 'amelia-stay'), 'bookingStatus' => \__('Booking status', 'amelia-stay'), 'bookingTotal' => \__('Booking total', 'amelia-stay'), 'balanceDue' => \__('Balance due', 'amelia-stay'), 'refundDue' => \__('Refund due', 'amelia-stay'), 'adjustments' => \__('Adjustments', 'amelia-stay'), 'gateway' => \__('Gateway', 'amelia-stay'), 'provider' => \__('Provider', 'amelia-stay'), 'related' => \__('Related transactions', 'amelia-stay'), 'relatedEmpty' => \__('No refunds for this payment.', 'amelia-stay'), 'note' => \__('Note', 'amelia-stay'), 'activity' => \__('Activity', 'amelia-stay'), 'system' => \__('System', 'amelia-stay'), 'loadFailed' => \__('Transaction details could not be loaded.', 'amelia-stay')), 'activity' => array('created' => \__('Recorded', 'amelia-stay'), 'marked_received' => \__('Marked as received', 'amelia-stay'), 'refund_requested' => \__('Refund requested', 'amelia-stay'), 'refunded' => \__('Refunded', 'amelia-stay'), 'refund_recorded' => \__('Refund recorded · {amount} {method}', 'amelia-stay'), 'balance_adjusted' => \__('Balance adjusted · {amount} · {reason}', 'amelia-stay'), 'balance_adjustment_pending' => \__('Balance adjustment pending the refund · {amount} · {reason}', 'amelia-stay'), 'balance_adjustment_dropped' => \__('Balance adjustment dropped · {amount} · {reason}', 'amelia-stay'), 'refund_failed' => \__('Refund failed', 'amelia-stay'), 'failed' => \__('Payment failed', 'amelia-stay'), 'voided' => \__('Voided', 'amelia-stay'), 'by' => \__('{date} · {name}', 'amelia-stay')));
    }
    /**
     * Action dialog, record payment and message labels.
     *
     * @return array<string, mixed>
     */
    private static function dialog_labels(): array
    {
        return array('dialogs' => array('balanceAfter' => \__('Balance due after', 'amelia-stay'), 'markReceived' => array('title' => \__('Mark as received', 'amelia-stay'), 'subtitle' => \__('Confirm that the bank transfer of {amount} for {booking} has arrived.', 'amelia-stay'), 'amount' => \__('Amount received', 'amelia-stay'), 'amountInvalid' => \__('Enter an amount greater than zero and no more than the balance due ({amount}).', 'amelia-stay'), 'receivedOn' => \__('Received on', 'amelia-stay'), 'reference' => \__('Transfer reference (optional)', 'amelia-stay'), 'note' => \__('Note (optional)', 'amelia-stay'), 'confirm' => \__('Mark as received', 'amelia-stay')), 'refund' => array('title' => \__('Refund {amount}?', 'amelia-stay'), 'subtitle' => \__('The full payment for {booking} goes back to the guest through {gateway}. This cannot be undone.', 'amelia-stay'), 'confirm' => \__('Refund {amount}', 'amelia-stay')), 'void' => array('title' => \__('Void this payment?', 'amelia-stay'), 'subtitle' => \__('Use void for an entry recorded by mistake. It stays in the ledger but no longer counts toward totals or the booking balance.', 'amelia-stay'), 'reason' => \__('Reason', 'amelia-stay'), 'reasonRequired' => \__('Enter a reason for voiding this payment.', 'amelia-stay'), 'confirm' => \__('Void payment', 'amelia-stay'))), 'recordPayment' => array('title' => \__('Record payment', 'amelia-stay'), 'subtitle' => \__('Choose the booking the payment is for.', 'amelia-stay'), 'search' => \__('Booking number or guest name', 'amelia-stay'), 'noResults' => \__('No bookings match your search.', 'amelia-stay'), 'balanceDue' => \__('{amount} due', 'amelia-stay'), 'bookingStatus' => \__('Only confirmed or checked-in bookings', 'amelia-stay'), 'fullyPaid' => \__('Fully paid', 'amelia-stay'), 'continue' => \__('Continue', 'amelia-stay'), 'loadFailed' => \__('Bookings could not be loaded.', 'amelia-stay')), 'messages' => array('loadFailed' => \__('Transactions could not be loaded.', 'amelia-stay'), 'detailFailed' => \__('Transaction details could not be loaded.', 'amelia-stay'), 'markedReceived' => \__('Payment marked as received.', 'amelia-stay'), 'refunded' => \__('Refund issued.', 'amelia-stay'), 'refundRecorded' => \__('Refund recorded.', 'amelia-stay'), 'balanceAdjusted' => \__('Balance adjusted.', 'amelia-stay'), 'voided' => \__('Payment voided.', 'amelia-stay'), 'actionFailed' => \__('The action could not be completed. Try again.', 'amelia-stay'), 'actionUnavailable' => \__('This action is no longer available for this transaction.', 'amelia-stay')));
    }
}
