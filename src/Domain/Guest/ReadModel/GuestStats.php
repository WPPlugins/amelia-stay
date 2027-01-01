<?php

/**
 * Derived guest statistics (not persisted).
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Guest\ReadModel;

defined( 'ABSPATH' ) || exit;

/**
 * Aggregates from `amst_bookings`.
 */
final class GuestStats
{
    /**
     * @var int
     */
    public int $guest_id;
    /**
     * @var int|null
     */
    public ?int $property_id;
    /**
     * @var int
     */
    public int $total_stays;
    /**
     * @var int|null
     */
    public ?int $total_revenue_cents;
    /**
     * @var int
     */
    public int $total_nights;
    /**
     * @var bool
     */
    public bool $is_repeat;
    /**
     * @var string|null
     */
    public ?string $first_stay_date;
    /**
     * @var string|null
     */
    public ?string $last_stay_date;
    /**
     * @var int
     */
    public int $cancelled_bookings;
    /**
     * Constructor.
     *
     * @param int         $guest_id           Guest id.
     * @param int|null    $property_id        Optional property scope used for aggregation; null means portfolio-wide.
     * @param int         $total_stays        Booked stays: confirmed, checked-in and checked-out bookings.
     * @param int|null    $total_revenue_cents Property-scoped net payments; null for portfolio-wide stats.
     * @param int         $total_nights       Sum of nights on booked stays.
     * @param bool        $is_repeat          Whether guest has more than one stay.
     * @param string|null $first_stay_date    Y-m-d check-in of the earliest booked stay.
     * @param string|null $last_stay_date     Y-m-d check-in of the latest booked stay; may be upcoming.
     * @param int         $cancelled_bookings Cancelled count.
     */
    public function __construct(int $guest_id, ?int $property_id, int $total_stays, ?int $total_revenue_cents, int $total_nights, bool $is_repeat, ?string $first_stay_date, ?string $last_stay_date, int $cancelled_bookings)
    {
        $this->guest_id = $guest_id;
        $this->property_id = $property_id;
        $this->total_stays = $total_stays;
        $this->total_revenue_cents = $total_revenue_cents;
        $this->total_nights = $total_nights;
        $this->is_repeat = $is_repeat;
        $this->first_stay_date = $first_stay_date;
        $this->last_stay_date = $last_stay_date;
        $this->cancelled_bookings = $cancelled_bookings;
    }
}
