<?php

/**
 * Stay period and occupancy value object.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Booking\ValueObject;

defined( 'ABSPATH' ) || exit;

use DateTimeImmutable;
use InvalidArgumentException;
/**
 * Captures the physical parameters of a stay: dates and guest count.
 *
 * Properties are public for PHP 8.0 compatibility but should be
 * treated as immutable after construction.
 */
final class StayDetails
{
    /**
     * Arrival date (inclusive).
     *
     * @var DateTimeImmutable
     */
    public DateTimeImmutable $check_in;
    /**
     * Departure date (exclusive).
     *
     * @var DateTimeImmutable
     */
    public DateTimeImmutable $check_out;
    /**
     * Adult occupancy.
     *
     * @var int
     */
    public int $adults;
    /**
     * Child occupancy.
     *
     * @var int
     */
    public int $children;
    /**
     * Constructor.
     *
     * @param DateTimeImmutable $check_in  Arrival date.
     * @param DateTimeImmutable $check_out Departure date.
     * @param int               $adults    Adult count (must be >= 1).
     * @param int               $children  Child count (must be >= 0).
     *
     * @throws InvalidArgumentException When dates or occupancy are invalid.
     */
    public function __construct(DateTimeImmutable $check_in, DateTimeImmutable $check_out, int $adults, int $children)
    {
        if ($check_out <= $check_in) {
            throw new InvalidArgumentException('check_out must be after check_in.');
        }
        if ($adults < 1) {
            throw new InvalidArgumentException('adults must be at least 1.');
        }
        if ($children < 0) {
            throw new InvalidArgumentException('children must be zero or positive.');
        }
        $this->check_in = $check_in;
        $this->check_out = $check_out;
        $this->adults = $adults;
        $this->children = $children;
    }
}
