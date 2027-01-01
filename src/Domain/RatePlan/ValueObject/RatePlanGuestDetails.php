<?php

/**
 * Guest-facing details of a rate plan.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\RatePlan\ValueObject;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\PricingException;
use AmeliaStay\Domain\RatePlan\Service\RatePlanValidation;
use AmeliaStay\Domain\Shared\ValueObject\ValueObject;
/**
 * Description and meal plan: what guests read about a rate, with no effect on its price.
 */
final class RatePlanGuestDetails implements ValueObject
{
    /**
     * @var string|null
     * @readonly
     */
    private ?string $description;
    /**
     * @var MealPlan|null
     * @readonly
     */
    private ?\AmeliaStay\Domain\RatePlan\ValueObject\MealPlan $meal_plan;
    /**
     * Constructor.
     *
     * @param string|null   $description Guest-facing description, or null.
     * @param MealPlan|null $meal_plan   Meal plan, or null when not set.
     */
    public function __construct(?string $description, ?\AmeliaStay\Domain\RatePlan\ValueObject\MealPlan $meal_plan)
    {
        $this->description = $description;
        $this->meal_plan = $meal_plan;
    }
    /**
     * Guest-facing description, or null.
     */
    public function description(): ?string
    {
        return $this->description;
    }
    /**
     * Meal plan key, or null when not set.
     */
    public function meal_plan_key(): ?string
    {
        return ($nullsafeVariable1 = $this->meal_plan) ? $nullsafeVariable1->value : null;
    }
    /**
     * Copy with the keys present in a partial payload; an explicit null clears, an absent key keeps.
     *
     * @param array<string, mixed> $data Partial payload.
     *
     * @throws PricingException When a present value is invalid.
     */
    public function with_patch(array $data): self
    {
        $description = \array_key_exists('description', $data) ? RatePlanValidation::normalize_description($data['description']) : $this->description;
        $meal_plan = \array_key_exists('meal_plan', $data) ? \AmeliaStay\Domain\RatePlan\ValueObject\MealPlan::from_input($data['meal_plan']) : $this->meal_plan;
        return new self($description, $meal_plan);
    }
    /**
     * Structural equality comparison.
     *
     * @param object $other Other value.
     */
    public function equals(object $other): bool
    {
        return $other instanceof self && $this->description === $other->description && $this->meal_plan === $other->meal_plan;
    }
}
