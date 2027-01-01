<?php

/**
 * Calendar record payment translations.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\WP\Translations\Pages\Calendar;

defined( 'ABSPATH' ) || exit;

/** Labels for recording money already received. */
final class CalendarRecordPaymentLabels
{
    /**
     * Return translated form labels.
     *
     * @return array<string, string>
     */
    public static function all(): array
    {
        return array('title' => \__('Record payment', 'amelia-stay'), 'recordAmount' => \__('Record {amount}', 'amelia-stay'), 'deduction' => \__('− {amount}', 'amelia-stay'), 'subtitle' => \__('{guest} · #{number}', 'amelia-stay'), 'total' => \__('Booking total', 'amelia-stay'), 'paid' => \__('Already paid', 'amelia-stay'), 'outstanding' => \__('Balance due', 'amelia-stay'), 'amount' => \__('Amount received', 'amelia-stay'), 'method' => \__('Payment method', 'amelia-stay'), 'bankTransfer' => \__('Bank transfer', 'amelia-stay'), 'receiveAmount' => \__('Mark {amount} received', 'amelia-stay'), 'checkingTransfers' => \__('Checking expected bank transfers…', 'amelia-stay'), 'transfersFailed' => \__('Could not check expected transfers. Retry before recording this payment.', 'amelia-stay'), 'retryTransfers' => \__('Retry', 'amelia-stay'), 'expectedTransfer' => \__('Expected transfer', 'amelia-stay'), 'transferOption' => \__('#{id} · {amount}', 'amelia-stay'), 'expectedTransferNotice' => \__('This booking has an expected transfer of {amount}. Mark received confirms that transfer for the amount entered above. Any unpaid remainder stays on the booking balance.', 'amelia-stay'), 'cash' => \__('Cash', 'amelia-stay'), 'externalTerminal' => \__('External terminal', 'amelia-stay'), 'reference' => \__('Reference (optional)', 'amelia-stay'), 'note' => \__('Note (optional)', 'amelia-stay'), 'receivedOn' => \__('Received on', 'amelia-stay'), 'balanceAfter' => \__('Balance after payment', 'amelia-stay'), 'confirmedNotice' => \__('The booking remains confirmed until you check the guest in.', 'amelia-stay'), 'statusNotice' => \__('Recording payment does not change the booking status.', 'amelia-stay'), 'settlesConfirmedNotice' => \__('Settles the booking in full. It stays confirmed until you check the guest in.', 'amelia-stay'), 'settlesNotice' => \__('Settles the booking in full. Recording payment does not change the booking status.', 'amelia-stay'), 'receivedNotice' => \__('Record money already received. No card will be charged.', 'amelia-stay'), 'invalidAmount' => \__('Enter an amount greater than zero and no greater than the balance due.', 'amelia-stay'), 'saveFailed' => \__('Could not record or refresh the payment. Retry with the same details to avoid recording it twice.', 'amelia-stay'), 'saved' => \__('Payment recorded.', 'amelia-stay'));
    }
}
