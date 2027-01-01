<?php

/**
 * A rate plan sold online with the booking policy a new booking would get.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Catalog\DTO;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Finance\Entity\CancellationPolicy;
use AmeliaStay\Domain\RatePlan\Entity\RatePlan;
/**
 * Rate plan and its live policy.
 */
final class PublicCatalogRatePlan
{
    /**
     * @var RatePlan
     * @readonly
     */
    public RatePlan $plan;
    /**
     * @var CancellationPolicy
     * @readonly
     */
    public CancellationPolicy $policy;
    /**
     * Constructor.
     *
     * @param RatePlan           $plan   Rate plan eligible for public booking.
     * @param CancellationPolicy $policy The plan's policy, or the property default.
     */
    public function __construct(RatePlan $plan, CancellationPolicy $policy)
    {
        $this->plan = $plan;
        $this->policy = $policy;
    }
}
