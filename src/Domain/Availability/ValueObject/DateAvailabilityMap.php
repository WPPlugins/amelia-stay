<?php

/**
 * Map of calendar date (Y-m-d) to per-day inventory for range search.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Availability\ValueObject;

defined( 'ABSPATH' ) || exit;

/**
 * Immutable map from Y-m-d to {@see DayAvailability}.
 */
final class DateAvailabilityMap
{
    /**
     * @var array<string, DayAvailability>
     */
    private array $entries;
    /**
     * Constructor.
     *
     * @param array<string, DayAvailability> $entries Y-m-d keys.
     */
    public function __construct(array $entries)
    {
        $this->entries = $entries;
    }
    /**
     * Map entries keyed by calendar date.
     *
     * @return array<string, DayAvailability>
     */
    public function entries(): array
    {
        return $this->entries;
    }
}
