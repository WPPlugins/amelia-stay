<?php

/**
 * Resolves which booking policy applies to a new booking.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Booking\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\BookingException;
use AmeliaStay\Domain\Finance\Entity\CancellationPolicy;
use AmeliaStay\Domain\Finance\Repository\CancellationPolicyRepositoryInterface;
use AmeliaStay\Domain\Finance\ValueObject\BookingPolicySnapshot;
use AmeliaStay\Domain\Finance\ValueObject\CancellationBasis;
use AmeliaStay\Domain\RatePlan\Entity\RatePlan;
use AmeliaStay\Domain\RatePlan\Repository\RatePlanRepositoryInterface;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
/**
 * Rate plan policy, else the property default. Never falls back to an arbitrary policy.
 */
final class BookingPolicyResolver
{
    /**
     * @var CancellationPolicyRepositoryInterface
     * @readonly
     */
    private CancellationPolicyRepositoryInterface $policies;
    /**
     * @var RatePlanRepositoryInterface
     * @readonly
     */
    private RatePlanRepositoryInterface $rate_plans;
    /**
     * Constructor.
     *
     * @param CancellationPolicyRepositoryInterface $policies   Policy persistence.
     * @param RatePlanRepositoryInterface           $rate_plans Rate plan persistence.
     */
    public function __construct(CancellationPolicyRepositoryInterface $policies, RatePlanRepositoryInterface $rate_plans)
    {
        $this->policies = $policies;
        $this->rate_plans = $rate_plans;
    }
    /**
     * Resolve the policy and freeze it with the booking basis and the rate plan's meal plan.
     *
     * @param int               $property_id  Property scope.
     * @param int|null          $rate_plan_id Booking rate plan.
     * @param CancellationBasis $basis        Booking amounts.
     *
     * @throws BookingException 422 ameliastay_booking_policy_unresolved when no policy applies.
     */
    public function resolve(int $property_id, ?int $rate_plan_id, CancellationBasis $basis): BookingPolicySnapshot
    {
        $property = new EntityId($property_id);
        $plan = $this->booking_rate_plan($property_id, $rate_plan_id);
        $policy_id = ($nullsafeVariable1 = $plan) ? $nullsafeVariable1->get_cancellation_policy_id() : null;
        if (null !== $policy_id) {
            $policy = $this->policies->find_by_id($property, new EntityId($policy_id));
            $source = BookingPolicySnapshot::SOURCE_RATE_PLAN;
        } else {
            $policy = $this->policies->find_default($property);
            $source = BookingPolicySnapshot::SOURCE_PROPERTY_DEFAULT;
        }
        if (null === $policy) {
            throw new BookingException(\esc_html__('No booking policy applies to this booking: the rate plan has no booking policy and the property has no default booking policy. Set a default booking policy for the property, then try again.', 'amelia-stay'), 'ameliastay_booking_policy_unresolved', 422, array('property_id' => \absint($property_id), 'rate_plan_id' => \absint((int) $rate_plan_id)));
        }
        return new BookingPolicySnapshot($policy, $basis, $source, $rate_plan_id, ($nullsafeVariable2 = $plan) ? $nullsafeVariable2->get_meal_plan() : null);
    }
    /**
     * The live policy of each rate plan, by the same rule as {@see resolve()} and without amounts.
     *
     * Reads the property's policies once, so listing many plans costs the same as one.
     * A plan whose policy cannot be found is left out; a missing explicit policy is not
     * replaced by the property default.
     *
     * @param int                  $property_id Property scope.
     * @param array<int, RatePlan> $plans       Rate plans of the property.
     *
     * @return array<int, CancellationPolicy> Policies keyed by rate plan id.
     */
    public function policies_for_plans(int $property_id, array $plans): array
    {
        if (array() === $plans) {
            return array();
        }
        $by_id = $this->policies_by_id($property_id);
        $default = null;
        foreach ($by_id as $policy) {
            if ($policy->is_default()) {
                $default = $policy;
            }
        }
        $resolved = array();
        foreach ($plans as $plan) {
            $plan_id = $plan->get_id();
            if (null === $plan_id || $plan->get_property_id() !== $property_id) {
                continue;
            }
            $explicit = $plan->get_cancellation_policy_id();
            $policy = null === $explicit ? $default : $by_id[$explicit] ?? null;
            if (null !== $policy) {
                $resolved[$plan_id] = $policy;
            }
        }
        return $resolved;
    }
    /**
     * Every policy of the property, keyed by id.
     *
     * @param int $property_id Property scope.
     *
     * @return array<int, CancellationPolicy>
     */
    private function policies_by_id(int $property_id): array
    {
        $by_id = array();
        foreach ($this->policies->find_by_property(new EntityId($property_id)) as $policy) {
            $policy_id = $policy->id();
            if (null !== $policy_id) {
                $by_id[$policy_id->to_int()] = $policy;
            }
        }
        return $by_id;
    }
    /**
     * The booking's rate plan within the property, read once; null when missing or of another property.
     *
     * @param int      $property_id  Property scope.
     * @param int|null $rate_plan_id Rate plan id.
     */
    private function booking_rate_plan(int $property_id, ?int $rate_plan_id): ?RatePlan
    {
        if (null === $rate_plan_id || $rate_plan_id < 1) {
            return null;
        }
        $plan = $this->rate_plans->find_by_id(new EntityId($rate_plan_id));
        if (null === $plan || $plan->get_property_id() !== $property_id) {
            return null;
        }
        return $plan;
    }
}
