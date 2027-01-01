<?php

/**
 * Stay coordinates and identifiers for a manual admin booking.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Booking\Command;

defined( 'ABSPATH' ) || exit;

use DateTimeImmutable;
/**
 * Property, accommodation, dates, occupancy, and optional rate override for admin bookings.
 */
final class AdminBookingStaySection
{
    /**
     * @var int
     */
    public int $property_id;
    /**
     * @var int
     */
    public int $accommodation_type_id;
    /**
     * @var DateTimeImmutable
     */
    public DateTimeImmutable $check_in;
    /**
     * @var DateTimeImmutable
     */
    public DateTimeImmutable $check_out;
    /**
     * @var int
     */
    public int $adults;
    /**
     * @var int
     */
    public int $children;
    /**
     * @var int|null
     */
    public ?int $rate_plan_id;
    /**
     * @var int|null
     */
    public ?int $nightly_rate_override_cents;
    /**
     * @var int|null
     */
    public ?int $accommodation_id = null;
    /**
     * Constructor.
     *
     * @param int               $property_id                   Property scope.
     * @param int               $accommodation_type_id                  Accommodation type FK.
     * @param DateTimeImmutable $check_in                      Arrival (date-only UTC).
     * @param DateTimeImmutable $check_out                     Exclusive departure.
     * @param int               $adults                        Adult count.
     * @param int               $children                      Child count.
     * @param int|null          $rate_plan_id                  Plan FK when not using a nightly override.
     * @param int|null          $nightly_rate_override_cents   Flat nightly amount in minor units when set.
     * @param int|null          $accommodation_id              Optional physical accommodation assignment.
     */
    public function __construct(int $property_id, int $accommodation_type_id, DateTimeImmutable $check_in, DateTimeImmutable $check_out, int $adults, int $children, ?int $rate_plan_id, ?int $nightly_rate_override_cents, ?int $accommodation_id = null)
    {
        $this->property_id = $property_id;
        $this->accommodation_type_id = $accommodation_type_id;
        $this->check_in = $check_in;
        $this->check_out = $check_out;
        $this->adults = $adults;
        $this->children = $children;
        $this->rate_plan_id = $rate_plan_id;
        $this->nightly_rate_override_cents = $nightly_rate_override_cents;
        $this->accommodation_id = $accommodation_id;
    }
    /**
     * Whether a positive nightly override replaces the rate plan grid.
     */
    public function uses_nightly_override(): bool
    {
        return null !== $this->nightly_rate_override_cents && $this->nightly_rate_override_cents > 0;
    }
}
