<?php

/**
 * Atomic automatic hold expiry.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Booking\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Availability\Port\ClockProviderInterface;
use AmeliaStay\Domain\Booking\Repository\BookingRepositoryInterface;
use AmeliaStay\Domain\Booking\Repository\BookingAuditLogRepositoryInterface;
use AmeliaStay\Domain\Booking\ValueObject\BookingStatus;
use AmeliaStay\Domain\Booking\ValueObject\BookingAuditLog;
use AmeliaStay\Domain\Booking\ValueObject\ActorType;
use AmeliaStay\Domain\Shared\Port\TransactionManagerInterface;
use Throwable;
/** Expires one hold under the same lock used by staff edits. */
final class TentativeBookingExpiryService
{
    /**
     * @var BookingRepositoryInterface
     */
    private BookingRepositoryInterface $bookings;
    /**
     * @var BookingAuditLogRepositoryInterface
     */
    private BookingAuditLogRepositoryInterface $audit;
    /**
     * @var TransactionManagerInterface
     */
    private TransactionManagerInterface $transactions;
    /**
     * @var ClockProviderInterface
     */
    private ClockProviderInterface $clock;
    /**
     * Constructor.
     *
     * @param BookingRepositoryInterface         $bookings Booking persistence.
     * @param BookingAuditLogRepositoryInterface $audit Audit persistence.
     * @param TransactionManagerInterface        $transactions Transaction boundary.
     * @param ClockProviderInterface             $clock Current UTC instant.
     */
    public function __construct(BookingRepositoryInterface $bookings, BookingAuditLogRepositoryInterface $audit, TransactionManagerInterface $transactions, ClockProviderInterface $clock)
    {
        $this->bookings = $bookings;
        $this->audit = $audit;
        $this->transactions = $transactions;
        $this->clock = $clock;
    }
    /**
     * Expire a candidate, rechecking its deadline under lock.
     *
     * @param int $property_id Property scope.
     * @param int $booking_id Booking identity.
     * @return bool Whether this call expired the hold.
     * @throws Throwable When persistence fails.
     */
    public function expire(int $property_id, int $booking_id): bool
    {
        $this->transactions->begin();
        try {
            $booking = $this->bookings->find_by_id_for_update($property_id, $booking_id);
            $now = $this->clock->now();
            if (null === $booking || BookingStatus::Tentative() !== $booking->status || null === $booking->calendar->hold_expires_at || $booking->calendar->hold_expires_at > $now) {
                $this->transactions->commit();
                return \false;
            }
            $expiry = $booking->calendar->hold_expires_at;
            $booking->cancel('hold_expired');
            $this->bookings->save($booking);
            $this->audit->append(new BookingAuditLog($booking_id, $property_id, 'booking.hold_expired', ActorType::system(), null, array('reason' => 'hold_expired', 'hold_expires_at' => $expiry->format('c'), 'cancelled_at' => ($nullsafeVariable1 = $booking->timestamps->cancelled_at) ? $nullsafeVariable1->format('c') : null)));
            $this->transactions->commit();
            return \true;
        } catch (Throwable $error) {
            $this->transactions->rollback();
            throw $error;
        }
    }
}
