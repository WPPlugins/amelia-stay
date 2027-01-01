<?php

/**
 * Mutable stacking and lifecycle fields for charge rules.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Finance\ValueObject;

defined( 'ABSPATH' ) || exit;

/**
 * Groups behaviour flags so the entity stays small for PHPMD.
 */
final class ChargeRuleBehaviour
{
    /**
     * @var bool
     */
    public bool $is_inclusive;
    /**
     * @var bool
     */
    public bool $is_compound;
    /**
     * @var int
     */
    public int $sort_order;
    /**
     * @var int|null
     */
    public ?int $exemption_min_nights;
    /**
     * @var int|null
     */
    public ?int $max_nights_charged;
    /**
     * @var bool
     */
    public bool $is_active;
    /**
     * Constructor.
     *
     * @param bool     $is_inclusive         Embedded in displayed accommodation price.
     * @param bool     $is_compound          Stack on prior exclusive taxes only.
     * @param int      $sort_order           Application order ascending.
     * @param int|null $exemption_min_nights Skip when nights >= value; null = never exempt.
     * @param int|null $max_nights_charged   Maximum eligible nights charged by nightly flat or percentage rules.
     * @param bool     $is_active            When false, calculator ignores.
     */
    public function __construct(bool $is_inclusive, bool $is_compound, int $sort_order, ?int $exemption_min_nights, ?int $max_nights_charged, bool $is_active)
    {
        $this->is_inclusive = $is_inclusive;
        $this->is_compound = $is_compound;
        $this->sort_order = $sort_order;
        $this->exemption_min_nights = $exemption_min_nights;
        $this->max_nights_charged = $max_nights_charged;
        $this->is_active = $is_active;
    }
    /**
     * Whether the stay is long enough that this rule is exempt.
     *
     * @param int $nights Stay nights.
     */
    public function is_exempt_for_stay(int $nights): bool
    {
        return null !== $this->exemption_min_nights && $nights >= $this->exemption_min_nights;
    }
    /**
     * Nights that should be billed for night-based charges.
     *
     * @param int $nights Stay nights.
     */
    public function chargeable_nights(int $nights): int
    {
        if (null === $this->max_nights_charged) {
            return $nights;
        }
        return \min($nights, $this->max_nights_charged);
    }
}
