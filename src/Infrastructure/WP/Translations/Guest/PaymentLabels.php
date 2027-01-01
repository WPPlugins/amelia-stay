<?php

/**
 * Guest booking form payment labels.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Translations\Guest;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\Container\ContainerFactory;
/**
 * Labels of the guest payment section.
 *
 * Static ones are printed by `View/booking-form.php` and `View/payment-section.php`; the
 * whole set is also sent as `state.labels` of the `ameliastay/payment` store for statuses and
 * errors. Keys match `PAYMENT_LABEL_KEYS` in `packages/booking/src/payment/labels.ts`.
 */
final class PaymentLabels
{
    /**
     * All payment labels, flat.
     *
     * @return array<string, string>
     */
    public static function all(): array
    {
        $labels = \array_merge(self::section(), self::checkout(), self::guest(), self::bank_transfer(), self::statuses(), self::errors());
        foreach (ContainerFactory::get_module_registry()->all() as $module) {
            $labels = \array_replace($labels, $module->guest_labels());
        }
        return $labels;
    }
    /**
     * Section, method cards and amounts.
     *
     * @return array<string, string>
     */
    private static function section(): array
    {
        return array('tryAgain' => \__('Try again', 'amelia-stay'), 'title' => \__('Payment', 'amelia-stay'), 'methodsLabel' => \__('Payment method', 'amelia-stay'), 'squareTitle' => \__('Card', 'amelia-stay'), 'squareSubtitle' => \__('Visa, Mastercard, American Express', 'amelia-stay'), 'bankTransferTitle' => \__('Bank transfer', 'amelia-stay'), 'bankTransferSubtitle' => \__('Pay from your bank account after you book.', 'amelia-stay'), 'bankTransferHelp' => \__('You get the bank details right after you confirm. The booking is kept while the transfer is pending.', 'amelia-stay'), 'confirmBooking' => \__('Confirm booking', 'amelia-stay'), 'processing' => \__('Processing your payment…', 'amelia-stay'), 'processingBooking' => \__('Confirming your booking…', 'amelia-stay'));
    }
    /**
     * Guest details of the booking form.
     *
     * @return array<string, string>
     */
    private static function guest(): array
    {
        return array('bookingNumber' => \__('Booking number', 'amelia-stay'));
    }
    /**
     * Bank transfer instructions.
     *
     * @return array<string, string>
     */
    private static function bank_transfer(): array
    {
        return array('bankAccountHolder' => \__('Account holder', 'amelia-stay'), 'bankName' => \__('Bank', 'amelia-stay'), 'bankAccountNumber' => \__('Account number', 'amelia-stay'), 'bankReference' => \__('Payment reference', 'amelia-stay'), 'bankDueDate' => \__('Pay by', 'amelia-stay'), 'bankAmount' => \__('Amount', 'amelia-stay'));
    }
    /**
     * Payment statuses shown to the guest.
     *
     * @return array<string, string>
     */
    private static function statuses(): array
    {
        return array('statusSucceeded' => \__('Your booking is confirmed.', 'amelia-stay'), 'statusRequiresAction' => \__('Complete the verification if your bank asks for it.', 'amelia-stay'), 'statusAwaitingTransfer' => \__('Your booking is confirmed. Pay by bank transfer with the details below.', 'amelia-stay'), 'statusPending' => \__('Your payment is being processed. We will email you once it is confirmed.', 'amelia-stay'));
    }
    /**
     * Errors shown to the guest.
     *
     * @return array<string, string>
     */
    private static function errors(): array
    {
        return array(
            'errorValidation' => \__('Check the highlighted fields and try again.', 'amelia-stay'),
            'errorGeneric' => \__('Something went wrong. Please try again.', 'amelia-stay'),
            'errorPaymentFailed' => \__('The payment was not completed. Try again or use another payment method.', 'amelia-stay'),
            'errorCancelled' => \__('The payment was cancelled. You can try again.', 'amelia-stay'),
            'errorGatewayUnavailable' => \__('This payment method is not available right now.', 'amelia-stay'),
            'errorNoMethods' => \__('Online payment is not available for this property. Please contact the property to book.', 'amelia-stay'),
            'errorChooseMethod' => \__('Choose a payment method.', 'amelia-stay'),
            'errorQuote' => \__('The price for this stay could not be loaded. Please refresh the page.', 'amelia-stay'),
            'errorNetwork' => \__('We could not reach the server. Check your connection and try again.', 'amelia-stay'),
            /* translators: {amount}: smallest amount the payment method accepts, formatted with the currency. */
            'minimumAmountNote' => \__('Available for payments of {amount} or more.', 'amelia-stay'),
            'unavailableForAmount' => \__('Not available for this amount.', 'amelia-stay'),
            /* translators: {amount}: smallest amount the payment method accepts, formatted with the currency. */
            'errorAmountTooSmall' => \__('This payment method needs at least {amount}. Choose another payment method.', 'amelia-stay'),
            'errorBelowMinimum' => \__('The amount due now is below the minimum of the available payment methods. Please contact the property to book.', 'amelia-stay'),
        );
    }
    /**
     * Quote amounts and payment action labels.
     *
     * @return array<string, string>
     */
    private static function checkout(): array
    {
        return array(
            'secureSquare' => \__('Secure payment by Square. Card details never reach this website.', 'amelia-stay'),
            /* translators: Placeholders are formatted amounts, dates or a gateway name. */
            'dueNowRestAtProperty' => \__('You pay {now} now. The remaining {rest} is paid at the property.', 'amelia-stay'),
            /* translators: Placeholders are formatted amounts, dates or a gateway name. */
            'dueNowRestByDate' => \__('You pay {now} now. The remaining {rest} is due by {date}.', 'amelia-stay'),
            /* translators: Placeholders are formatted amounts, dates or a gateway name. */
            'dueNowFull' => \__('You pay the full {now} now.', 'amelia-stay'),
            /* translators: Placeholders are formatted amounts, dates or a gateway name. */
            'nothingNow' => \__('Nothing to pay now. You pay {total} at the property.', 'amelia-stay'),
            /* translators: Placeholders are formatted amounts, dates or a gateway name. */
            'depositToProperty' => \__('Nothing to pay online. The property will ask you for the {now} deposit. The remaining {rest} is paid at the property.', 'amelia-stay'),
            'depositToPropertyByDate' => \__('Nothing to pay online. The property will ask you for the {now} deposit. The remaining {rest} is due by {date}.', 'amelia-stay'),
            /* translators: Placeholders are formatted amounts, dates or a gateway name. */
            'fullToProperty' => \__('Nothing to pay online. The property will ask you for the full {now}.', 'amelia-stay'),
            /* translators: Placeholders are formatted amounts, dates or a gateway name. */
            'confirmAndPay' => \__('Confirm and pay {amount}', 'amelia-stay'),
            'bookPayByTransfer' => \__('Book and pay by bank transfer', 'amelia-stay'),
            'bookPayAtProperty' => \__('Book now, pay at the property', 'amelia-stay'),
            'errorRateLimited' => \__('Too many requests. Wait a moment and try again.', 'amelia-stay'),
        );
    }
}
