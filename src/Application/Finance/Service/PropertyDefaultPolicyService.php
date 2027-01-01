<?php

/**
 * Keeps the invariant that every property has exactly one default booking policy.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Finance\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\FinanceException;
use AmeliaStay\Domain\Finance\Entity\CancellationPolicy;
use AmeliaStay\Domain\Finance\Repository\CancellationPolicyRepositoryInterface;
use AmeliaStay\Domain\Finance\Service\DefaultBookingPolicyFactory;
use AmeliaStay\Domain\Shared\Port\TransactionManagerInterface;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
/**
 * Provisions the "Free cancellation" default when a property has none (idempotent).
 */
final class PropertyDefaultPolicyService
{
    /**
     * @var CancellationPolicyRepositoryInterface
     * @readonly
     */
    private CancellationPolicyRepositoryInterface $policies;
    /**
     * @var TransactionManagerInterface
     * @readonly
     */
    private TransactionManagerInterface $transactions;
    /**
     * Constructor.
     *
     * @param CancellationPolicyRepositoryInterface $policies     Policy persistence.
     * @param TransactionManagerInterface           $transactions Transaction boundaries (joins outer transactions).
     */
    public function __construct(CancellationPolicyRepositoryInterface $policies, TransactionManagerInterface $transactions)
    {
        $this->policies = $policies;
        $this->transactions = $transactions;
    }
    /**
     * Return the property's default policy, creating "Free cancellation" when none exists.
     *
     * @param int $property_id Property id.
     *
     * @throws \Throwable FinanceException when the policy cannot be saved or marked as default.
     */
    public function ensure_default(int $property_id): CancellationPolicy
    {
        $property = new EntityId($property_id);
        $this->transactions->begin();
        try {
            $this->policies->lock_property($property);
            $existing = $this->policies->find_default_for_update($property);
            if (null !== $existing) {
                $this->transactions->commit();
                return $existing;
            }
            $saved = $this->policies->save(DefaultBookingPolicyFactory::free_cancellation($property, \__('Free cancellation', 'amelia-stay')));
            $this->policies->set_default($property, self::require_id($saved));
            $this->transactions->commit();
        } catch (\Throwable $e) {
            $this->transactions->rollback();
            throw $e;
        }
        return $saved->with_default_flag(\true);
    }
    /**
     * Persisted id of a saved policy.
     *
     * @param CancellationPolicy $policy Saved policy.
     *
     * @throws FinanceException When the repository returned an unsaved policy.
     */
    private static function require_id(CancellationPolicy $policy): EntityId
    {
        $id = $policy->id();
        if (null === $id) {
            throw new FinanceException('Default booking policy could not be saved.', 'ameliastay_finance_error', 500);
        }
        return $id;
    }
}
