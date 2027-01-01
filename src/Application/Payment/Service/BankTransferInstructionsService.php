<?php

/**
 * Bank transfer instructions for a booking's guest.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Payment\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Payment\DTO\BankTransferInstructions;
use AmeliaStay\Domain\Booking\Entity\Booking;
use AmeliaStay\Domain\Payment\Repository\PaymentRepositoryInterface;
use AmeliaStay\Domain\Payment\Service\PendingBankTransfer;
use AmeliaStay\Domain\Shared\Port\PriceFormatProviderInterface;
use AmeliaStay\Domain\Shared\Service\PriceFormatter;
use DateTimeImmutable;
use DateTimeZone;
/**
 * The confirmation step and the confirmation email read the same instructions here,
 * so the two can never tell the guest different things (AMST-160).
 *
 * Amount and due date come from the expected transfer; the account details are the
 * ones stored now, so a corrected account number reaches guests who look again.
 */
final class BankTransferInstructionsService
{
    /**
     * @var PaymentRepositoryInterface
     * @readonly
     */
    private PaymentRepositoryInterface $payments;
    /**
     * @var BankTransferTerms
     * @readonly
     */
    private \AmeliaStay\Application\Payment\Service\BankTransferTerms $terms;
    /**
     * @var PriceFormatProviderInterface
     * @readonly
     */
    private PriceFormatProviderInterface $price_formats;
    /**
     * Constructor.
     *
     * @param PaymentRepositoryInterface   $payments      Payment ledger.
     * @param BankTransferTerms            $terms         Property bank details.
     * @param PriceFormatProviderInterface $price_formats Configured price format, the one emails use.
     */
    public function __construct(PaymentRepositoryInterface $payments, \AmeliaStay\Application\Payment\Service\BankTransferTerms $terms, PriceFormatProviderInterface $price_formats)
    {
        $this->payments = $payments;
        $this->terms = $terms;
        $this->price_formats = $price_formats;
    }
    /**
     * Instructions while the booking waits for a transfer and the property has bank details.
     *
     * @param Booking $booking Persisted booking.
     *
     * @return BankTransferInstructions|null Null without a pending transfer (none opened, received, canceled) or without bank details.
     */
    public function for_booking(Booking $booking): ?BankTransferInstructions
    {
        $transfer = PendingBankTransfer::among($this->payments->find_all_by_booking_id($booking->property_id, (int) $booking->id));
        $account = $this->terms->settings($booking->property_id);
        if (null === $transfer || !$account->is_complete()) {
            return null;
        }
        $due_date = $transfer->entry->due_date;
        $amount = PriceFormatter::format($transfer->amount_cents, $booking->financials->get_currency(), $this->price_formats->price_format());
        $due_on = null !== $due_date ? self::date_label($due_date) : '';
        return new BankTransferInstructions($transfer->amount_cents, $booking->financials->get_currency(), $booking->booking_number, $due_date, $account, \trim((string) \apply_filters('ameliastay_bank_transfer_instructions', $account->instructions, $booking->property_id, $booking)), self::summary($amount, $due_on, $booking->booking_number), $amount, $due_on);
    }
    /**
     * Calendar date in the site's date format and language.
     *
     * The sentence around it is translated, so month names follow the site locale too.
     * The date is formatted in UTC from UTC midnight, which keeps the stored day.
     *
     * @param string $date Calendar date (Y-m-d).
     */
    private static function date_label(string $date): string
    {
        $utc = new DateTimeZone('UTC');
        $label = \wp_date((string) \get_option('date_format', 'F j, Y'), (new DateTimeImmutable($date, $utc))->getTimestamp(), $utc);
        return \false !== $label ? $label : $date;
    }
    /**
     * The sentence that tells the guest what to pay, by when and with which reference.
     *
     * It never says the booking depends on the payment: the booking is already confirmed.
     *
     * @param string $amount         Amount with its currency.
     * @param string $due_on         Formatted due date; empty when none was promised.
     * @param string $booking_number Booking number used as the payment reference.
     */
    private static function summary(string $amount, string $due_on, string $booking_number): string
    {
        if ('' === $due_on) {
            return \sprintf(
                /* translators: 1: amount with currency, 2: booking number. */
                \__('Please transfer %1$s and include the booking number %2$s in the payment reference.', 'amelia-stay'),
                $amount,
                $booking_number
            );
        }
        return \sprintf(
            /* translators: 1: amount with currency, 2: date, 3: booking number. */
            \__('Please transfer %1$s by %2$s and include the booking number %3$s in the payment reference.', 'amelia-stay'),
            $amount,
            $due_on,
            $booking_number
        );
    }
}
