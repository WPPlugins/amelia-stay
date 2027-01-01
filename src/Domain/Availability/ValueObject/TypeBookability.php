<?php

/**
 * Whether an accommodation type can be booked for a stay, and on which rate plans.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Availability\ValueObject;

defined( 'ABSPATH' ) || exit;

/**
 * Outcome of one accommodation type for one stay. Immutable.
 */
final class TypeBookability
{
    /**
     * @var bool
     * @readonly
     */
    public bool $bookable;
    /**
     * @var string|null
     * @readonly
     */
    public ?string $reason;
    /**
     * @var array<int, \AmeliaStay\Domain\Restriction\ValueObject\RestrictionViolation>
     * @readonly
     */
    public array $violations;
    /**
     * @var int
     * @readonly
     */
    public int $units;
    /**
     * @var array<int, AvailabilityResult>
     * @readonly
     */
    public array $plans;
    /**
     * Constructor.
     *
     * @param bool                                                                        $bookable   At least one rate plan can be booked.
     * @param string|null                                                                 $reason     Why not, when not bookable.
     * @param array<int, \AmeliaStay\Domain\Restriction\ValueObject\RestrictionViolation> $violations Detail of the reason.
     * @param int                                                                         $units      Units left on the tightest night; 0 when unknown.
     * @param array<int, AvailabilityResult>                                              $plans      Results of the plans sold for this type, keyed by rate plan id.
     */
    public function __construct(bool $bookable, ?string $reason, array $violations, int $units, array $plans)
    {
        $this->bookable = $bookable;
        $this->reason = $reason;
        $this->violations = $violations;
        $this->units = $units;
        $this->plans = $plans;
    }
}
