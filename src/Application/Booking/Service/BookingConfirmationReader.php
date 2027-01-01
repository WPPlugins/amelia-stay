<?php

/**
 * Read one eligible booking by its confirmation secret.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Booking\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Extras\Repository\BookingExtraRepositoryInterface;
use AmeliaStay\Application\Booking\DTO\BookingConfirmationView;
use AmeliaStay\Application\Payment\Port\PendingPaymentCheckInterface;
use AmeliaStay\Domain\Availability\Port\ClockProviderInterface;
use AmeliaStay\Domain\Booking\Repository\BookingConfirmationTokenRepositoryInterface;
use AmeliaStay\Domain\Booking\Repository\BookingRepositoryInterface;
use AmeliaStay\Domain\Booking\Repository\BookingLockRepositoryInterface;
use AmeliaStay\Domain\Booking\Service\ConfirmationTokenLifetime;
use AmeliaStay\Domain\Booking\ValueObject\BookingConfirmationToken;
/** Malformed, unknown, removed and expired links all have the same null result. */
final class BookingConfirmationReader
{
    /**
     * @var BookingConfirmationTokenRepositoryInterface
     */
    private BookingConfirmationTokenRepositoryInterface $tokens;
    /**
     * @var BookingRepositoryInterface
     */
    private BookingRepositoryInterface $bookings;
    /**
     * @var ConfirmationTokenLifetime
     */
    private ConfirmationTokenLifetime $lifetime;
    /**
     * @var PropertyDayCounter
     */
    private \AmeliaStay\Application\Booking\Service\PropertyDayCounter $days;
    /**
     * @var PendingPaymentCheckInterface
     */
    private PendingPaymentCheckInterface $payments;
    /**
     * @var BookingLockRepositoryInterface
     */
    private BookingLockRepositoryInterface $locks;
    /**
     * @var ClockProviderInterface
     */
    private ClockProviderInterface $clock;
    /**
     * @var BookingConfirmationAssembler
     */
    private \AmeliaStay\Application\Booking\Service\BookingConfirmationAssembler $assembler;
    /**
     * @var BookingExtraRepositoryInterface|null
     * @readonly
     */
    private ?BookingExtraRepositoryInterface $extras = null;
    /**
     * Constructor.
     *
     * @param BookingConfirmationTokenRepositoryInterface $tokens Hash lookup.
     * @param BookingRepositoryInterface                  $bookings Active bookings.
     * @param ConfirmationTokenLifetime                   $lifetime Local calendar deadline.
     * @param PropertyDayCounter                          $days Property-local today.
     * @param PendingPaymentCheckInterface                $payments Pending capture reconciliation.
     * @param BookingLockRepositoryInterface              $locks Live hold expiry.
     * @param ClockProviderInterface                      $clock Current UTC instant.
     * @param BookingConfirmationAssembler                $assembler Public view.
     * @param BookingExtraRepositoryInterface|null        $extras Booking snapshots.
     */
    public function __construct(BookingConfirmationTokenRepositoryInterface $tokens, BookingRepositoryInterface $bookings, ConfirmationTokenLifetime $lifetime, \AmeliaStay\Application\Booking\Service\PropertyDayCounter $days, PendingPaymentCheckInterface $payments, BookingLockRepositoryInterface $locks, ClockProviderInterface $clock, \AmeliaStay\Application\Booking\Service\BookingConfirmationAssembler $assembler, ?BookingExtraRepositoryInterface $extras = null)
    {
        $this->tokens = $tokens;
        $this->bookings = $bookings;
        $this->lifetime = $lifetime;
        $this->days = $days;
        $this->payments = $payments;
        $this->locks = $locks;
        $this->clock = $clock;
        $this->assembler = $assembler;
        $this->extras = $extras;
    }
    /**
     * Resolve the token before asking any gateway or exposing guest data.
     *
     * @param string $raw_token Candidate secret.
     */
    public function read(string $raw_token): ?BookingConfirmationView
    {
        $token = BookingConfirmationToken::from_string($raw_token);
        $id = null === $token ? null : $this->tokens->find_booking_id($token->hash());
        $booking = null === $id ? null : $this->bookings->find_by_id($id);
        if (null === $booking) {
            return null;
        }
        try {
            if (!$this->lifetime->is_open($booking->stay->check_out, $this->days->today($booking->property_id))) {
                return null;
            }
        } catch (\Throwable $exception) {
            return null;
        }
        $progress = null;
        if ('pending' === $booking->status->value()) {
            $progress = $this->payments->check_pending($booking);
            $booking = $this->bookings->find_by_id((int) $id);
        }
        if (null === $booking) {
            return null;
        }
        $hold = 'pending' === $booking->status->value() ? $this->locks->find_payment_hold_expiry((int) $booking->id, $this->clock->now()) : null;
        return $this->assembler->assemble($booking, $progress, $hold, ($nullsafeVariable1 = $this->extras) ? $nullsafeVariable1->find_by_booking($booking->property_id, (int) $booking->id, \true) : null);
    }
}
