<?php

/**
 * Serializes booking policy mutations within a property.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Persistence\Finance;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\FinanceException;
/** All callers lock the property before locking a policy. */
final class CancellationPolicyLockQuery
{
    /**
     * @var object
     * @readonly
     */
    private object $wpdb;
    /**
     * Constructor.
     *
     * @param object $wpdb Database connection.
     */
    public function __construct(object $wpdb)
    {
        $this->wpdb = $wpdb;
    }
    /**
     * Lock an existing property, including one without any policies.
     *
     * @param int $property_id Property scope.
     * @throws FinanceException When the property is absent or unavailable.
     */
    public function property(int $property_id): void
    {
        $wpdb = $this->wpdb;
        $found = $wpdb->get_var($wpdb->prepare('SELECT id FROM %i WHERE id = %d AND status <> %s FOR UPDATE', $wpdb->prefix . 'amst_properties', $property_id, 'deleted'));
        if (null === $found) {
            throw new FinanceException('Property is not available for policy changes.', 'ameliastay_finance_error', 500);
        }
    }
    /**
     * Recheck ownership and existence before replacing a persisted policy's rules.
     *
     * @param int $property_id Property scope.
     * @param int $policy_id Policy id.
     * @throws FinanceException When the policy disappeared or belongs to another property.
     */
    public function existing(int $property_id, int $policy_id): void
    {
        $wpdb = $this->wpdb;
        $found = $wpdb->get_var($wpdb->prepare('SELECT id FROM %i WHERE property_id = %d AND id = %d FOR UPDATE', $wpdb->prefix . 'amst_cancellation_policies', $property_id, $policy_id));
        if (null === $found) {
            throw new FinanceException('Cancellation policy not found.', 'ameliastay_finance_policy_not_found', 404);
        }
    }
    /**
     * Recheck the policy under its row lock before deleting any children.
     *
     * @param int $property_id Property scope.
     * @param int $policy_id Policy id.
     * @throws FinanceException When missing or currently default.
     */
    public function deletable(int $property_id, int $policy_id): void
    {
        $wpdb = $this->wpdb;
        $flag = $wpdb->get_var($wpdb->prepare('SELECT is_default FROM %i WHERE property_id = %d AND id = %d FOR UPDATE', $wpdb->prefix . 'amst_cancellation_policies', $property_id, $policy_id));
        if (null === $flag) {
            throw new FinanceException('Cancellation policy not found.', 'ameliastay_finance_policy_not_found', 404);
        }
        if (1 === (int) $flag) {
            throw new FinanceException('Set another booking policy as default first.', 'ameliastay_finance_default_policy_protected', 409, array('policy_id' => absint($policy_id)));
        }
    }
}
