<?php

/**
 * One day of the public availability calendar.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Availability\ValueObject;

defined( 'ABSPATH' ) || exit;

/**
 * Whether a stay can start on the day, and whether a stay cannot end on it.
 */
final class AvailabilityCalendarDay
{
    /**
     * @var string
     * @readonly
     */
    public string $date;
    /**
     * @var bool
     * @readonly
     */
    public bool $open_for_arrival;
    /**
     * @var bool
     * @readonly
     */
    public bool $closed_to_departure;
    /**
     * @var bool
     * @readonly
     */
    public bool $held = \false;
    /**
     * Constructor.
     *
     * @param string $date                Day (Y-m-d).
     * @param bool   $open_for_arrival    A stay can start on this day.
     * @param bool   $closed_to_departure No stay can end on this day.
     * @param bool   $held                Releasing holds would open the day for arrival.
     */
    public function __construct(string $date, bool $open_for_arrival, bool $closed_to_departure, bool $held = \false)
    {
        $this->date = $date;
        $this->open_for_arrival = $open_for_arrival;
        $this->closed_to_departure = $closed_to_departure;
        $this->held = $held;
    }
}
