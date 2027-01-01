<?php

/**
 * Single-stay availability check input.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Availability\ValueObject;

defined( 'ABSPATH' ) || exit;

use DateTimeImmutable;
/**
 * The check-out date is exclusive (same convention as {@see \AmeliaStay\Domain\Restriction\Service\RestrictionEvaluator}).
 */
final class AvailabilityQuery
{
    /**
     * Property id.
     *
     * @var int
     */
    public int $property_id;
    /**
     * Accommodation type id.
     *
     * @var int
     */
    public int $accommodation_type_id;
    /**
     * Rate plan id.
     *
     * @var int
     */
    public int $rate_plan_id;
    /**
     * Arrival date (date-only used).
     *
     * @var DateTimeImmutable
     */
    public DateTimeImmutable $check_in;
    /**
     * Exclusive departure date.
     *
     * @var DateTimeImmutable
     */
    public DateTimeImmutable $check_out;
    /**
     * Adult guests.
     *
     * @var int
     */
    public int $adults;
    /**
     * Child guests.
     *
     * @var int
     */
    public int $children;
    /**
     * Transactional and workflow flags.
     *
     * @var AvailabilityQueryContext
     */
    public \AmeliaStay\Domain\Availability\ValueObject\AvailabilityQueryContext $context;
    /**
     * Creates a single-stay availability query.
     *
     * @param int                           $property_id    Property id.
     * @param int                           $accommodation_type_id   Accommodation type id.
     * @param int                           $rate_plan_id   Rate plan id.
     * @param DateTimeImmutable             $check_in       Arrival date (date-only used).
     * @param DateTimeImmutable             $check_out      Exclusive departure date.
     * @param int                           $adults         Adult guests.
     * @param int                           $children       Child guests.
     * @param AvailabilityQueryContext|null $context        Optional flags; defaults to public-booking behaviour.
     */
    public function __construct(int $property_id, int $accommodation_type_id, int $rate_plan_id, DateTimeImmutable $check_in, DateTimeImmutable $check_out, int $adults, int $children, ?\AmeliaStay\Domain\Availability\ValueObject\AvailabilityQueryContext $context = null)
    {
        $this->property_id = $property_id;
        $this->accommodation_type_id = $accommodation_type_id;
        $this->rate_plan_id = $rate_plan_id;
        $this->check_in = $check_in;
        $this->check_out = $check_out;
        $this->adults = $adults;
        $this->children = $children;
        $this->context = $context ?? new \AmeliaStay\Domain\Availability\ValueObject\AvailabilityQueryContext();
    }
}
