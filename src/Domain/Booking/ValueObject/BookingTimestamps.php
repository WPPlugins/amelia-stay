<?php

/**
 * Booking lifecycle timestamps value object.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Booking\ValueObject;

defined( 'ABSPATH' ) || exit;

use DateTimeImmutable;
use InvalidArgumentException;
/**
 * Groups audit-trail timestamps for a booking.
 */
final class BookingTimestamps
{
    /**
     * When status transitioned to confirmed.
     *
     * @var DateTimeImmutable|null
     */
    public ?DateTimeImmutable $confirmed_at;
    /**
     * When status transitioned to cancelled.
     *
     * @var DateTimeImmutable|null
     */
    public ?DateTimeImmutable $cancelled_at;
    /**
     * Row creation timestamp.
     *
     * @var DateTimeImmutable
     */
    public DateTimeImmutable $created_at;
    /**
     * Last modification timestamp.
     *
     * @var DateTimeImmutable
     */
    public DateTimeImmutable $updated_at;
    /**
     * Constructor.
     *
     * @param DateTimeImmutable|null $confirmed_at Confirmation time.
     * @param DateTimeImmutable|null $cancelled_at Cancellation time.
     * @param DateTimeImmutable      $created_at   Creation time.
     * @param DateTimeImmutable      $updated_at   Last update time.
     *
     * @throws InvalidArgumentException When chronology invariants are violated.
     */
    public function __construct(?DateTimeImmutable $confirmed_at, ?DateTimeImmutable $cancelled_at, DateTimeImmutable $created_at, DateTimeImmutable $updated_at)
    {
        if ($updated_at < $created_at) {
            throw new InvalidArgumentException('updated_at cannot precede created_at');
        }
        if (null !== $confirmed_at && $confirmed_at < $created_at) {
            throw new InvalidArgumentException('confirmed_at cannot precede created_at');
        }
        if (null !== $cancelled_at && $cancelled_at < $created_at) {
            throw new InvalidArgumentException('cancelled_at cannot precede created_at');
        }
        if (null !== $confirmed_at && null !== $cancelled_at && $cancelled_at < $confirmed_at) {
            throw new InvalidArgumentException('cancelled_at cannot precede confirmed_at');
        }
        $this->confirmed_at = $confirmed_at;
        $this->cancelled_at = $cancelled_at;
        $this->created_at = $created_at;
        $this->updated_at = $updated_at;
    }
}
