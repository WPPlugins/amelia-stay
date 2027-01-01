<?php

/**
 * Idempotent backfill of the per-property default booking policy.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Finance\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Finance\Repository\CancellationPolicyRepositoryInterface;
/**
 * Provisions "Free cancellation" for every non-deleted property without a default.
 *
 * A property that already has a default is never touched, so a second run creates nothing.
 */
final class DefaultBookingPolicyBackfill
{
    /**
     * @var CancellationPolicyRepositoryInterface
     * @readonly
     */
    private CancellationPolicyRepositoryInterface $policies;
    /**
     * @var PropertyDefaultPolicyService
     * @readonly
     */
    private \AmeliaStay\Application\Finance\Service\PropertyDefaultPolicyService $defaults;
    /**
     * Constructor.
     *
     * @param CancellationPolicyRepositoryInterface $policies Policy persistence.
     * @param PropertyDefaultPolicyService          $defaults Default provisioning.
     */
    public function __construct(CancellationPolicyRepositoryInterface $policies, \AmeliaStay\Application\Finance\Service\PropertyDefaultPolicyService $defaults)
    {
        $this->policies = $policies;
        $this->defaults = $defaults;
    }
    /**
     * Run the backfill.
     *
     * @return list<int> Ids of properties that received a default.
     *
     * @throws \Throwable When provisioning fails for a property.
     */
    public function run(): array
    {
        $provisioned = array();
        foreach ($this->policies->property_ids_without_default() as $property_id) {
            $this->defaults->ensure_default($property_id);
            $provisioned[] = $property_id;
        }
        return $provisioned;
    }
}
