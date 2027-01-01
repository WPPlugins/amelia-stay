<?php

/**
 * SQL for the per-property default booking policy flag.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\Persistence\Finance;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\FinanceException;
/**
 * Reads and moves `amst_cancellation_policies.is_default`; every statement is property scoped.
 */
final class CancellationPolicyDefaultQuery
{
    /**
     * WordPress database access object (`wpdb`).
     *
     * @var object
     */
    private object $wpdb;
    /**
     * Constructor.
     *
     * @param object $wpdb WordPress DB object.
     */
    public function __construct(object $wpdb)
    {
        $this->wpdb = $wpdb;
    }
    /**
     * Id of the property's default policy, or null.
     *
     * @param int  $property_id Property id.
     * @param bool $for_update Use a current locking read.
     */
    public function default_policy_id(int $property_id, bool $for_update = \false): ?int
    {
        $wpdb = $this->wpdb;
        $val = $for_update ? $wpdb->get_var($wpdb->prepare('SELECT id FROM %i WHERE property_id = %d AND is_default = 1 ORDER BY id ASC LIMIT 1 FOR UPDATE', $this->table('cancellation_policies'), $property_id)) : $wpdb->get_var($wpdb->prepare('SELECT id FROM %i WHERE property_id = %d AND is_default = 1 ORDER BY id ASC LIMIT 1', $this->table('cancellation_policies'), $property_id));
        return null !== $val && (int) $val > 0 ? (int) $val : null;
    }
    /**
     * Lock the policy row and make it the only default of its property.
     *
     * Must run inside a transaction. A single UPDATE flips every row of the property, so
     * exactly one default remains.
     *
     * @param int $property_id Property id.
     * @param int $policy_id   Policy id.
     *
     * @throws FinanceException When the policy does not belong to the property or the update fails.
     */
    public function make_default(int $property_id, int $policy_id): void
    {
        $wpdb = $this->wpdb;
        $table = $this->table('cancellation_policies');
        $found = $wpdb->get_var($wpdb->prepare('SELECT id FROM %i WHERE id = %d AND property_id = %d LIMIT 1 FOR UPDATE', $table, $policy_id, $property_id));
        if (null === $found || (int) $found !== $policy_id) {
            throw new FinanceException('Cancellation policy not found.', 'ameliastay_finance_policy_not_found', 404, array('policy_id' => \absint($policy_id)));
        }
        $result = $wpdb->query($wpdb->prepare(
            // MySQL assigns left to right: updated_at must read is_default before it flips.
            'UPDATE %i SET updated_at = IF(is_default = IF(id = %d, 1, 0), updated_at, UTC_TIMESTAMP()), is_default = IF(id = %d, 1, 0) WHERE property_id = %d',
            $table,
            $policy_id,
            $policy_id,
            $property_id
        ));
        if (\false === $result) {
            throw new FinanceException('Failed to set the default booking policy.', 'ameliastay_finance_error', 500);
        }
    }
    /**
     * Ids of non-deleted properties that have no default policy.
     *
     * @return list<int>
     */
    public function property_ids_without_default(): array
    {
        $wpdb = $this->wpdb;
        $col = $wpdb->get_col($wpdb->prepare('SELECT p.id FROM %i p WHERE p.status <> %s AND NOT EXISTS (SELECT 1 FROM %i cp WHERE cp.property_id = p.id AND cp.is_default = 1) ORDER BY p.id ASC', $this->table('properties'), 'deleted', $this->table('cancellation_policies')));
        if (!\is_array($col)) {
            return array();
        }
        return \array_values(\array_map('intval', $col));
    }
    /**
     * Prefixed table name.
     *
     * @param string $short Short name without prefix.
     */
    private function table(string $short): string
    {
        return $this->wpdb->prefix . 'amst_' . $short;
    }
}
