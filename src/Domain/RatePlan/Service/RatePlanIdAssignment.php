<?php

/**
 * Post-insert id wiring for rate plan aggregates (keeps {@see RatePlan} complexity low).
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\RatePlan\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\PricingException;
use AmeliaStay\Domain\RatePlan\Entity\RatePlan;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
use ReflectionClass;
/**
 * Assigns primary key after persistence without widening {@see RatePlan} surface area.
 */
final class RatePlanIdAssignment
{
    /**
     * Utility class.
     */
    private function __construct()
    {
    }
    /**
     * Validate and persist the new id on the aggregate.
     *
     * @param RatePlan $plan Aggregate.
     * @param int      $id   Persisted id.
     *
     * @return void
     *
     * @throws PricingException When id is invalid or conflicts with an existing id.
     */
    public static function assign_after_insert(RatePlan $plan, int $id): void
    {
        if ($id < 1) {
            throw new PricingException('Invalid rate plan id after insert.', 'ameliastay_rate_plan_invalid_field', 422, array('field' => 'id'));
        }
        $existing = $plan->get_id();
        if (null !== $existing && $existing !== $id) {
            throw new PricingException('Rate plan id is immutable once assigned.', 'ameliastay_rate_plan_invalid_field', 422, array('field' => 'id'));
        }
        $prop = (new ReflectionClass(RatePlan::class))->getProperty('id');
        $prop->setAccessible(\true);
        $prop->setValue($plan, new EntityId($id));
    }
}
