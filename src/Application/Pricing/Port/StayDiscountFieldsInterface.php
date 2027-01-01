<?php

/**
 * Rate plan fields of the stay discount.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Pricing\Port;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\RatePlan\Entity\RatePlan;
/**
 * Rate plan fields of an add-on that prices stays by their length. This plugin has no such
 * discount and no such fields of its own
 * ({@see \AmeliaStay\Application\Pricing\Service\NoStayDiscountFields}).
 */
interface StayDiscountFieldsInterface
{
    /**
     * Request fields that rate plan creates, replaces and patches may carry.
     *
     * @return list<string>
     */
    public function fields(): array;
    /**
     * Validate and normalize the listed fields of a rate plan write; other fields pass unchanged.
     *
     * @param array<string, mixed> $body       Submitted fields, retaining their indices.
     * @param bool                 $is_derived Existing plan's ownership state.
     * @return array<string, mixed>
     */
    public function normalize(array $body, bool $is_derived = \false): array;
    /**
     * Response fields of a listed plan.
     *
     * @param RatePlan             $plan    Listed plan.
     * @param array<int, RatePlan> $related Property plans indexed by id, ancestors included.
     * @return array<string, mixed>
     */
    public function read(RatePlan $plan, array $related): array;
    /**
     * Extra response fields of the single-plan GET only.
     *
     * @param RatePlan $plan Requested plan.
     * @return array<string, mixed>
     */
    public function read_detail(RatePlan $plan): array;
    /**
     * Nullable text columns of `amst_rate_plans` read and written together with a plan. The module that
     * lists a column also creates it (SchemaProviderInterface).
     *
     * @return list<string>
     */
    public function columns(): array;
    /**
     * Put the values of the listed columns on a loaded plan.
     *
     * @param RatePlan             $plan Loaded plan.
     * @param array<string, mixed> $row  Database row with the listed columns.
     */
    public function hydrate(RatePlan $plan, array $row): void;
    /**
     * Values of the listed columns for a plan that is saved.
     *
     * @param RatePlan $plan Saved plan.
     * @return array<string, string|null>
     */
    public function to_row(RatePlan $plan): array;
    /**
     * Apply the listed request fields of a create or update that core already applied to the plan,
     * with the rules for a plan that gained or lost its parent.
     *
     * @param RatePlan             $plan        Plan with its other fields applied.
     * @param array<string, mixed> $data        Applied payload.
     * @param bool                 $was_derived Whether the plan had a parent before.
     */
    public function apply(RatePlan $plan, array $data, bool $was_derived): void;
}
