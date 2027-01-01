<?php

/**
 * Parsed occupancy limits for an accommodation type.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Availability\Service;

defined( 'ABSPATH' ) || exit;

/**
 * Resolved upper bounds for adult, child and total occupancy.
 */
final class OccupancyLimits
{
    /**
     * Maximum adults.
     *
     * @var int|null Null means no limit.
     */
    public ?int $max_adults;
    /**
     * Maximum children.
     *
     * @var int|null Null means no limit.
     */
    public ?int $max_children;
    /**
     * Maximum total occupancy.
     *
     * @var int|null Null means no limit.
     */
    public ?int $max_occupancy;
    /**
     * Constructor.
     *
     * @param int|null $max_adults    Maximum adults allowed, null means no limit.
     * @param int|null $max_children  Maximum children allowed, null means no limit.
     * @param int|null $max_occupancy Maximum total guests allowed, null means no limit.
     */
    public function __construct(?int $max_adults, ?int $max_children, ?int $max_occupancy)
    {
        $this->max_adults = $max_adults;
        $this->max_children = $max_children;
        $this->max_occupancy = $max_occupancy;
    }
    /**
     * Parse limits from an accommodation-type aggregate row.
     *
     * @param array<string, mixed> $rt_row Accommodation type row data.
     */
    public static function from_accommodation_row(array $rt_row): self
    {
        $max_adults = isset($rt_row['max_adults']) ? (int) $rt_row['max_adults'] : null;
        $max_children = isset($rt_row['max_children']) ? (int) $rt_row['max_children'] : null;
        $max_occupancy = isset($rt_row['max_occupancy']) ? (int) $rt_row['max_occupancy'] : null;
        return new self($max_adults, $max_children, $max_occupancy);
    }
}
