<?php

/**
 * Core rate plan fields of the stay discount: none.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Pricing\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Pricing\Port\StayDiscountFieldsInterface;
use AmeliaStay\Domain\RatePlan\Entity\RatePlan;
/** Adds no request, response or stored field to rate plans. */
final class NoStayDiscountFields implements StayDiscountFieldsInterface
{
    /**
     * No extra request field.
     *
     * @return list<string>
     */
    public function fields(): array
    {
        return array();
    }
    /**
     * Bodies pass unchanged.
     *
     * @param array<string, mixed> $body       Submitted fields.
     * @param bool                 $is_derived Existing plan's ownership state.
     * @return array<string, mixed>
     */
    public function normalize(array $body, bool $is_derived = \false): array
    {
        unset($is_derived);
        return $body;
    }
    /**
     * No extra response field.
     *
     * @param RatePlan             $plan    Listed plan.
     * @param array<int, RatePlan> $related Property plans indexed by id.
     * @return array<string, mixed>
     */
    public function read(RatePlan $plan, array $related): array
    {
        unset($plan, $related);
        return array();
    }
    /**
     * No extra detail field.
     *
     * @param RatePlan $plan Requested plan.
     * @return array<string, mixed>
     */
    public function read_detail(RatePlan $plan): array
    {
        unset($plan);
        return array();
    }
    /**
     * No extra column: a stored value is neither read nor changed by a save.
     *
     * @return list<string>
     */
    public function columns(): array
    {
        return array();
    }
    /**
     * Nothing to read.
     *
     * @param RatePlan             $plan Loaded plan.
     * @param array<string, mixed> $row  Database row.
     */
    public function hydrate(RatePlan $plan, array $row): void
    {
        unset($plan, $row);
    }
    /**
     * Nothing to write.
     *
     * @param RatePlan $plan Saved plan.
     * @return array<string, string|null>
     */
    public function to_row(RatePlan $plan): array
    {
        unset($plan);
        return array();
    }
    /**
     * Nothing to apply.
     *
     * @param RatePlan             $plan        Plan.
     * @param array<string, mixed> $data        Applied payload.
     * @param bool                 $was_derived Whether the plan had a parent before.
     */
    public function apply(RatePlan $plan, array $data, bool $was_derived): void
    {
        unset($plan, $data, $was_derived);
    }
}
