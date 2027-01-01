<?php

/**
 * Bank transfer chosen by a guest in the public checkout.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Booking\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Payment\Service\BankTransferService;
use AmeliaStay\Domain\Booking\Entity\Booking;
use AmeliaStay\Domain\Exception\BookingException;
use AmeliaStay\Domain\Payment\ValueObject\PaymentMethod;
/**
 * A booking paid by bank transfer is confirmed at creation and expects one transfer (AMST-160).
 */
final class BookingBankTransferCheckout
{
    /**
     * Whether the booking is confirmed when it is created instead of after an online payment.
     *
     * @param string|null $payment_method Method selected for the booking; null when nothing is due.
     */
    public static function confirms_at_creation(?string $payment_method): bool
    {
        return null === $payment_method || PaymentMethod::BankTransfer()->value === $payment_method;
    }
    /**
     * Expect the guest's transfer inside the booking transaction; other methods open nothing.
     *
     * @param BankTransferService|null $transfers      Bank transfer lifecycle.
     * @param Booking                  $booking        Confirmed booking saved in the active transaction.
     * @param string|null              $payment_method Method selected for the booking.
     *
     * @throws BookingException When bank transfer was selected but cannot be recorded; the booking is rolled back.
     */
    public static function open(?BankTransferService $transfers, Booking $booking, ?string $payment_method): void
    {
        if (PaymentMethod::BankTransfer()->value !== $payment_method) {
            return;
        }
        if (null === $transfers) {
            $to_throw = new BookingException('Bank transfer is not available.', 'ameliastay_booking_creation_failed', 500);
            throw $to_throw;
        }
        $transfers->open_for_guest($booking);
    }
}
