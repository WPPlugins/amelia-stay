<?php

/**
 * Per-day availability of a property over a date range.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Availability\ValueObject;

defined( 'ABSPATH' ) || exit;

/**
 * Ordered days of the public availability calendar.
 */
final class AvailabilityCalendar
{
    /**
     * @var AvailabilityCalendarDay[]
     */
    private array $days;
    /**
     * Constructor.
     *
     * @param AvailabilityCalendarDay[] $days Days in ascending order.
     */
    public function __construct(array $days)
    {
        $this->days = $days;
    }
    /**
     * Days in ascending order.
     *
     * @return AvailabilityCalendarDay[]
     */
    public function days(): array
    {
        return $this->days;
    }
}
