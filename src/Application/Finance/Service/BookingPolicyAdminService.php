<?php

/**
 * Admin operations on booking policies that guard the default-policy invariant.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Finance\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\FinanceException;
use AmeliaStay\Domain\Finance\Entity\CancellationPolicy;
use AmeliaStay\Domain\Finance\Repository\CancellationPolicyRepositoryInterface;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
/**
 * The default can only be replaced (set another policy as default), never deleted.
 */
final class BookingPolicyAdminService
{
    /**
     * @var CancellationPolicyRepositoryInterface
     * @readonly
     */
    private CancellationPolicyRepositoryInterface $policies;
    /**
     * Constructor.
     *
     * @param CancellationPolicyRepositoryInterface $policies Policy persistence.
     */
    public function __construct(CancellationPolicyRepositoryInterface $policies)
    {
        $this->policies = $policies;
    }
    /**
     * Delete a policy unless it is the property default or used by a rate plan.
     *
     * @param int $property_id Property scope.
     * @param int $policy_id   Policy id.
     *
     * @throws FinanceException 404 when missing, 409 when default or in use.
     */
    public function delete(int $property_id, int $policy_id): void
    {
        $property = new EntityId($property_id);
        $policy = $this->require_policy($property, $policy_id);
        if ($policy->is_default()) {
            throw new FinanceException('The default booking policy cannot be deleted. Set another policy as default first.', 'ameliastay_finance_default_policy_protected', 409, array('policy_id' => \absint($policy_id)));
        }
        $this->policies->delete($property, new EntityId($policy_id));
    }
    /**
     * Make a policy the property's only default.
     *
     * @param int $property_id Property scope.
     * @param int $policy_id   Policy id.
     *
     * @return array<int, CancellationPolicy> Updated policy list (default first).
     *
     * @throws FinanceException 404 when the policy is not in the property.
     */
    public function set_default(int $property_id, int $policy_id): array
    {
        $property = new EntityId($property_id);
        $this->require_policy($property, $policy_id);
        $this->policies->set_default($property, new EntityId($policy_id));
        return $this->policies->find_by_property($property);
    }
    /**
     * Load a property-scoped policy or fail with 404.
     *
     * @param EntityId $property  Property scope.
     * @param int      $policy_id Policy id.
     *
     * @throws FinanceException When not found.
     */
    private function require_policy(EntityId $property, int $policy_id): CancellationPolicy
    {
        $policy = $this->policies->find_by_id($property, new EntityId($policy_id));
        if (null === $policy) {
            throw new FinanceException('Cancellation policy not found.', 'ameliastay_finance_policy_not_found', 404, array('policy_id' => \absint($policy_id)));
        }
        return $policy;
    }
}
