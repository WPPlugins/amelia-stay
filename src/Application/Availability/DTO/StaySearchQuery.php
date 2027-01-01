<?php

/**
 * What a guest searches for: a property, stay dates and a party.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Availability\DTO;

defined( 'ABSPATH' ) || exit;

use DateTimeImmutable;
/**
 * Input of the public search results.
 */
final class StaySearchQuery
{
    /**
     * @var int
     */
    public int $property_id;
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
    public int $children = 0;
    /**
     * @var int
     */
    public int $low_units_threshold = 5;
    /**
     * Constructor.
     *
     * @param int               $property_id         Property id.
     * @param DateTimeImmutable $check_in            Arrival date.
     * @param DateTimeImmutable $check_out           Departure date (not a night of the stay).
     * @param int               $adults              Adults.
     * @param int               $children            Children.
     * @param int               $low_units_threshold Units left are shown only at or below this number.
     */
    public function __construct(int $property_id, DateTimeImmutable $check_in, DateTimeImmutable $check_out, int $adults, int $children = 0, int $low_units_threshold = 5)
    {
        $this->property_id = $property_id;
        $this->check_in = $check_in;
        $this->check_out = $check_out;
        $this->adults = $adults;
        $this->children = $children;
        $this->low_units_threshold = $low_units_threshold;
    }
}
