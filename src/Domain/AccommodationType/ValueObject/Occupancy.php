<?php

/**
 * Accommodation type occupancy limits.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\AccommodationType\ValueObject;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\AccommodationTypeException;
use AmeliaStay\Domain\Shared\ValueObject\ValueObject;
/**
 * Enforces base ≤ max and max_adults + max_children ≤ max_occupancy.
 */
final class Occupancy implements ValueObject
{
    /**
     * Base guests included in base rate.
     *
     * @var int
     */
    private int $base_occupancy;
    /**
     * Hard cap including extra guests.
     *
     * @var int
     */
    private int $max_occupancy;
    /**
     * Maximum adult guests.
     *
     * @var int
     */
    private int $max_adults;
    /**
     * Maximum child guests.
     *
     * @var int
     */
    private int $max_children;
    /**
     * Constructor.
     *
     * @param int $base_occupancy Base occupancy (positive).
     * @param int $max_occupancy  Max occupancy (positive).
     * @param int $max_adults     Max adults (positive).
     * @param int $max_children   Max children (non-negative).
     *
     * @throws AccommodationTypeException When invariants are violated.
     */
    public function __construct(int $base_occupancy, int $max_occupancy, int $max_adults, int $max_children)
    {
        self::assert_positive_limits($base_occupancy, $max_occupancy, $max_adults, $max_children);
        self::assert_capacity_invariants($base_occupancy, $max_occupancy, $max_adults, $max_children);
        $this->base_occupancy = $base_occupancy;
        $this->max_occupancy = $max_occupancy;
        $this->max_adults = $max_adults;
        $this->max_children = $max_children;
    }
    /**
     * Validate individual occupancy bounds.
     *
     * @param int $base_occupancy Base occupancy.
     * @param int $max_occupancy  Max occupancy.
     * @param int $max_adults     Max adults.
     * @param int $max_children   Max children.
     *
     * @throws AccommodationTypeException When a value is outside its allowed range.
     */
    private static function assert_positive_limits(int $base_occupancy, int $max_occupancy, int $max_adults, int $max_children): void
    {
        if ($base_occupancy < 1) {
            throw new AccommodationTypeException('Base occupancy must be a positive integer.', 'ameliastay_accommodation_type_invalid_field', 422, array('field' => 'base_occupancy'));
        }
        if ($max_occupancy < 1) {
            throw new AccommodationTypeException('Max occupancy must be a positive integer.', 'ameliastay_accommodation_type_invalid_field', 422, array('field' => 'max_occupancy'));
        }
        if ($max_adults < 1) {
            throw new AccommodationTypeException('Max adults must be a positive integer.', 'ameliastay_accommodation_type_invalid_field', 422, array('field' => 'max_adults'));
        }
        if ($max_children < 0) {
            throw new AccommodationTypeException('Max children cannot be negative.', 'ameliastay_accommodation_type_invalid_field', 422, array('field' => 'max_children'));
        }
    }
    /**
     * Validate relationships between occupancy limits.
     *
     * @param int $base_occupancy Base occupancy.
     * @param int $max_occupancy  Max occupancy.
     * @param int $max_adults     Max adults.
     * @param int $max_children   Max children.
     *
     * @throws AccommodationTypeException When a capacity invariant is violated.
     */
    private static function assert_capacity_invariants(int $base_occupancy, int $max_occupancy, int $max_adults, int $max_children): void
    {
        if ($base_occupancy > $max_occupancy) {
            throw new AccommodationTypeException('Base occupancy cannot exceed max occupancy.', 'ameliastay_accommodation_type_invalid_occupancy', 422, array('field' => 'base_occupancy', 'message' => 'base_occupancy must be less than or equal to max_occupancy.'));
        }
        if ($base_occupancy > $max_adults + $max_children) {
            throw new AccommodationTypeException('Base occupancy cannot exceed adult and child capacity.', 'ameliastay_accommodation_type_invalid_occupancy', 422, array('field' => 'base_occupancy', 'message' => 'base_occupancy must be less than or equal to max_adults + max_children.'));
        }
        if ($max_adults > $max_occupancy) {
            throw new AccommodationTypeException('Max adults cannot exceed max occupancy.', 'ameliastay_accommodation_type_invalid_occupancy', 422, array('field' => 'max_adults', 'message' => 'max_adults must be less than or equal to max_occupancy.'));
        }
        if ($max_adults + $max_children > $max_occupancy) {
            throw new AccommodationTypeException('Max adults plus max children cannot exceed max occupancy.', 'ameliastay_accommodation_type_invalid_occupancy', 422, array('field' => 'max_children', 'message' => 'max_adults + max_children must be less than or equal to max_occupancy.'));
        }
    }
    /**
     * Base occupancy.
     */
    public function base_occupancy(): int
    {
        return $this->base_occupancy;
    }
    /**
     * Max occupancy.
     */
    public function max_occupancy(): int
    {
        return $this->max_occupancy;
    }
    /**
     * Max adults.
     */
    public function max_adults(): int
    {
        return $this->max_adults;
    }
    /**
     * Max children.
     */
    public function max_children(): int
    {
        return $this->max_children;
    }
    /**
     * Persistable / API array.
     *
     * @return array<string, int>
     */
    public function to_array(): array
    {
        return array('base_occupancy' => $this->base_occupancy, 'max_occupancy' => $this->max_occupancy, 'max_adults' => $this->max_adults, 'max_children' => $this->max_children);
    }
    /**
     * {@inheritDoc}
     *
     * @param object $other Other value object.
     */
    public function equals(object $other): bool
    {
        return $other instanceof self && $this->base_occupancy === $other->base_occupancy && $this->max_occupancy === $other->max_occupancy && $this->max_adults === $other->max_adults && $this->max_children === $other->max_children;
    }
}
