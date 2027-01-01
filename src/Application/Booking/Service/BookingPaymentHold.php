<?php

/**
 * Keeps a pending booking's unit taken while the guest pays online.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Booking\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Availability\Port\ClockProviderInterface;
use AmeliaStay\Domain\Booking\Entity\Booking;
use AmeliaStay\Domain\Booking\Repository\BookingLockRepositoryInterface;
use AmeliaStay\Domain\Booking\ValueObject\BookingStatus;
use AmeliaStay\Domain\Booking\ValueObject\PaymentHoldWindow;
use DateTimeImmutable;
/**
 * Opens the payment hold: the hold that replaces the checkout session's hold once the booking exists.
 *
 * Nothing closes it. Inventory stops counting it when the booking is no longer pending or the
 * hold has expired, and the lock cleanup removes the expired row.
 */
final class BookingPaymentHold
{
    /**
     * @var BookingLockRepositoryInterface
     */
    private BookingLockRepositoryInterface $locks;
    /**
     * @var ClockProviderInterface
     */
    private ClockProviderInterface $clock;
    /**
     * Returns the hold length in minutes.
     *
     * @var \Closure(): int
     */
    private \Closure $minutes;
    /**
     * Constructor.
     *
     * @param BookingLockRepositoryInterface $locks   Hold storage.
     * @param ClockProviderInterface         $clock   Current instant, the same clock inventory reads holds with.
     * @param callable(): int                $minutes Hold length in minutes, read each time a hold is opened.
     */
    public function __construct(BookingLockRepositoryInterface $locks, ClockProviderInterface $clock, callable $minutes)
    {
        $this->locks = $locks;
        $this->clock = $clock;
        $this->minutes = \Closure::fromCallable($minutes);
    }
    /**
     * Open the payment hold of a pending booking, inside the caller's transaction.
     *
     * @param Booking $booking       Saved booking.
     * @param string  $session_token Token of the checkout session; a new checkout with it releases the hold.
     *
     * @return DateTimeImmutable|null When the hold ends; null when the booking is not pending and needs none.
     */
    public function open(Booking $booking, string $session_token): ?DateTimeImmutable
    {
        if (BookingStatus::Pending() !== $booking->status || null === $booking->id) {
            return null;
        }
        $expires_at = (new PaymentHoldWindow(($this->minutes)()))->expires_at($this->clock->now());
        $this->locks->create_lock($booking->property_id, $booking->accommodation_type_id, $booking->stay->check_in, $booking->stay->check_out, $session_token, $expires_at, (int) $booking->id);
        return $expires_at;
    }
}
