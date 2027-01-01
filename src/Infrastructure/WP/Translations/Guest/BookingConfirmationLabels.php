<?php

/**
 * Guest confirmation copy shared by PHP and the booking form.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Translations\Guest;

defined( 'ABSPATH' ) || exit;

/** Confirmation copy from AMST-38 section 15.7. */
final class BookingConfirmationLabels
{
    /**
     * All confirmation labels.
     *
     * @return array<string, string>
     */
    public static function all(): array
    {
        return \array_merge(self::group_1(), self::group_2(), self::group_3(), self::group_4());
    }
    /**
     * Confirmation labels, group 1.
     *
     * @return array<string, string>
     */
    private static function group_1(): array
    {
        return array(
            'losDiscount' => \__('Long-stay discount', 'amelia-stay'),
            /* translators: {amount}, {terms}: formatted discount amounts, terms or minimum nights. */
            'losConfirmation' => \__('−{amount} · {terms}', 'amelia-stay'),
            'promoTitle' => \__('Promo code', 'amelia-stay'),
            /* translators: {amount}: formatted discount amount; {code}: promo code. */
            'promoConfirmation' => \__('−{amount} · {code}', 'amelia-stay'),
            'confirmedTitle' => \__('Your booking is confirmed', 'amelia-stay'),
            /* translators: {property}, {name}: booking details or formatted amounts and dates. */
            'confirmedSubtitle' => \__('See you soon at {property}, {name}.', 'amelia-stay'),
            /* translators: {property}: booking details or formatted amounts and dates. */
            'confirmedSubtitleNoName' => \__('See you soon at {property}.', 'amelia-stay'),
            'bookingReference' => \__('Booking reference', 'amelia-stay'),
            'copyReference' => \__('Copy booking reference', 'amelia-stay'),
            'referenceCopied' => \__('Booking reference copied.', 'amelia-stay'),
            'bookingSummary' => \__('Booking summary', 'amelia-stay'),
            'rowRoom' => \__('Room', 'amelia-stay'),
            'rowRate' => \__('Rate', 'amelia-stay'),
            'rowCheckIn' => \__('Check-in', 'amelia-stay'),
            'rowCheckOut' => \__('Check-out', 'amelia-stay'),
            'rowPaidSoFar' => \__('Paid so far', 'amelia-stay'),
            'rowRefunded' => \__('Refunded', 'amelia-stay'),
            'rowBalanceDue' => \__('Balance due', 'amelia-stay'),
            'rowPayment' => \__('Payment', 'amelia-stay'),
            /* translators: {amount}: booking details or formatted amounts and dates. */
            'totalTaxesIncluded' => \__('{amount} (taxes included)', 'amelia-stay'),
            /* translators: {amount}: booking details or formatted amounts and dates. */
            'totalTaxesAdded' => \__('{amount} (incl. added taxes & fees)', 'amelia-stay'),
            /* translators: {date}, {time}: booking details or formatted amounts and dates. */
            'checkInWithTime' => \__('{date}, from {time}', 'amelia-stay'),
            /* translators: {date}, {time}: booking details or formatted amounts and dates. */
            'checkOutWithTime' => \__('{date}, until {time}', 'amelia-stay'),
        );
    }
    /**
     * Confirmation labels, group 2.
     *
     * @return array<string, string>
     */
    private static function group_2(): array
    {
        return array(
            /* translators: {amount}: booking details or formatted amounts and dates. */
            'balanceAtProperty' => \__('{amount} · at the property', 'amelia-stay'),
            /* translators: {amount}, {date}: booking details or formatted amounts and dates. */
            'balanceByDate' => \__('{amount} · by {date}', 'amelia-stay'),
            /* translators: {amount}, {rest}: booking details or formatted amounts and dates. */
            'balanceTransfer' => \__('{amount} by transfer · {rest} at the property', 'amelia-stay'),
            /* translators: {amount}: booking details or formatted amounts and dates. */
            'balanceTransferOnly' => \__('{amount} by transfer', 'amelia-stay'),
            'balanceNothingDue' => \__('Nothing left to pay', 'amelia-stay'),
            /* translators: {amount}: booking details or formatted amounts and dates. */
            'badgeDepositPaid' => \__('Deposit paid · {amount}', 'amelia-stay'),
            /* translators: {amount}: booking details or formatted amounts and dates. */
            'badgePaidFull' => \__('Paid in full · {amount}', 'amelia-stay'),
            /* translators: {amount}: booking details or formatted amounts and dates. */
            'badgePaid' => \__('Paid · {amount}', 'amelia-stay'),
            'badgePayAtProperty' => \__('Pay at the property', 'amelia-stay'),
            /* translators: {amount}: booking details or formatted amounts and dates. */
            'badgeDepositDue' => \__('Deposit due · {amount}', 'amelia-stay'),
            /* translators: {amount}: booking details or formatted amounts and dates. */
            'badgePaymentDue' => \__('Payment due · {amount}', 'amelia-stay'),
            /* translators: {amount}: booking details or formatted amounts and dates. */
            'badgeProcessing' => \__('Processing · {amount}', 'amelia-stay'),
            'badgeNotPaid' => \__('Not paid · not confirmed', 'amelia-stay'),
            /* translators: {amount}: booking details or formatted amounts and dates. */
            'badgeWaitingTransfer' => \__('Waiting for transfer · {amount}', 'amelia-stay'),
            'bookingPolicy' => \__('Booking policy', 'amelia-stay'),
            'policyPayment' => \__('Payment', 'amelia-stay'),
            'policyCancellation' => \__('Cancellation', 'amelia-stay'),
            /* translators: {email}: booking details or formatted amounts and dates. */
            'emailSent' => \__('A confirmation email was sent to {email}.', 'amelia-stay'),
            'addToCalendar' => \__('Add to calendar', 'amelia-stay'),
            'notCompletedPaymentTitle' => \__('Your payment was not completed', 'amelia-stay'),
            'notCompletedPaymentSubtitle' => \__('Your booking is not confirmed yet. Nothing was charged.', 'amelia-stay'),
        );
    }
    /**
     * Confirmation labels, group 3.
     *
     * @return array<string, string>
     */
    private static function group_3(): array
    {
        return array(
            'holdGone' => \__('Your dates are no longer held. Check availability again to book.', 'amelia-stay'),
            'payAgain' => \__('Pay again', 'amelia-stay'),
            'chooseAnotherMethod' => \__('Choose another payment method', 'amelia-stay'),
            'noEmailYet' => \__('No confirmation email yet. You get one once your booking is confirmed.', 'amelia-stay'),
            'processingTitle' => \__('We are confirming your payment', 'amelia-stay'),
            'processingSubtitle' => \__('This usually takes a few seconds, but some payment methods take longer. You can keep this page open; we also email you once it is confirmed.', 'amelia-stay'),
            'processingGaveUp' => \__('We will email you once it is confirmed.', 'amelia-stay'),
            'checkAgain' => \__('Check again', 'amelia-stay'),
            'reviewTitle' => \__('We received your payment', 'amelia-stay'),
            'reviewSubtitle' => \__('The property is confirming your booking. We email you once it is confirmed.', 'amelia-stay'),
            /* translators: {amount}: booking details or formatted amounts and dates. */
            'transferSubtitle' => \__('Pay the {amount} deposit by bank transfer to keep your booking.', 'amelia-stay'),
            /* translators: {amount}: booking details or formatted amounts and dates. */
            'transferSubtitleFull' => \__('Pay {amount} by bank transfer to keep your booking.', 'amelia-stay'),
            'bankDetails' => \__('Bank transfer details', 'amelia-stay'),
            'bankDetailsByEmail' => \__('The property will send you the bank details by email.', 'amelia-stay'),
            'accountHolder' => \__('Account holder', 'amelia-stay'),
            'iban' => \__('IBAN', 'amelia-stay'),
            'accountNumber' => \__('Account number', 'amelia-stay'),
            'bank' => \__('Bank', 'amelia-stay'),
        );
    }
    /**
     * Confirmation labels, group 4.
     *
     * @return array<string, string>
     */
    private static function group_4(): array
    {
        return array(
            'paymentReference' => \__('Payment reference', 'amelia-stay'),
            'amount' => \__('Amount', 'amelia-stay'),
            'payByRow' => \__('Pay by', 'amelia-stay'),
            /* translators: {email}: booking details or formatted amounts and dates. */
            'bankEmailSent' => \__('We sent the bank details to {email}.', 'amelia-stay'),
            'cancelledTitle' => \__('This booking was cancelled', 'amelia-stay'),
            'refundNotice' => \__('The property will refund the amount you paid.', 'amelia-stay'),
            'closedTitle' => \__('This booking is closed', 'amelia-stay'),
            'loadingBooking' => \__('Loading your booking…', 'amelia-stay'),
            'notCompletedTitle' => \__('This booking was not completed', 'amelia-stay'),
            'notCompletedText' => \__('Your dates are no longer held. Start a new search to book again.', 'amelia-stay'),
            'startNewSearch' => \__('Start a new search', 'amelia-stay'),
            'notFoundTitle' => \__('We could not find this booking', 'amelia-stay'),
            'notFoundText' => \__('It may not have been completed, or the link is no longer valid. Start a new search to book.', 'amelia-stay'),
            /* translators: {property}, {room}: booking details or formatted amounts and dates. */
            'icsSummary' => \__('{property} · {room}', 'amelia-stay'),
            /* translators: {number}, {from}, {until}: booking details or formatted amounts and dates. */
            'icsDescription' => \__('Booking reference {number}. Check-in from {from}. Check-out until {until}.', 'amelia-stay'),
        );
    }
}
