<?php

/**
 * Rate plan pricing adjustments.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\RatePlan\ValueObject;

defined( 'ABSPATH' ) || exit;

/** Weekday multipliers of a rate plan. */
final class RatePlanPricingAdjustments
{
    /**
     * @var DowAdjustment
     */
    private \AmeliaStay\Domain\RatePlan\ValueObject\DowAdjustment $dow;
    /**
     * Hydrated adjustment settings.
     *
     * @param DowAdjustment $dow Weekday multipliers.
     */
    public function __construct(\AmeliaStay\Domain\RatePlan\ValueObject\DowAdjustment $dow)
    {
        $this->dow = $dow;
    }
    /** Weekday configuration used by the existing API presenter. */
    public function dow(): \AmeliaStay\Domain\RatePlan\ValueObject\DowAdjustment
    {
        return $this->dow;
    }
    /**
     * Update weekday multipliers when supplied.
     *
     * @param array<string, mixed> $data Partial payload.
     */
    public function apply_dow_update(array $data): void
    {
        if (array_key_exists('dow_adjustment', $data)) {
            $this->dow = new \AmeliaStay\Domain\RatePlan\ValueObject\DowAdjustment($data['dow_adjustment']);
        }
    }
    /**
     * Persist the weekday column.
     *
     * @return array<string, string|null>
     */
    public function to_persistence_columns(): array
    {
        return array('dow_adjustment' => $this->dow->to_json());
    }
}
