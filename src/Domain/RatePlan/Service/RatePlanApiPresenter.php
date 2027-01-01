<?php

/**
 * REST array shape for rate plans (keeps {@see RatePlan} complexity low).
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\RatePlan\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\RatePlan\Entity\RatePlan;
use AmeliaStay\Domain\RatePlan\ValueObject\RatePlanGuestDetails;
use AmeliaStay\Domain\RatePlan\ValueObject\RatePlanPricingAdjustments;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
use AmeliaStay\Domain\Shared\ValueObject\UtcTimestamps;
use ReflectionProperty;
/**
 * Builds API payloads using public accessors plus reflection for fields without getters.
 */
final class RatePlanApiPresenter
{
    /**
     * Utility class.
     */
    private function __construct()
    {
    }
    /**
     * API representation matching the historical {@see RatePlan::to_api_array()} contract.
     *
     * @param RatePlan $plan Aggregate.
     *
     * @return array<string, mixed>
     */
    public static function to_api_array(RatePlan $plan): array
    {
        $slug = (string) self::read_private($plan, 'slug');
        $guest = self::read_private($plan, 'guest_details');
        $adjustments = self::read_private($plan, 'adjustments');
        $sort_order = (int) self::read_private($plan, 'sort_order');
        $timestamps = self::read_private($plan, 'timestamps');
        $dow_arr = array();
        if ($adjustments instanceof RatePlanPricingAdjustments) {
            $dow_arr = $adjustments->dow()->to_array();
        }
        $created = '';
        $updated = '';
        if ($timestamps instanceof UtcTimestamps) {
            $created = $timestamps->created();
            $updated = $timestamps->updated();
        }
        $out = array('id' => $plan->get_id(), 'property_id' => $plan->get_property_id(), 'parent_rate_plan_id' => $plan->get_parent_rate_plan_id(), 'name' => $plan->get_name(), 'slug' => $slug, 'description' => $guest instanceof RatePlanGuestDetails ? $guest->description() : null, 'meal_plan' => $plan->get_meal_plan(), 'is_public' => $plan->is_public(), 'cancellation_policy_id' => $plan->get_cancellation_policy_id(), 'dow_adjustment' => $dow_arr, 'sort_order' => $sort_order, 'min_advance_hours' => $plan->get_min_advance_hours(), 'status' => $plan->get_status(), 'created_at' => $created, 'updated_at' => $updated);
        if ($plan->is_derived()) {
            $out['derivation'] = array('type' => $plan->get_derivation_type(), 'percentage_factor' => $plan->get_derivation_percentage_factor(), 'fixed_delta_cents' => $plan->get_derivation_fixed_delta_cents(), 'cost_floor_cents' => $plan->get_cost_floor_cents(), 'cascade_stop_sell' => $plan->is_cascade_stop_sell());
        } else {
            $out['derivation'] = null;
        }
        return $out;
    }
    /**
     * Read a private property for API serialization.
     *
     * @param RatePlan $plan Aggregate.
     * @param string   $name Property name.
     *
     * @return mixed
     */
    private static function read_private(RatePlan $plan, string $name)
    {
        $prop = new ReflectionProperty(RatePlan::class, $name);
        $prop->setAccessible(\true);
        return $prop->getValue($plan);
    }
}
