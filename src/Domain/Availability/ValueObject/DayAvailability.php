<?php

/**
 * Per-calendar-day inventory snapshot (range search).
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Availability\ValueObject;

defined( 'ABSPATH' ) || exit;

/**
 * Inventory snapshot for one night in a range response.
 */
final class DayAvailability
{
    /**
     * @var bool
     */
    private bool $available;
    /**
     * @var int
     */
    private int $remaining_units;
    /**
     * Constructor.
     *
     * @param bool $available       Whether at least one unit remains that night.
     * @param int  $remaining_units Sellable minus booked minus locks for that night.
     */
    public function __construct(bool $available, int $remaining_units)
    {
        $this->available = $available;
        $this->remaining_units = $remaining_units;
    }
    /**
     * Whether any unit is sellable that night.
     */
    public function available(): bool
    {
        return $this->available;
    }
    /**
     * Remaining sellable units that night.
     */
    public function remaining_units(): int
    {
        return $this->remaining_units;
    }
}
