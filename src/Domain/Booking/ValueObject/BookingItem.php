<?php

/**
 * Single-night rate line within a booking.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Booking\ValueObject;

defined( 'ABSPATH' ) || exit;

use DateTimeImmutable;
use InvalidArgumentException;
/**
 * Immutable value object representing one night of a stay.
 */
final class BookingItem
{
    /**
     * Property scope.
     *
     * @var int
     */
    public int $property_id;
    /**
     * Owning booking PK.
     *
     * @var int
     */
    public int $booking_id;
    /**
     * The specific night this row covers.
     *
     * @var DateTimeImmutable
     */
    public DateTimeImmutable $stay_date;
    /**
     * Nightly rate in minor currency unit.
     *
     * @var int
     */
    public int $rate_amount_cents;
    /**
     * Rate plan used for this night (audit trail).
     *
     * @var int|null
     */
    public ?int $rate_plan_id;
    /**
     * Constructor.
     *
     * @param int               $property_id      Property scope.
     * @param int               $booking_id       Owning booking PK.
     * @param DateTimeImmutable $stay_date        The specific night this row covers.
     * @param int               $rate_amount_cents Nightly rate in minor currency unit.
     * @param int|null          $rate_plan_id     Rate plan used for this night (audit trail).
     */
    public function __construct(int $property_id, int $booking_id, DateTimeImmutable $stay_date, int $rate_amount_cents, ?int $rate_plan_id)
    {
        $this->property_id = $property_id;
        $this->booking_id = $booking_id;
        $this->stay_date = $stay_date;
        $this->rate_amount_cents = $rate_amount_cents;
        $this->rate_plan_id = $rate_plan_id;
    }
    /**
     * Return a copy with a different booking_id (used post-insert).
     *
     * @param int $booking_id New booking PK.
     *
     * @return self
     *
     * @throws InvalidArgumentException When booking_id is not positive.
     */
    public function with_booking_id(int $booking_id): self
    {
        if ($booking_id < 1) {
            throw new InvalidArgumentException('booking_id must be a positive integer');
        }
        return new self($this->property_id, $booking_id, $this->stay_date, $this->rate_amount_cents, $this->rate_plan_id);
    }
}
