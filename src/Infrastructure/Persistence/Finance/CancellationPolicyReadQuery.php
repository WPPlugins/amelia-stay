<?php

/**
 * Property-scoped reads of cancellation policies with their rules.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\Persistence\Finance;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Finance\Entity\CancellationPolicy;
use AmeliaStay\Domain\Finance\ValueObject\DepositType;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
/**
 * Loads policy rows and their rules (no lazy loading) and hydrates aggregates with the default flag.
 */
final class CancellationPolicyReadQuery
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
     * Only default policies and policies on active rate plans affect new bookings.
     *
     * @param int $property_id Property scope.
     */
    public function has_policy_in_use_with_deposit(int $property_id): bool
    {
        $wpdb = $this->wpdb;
        return null !== $wpdb->get_var($wpdb->prepare('SELECT 1 FROM %i p WHERE p.property_id = %d AND p.deposit_type <> %s
				AND ( p.is_default = 1 OR EXISTS (
				SELECT 1 FROM %i rp WHERE rp.property_id = p.property_id
				AND rp.cancellation_policy_id = p.id AND rp.status = %s ) ) LIMIT 1', $this->table(), $property_id, 'none', $wpdb->prefix . 'amst_rate_plans', 'active'));
    }
    /**
     * Policy by id within a property.
     *
     * @param int  $property_id Property id.
     * @param int  $policy_id   Policy id.
     * @param bool $for_update Use current locking reads.
     */
    public function find_by_id(int $property_id, int $policy_id, bool $for_update = \false): ?CancellationPolicy
    {
        $wpdb = $this->wpdb;
        $row = $for_update ? $wpdb->get_row($wpdb->prepare('SELECT * FROM %i WHERE id = %d AND property_id = %d LIMIT 1 FOR UPDATE', $this->table(), $policy_id, $property_id), \ARRAY_A) : $wpdb->get_row($wpdb->prepare('SELECT * FROM %i WHERE id = %d AND property_id = %d LIMIT 1', $this->table(), $policy_id, $property_id), \ARRAY_A);
        if (!\is_array($row)) {
            return null;
        }
        $rules = (new \AmeliaStay\Infrastructure\Persistence\Finance\CancellationPolicyRulesQuery($this->wpdb))->read($property_id, $policy_id, $for_update);
        return self::map_policy_row($row, $rules[$policy_id] ?? array());
    }
    /**
     * The property's default policy.
     *
     * @param int  $property_id Property id.
     * @param bool $for_update Use current locking reads.
     */
    public function find_default(int $property_id, bool $for_update = \false): ?CancellationPolicy
    {
        $policy_id = (new \AmeliaStay\Infrastructure\Persistence\Finance\CancellationPolicyDefaultQuery($this->wpdb))->default_policy_id($property_id, $for_update);
        if (null === $policy_id) {
            return null;
        }
        return $this->find_by_id($property_id, $policy_id, $for_update);
    }
    /**
     * All policies of a property, default first.
     *
     * @param int $property_id Property id.
     *
     * @return array<int, CancellationPolicy>
     */
    public function find_by_property(int $property_id): array
    {
        $wpdb = $this->wpdb;
        $rows = $wpdb->get_results($wpdb->prepare('SELECT * FROM %i WHERE property_id = %d ORDER BY is_default DESC, name ASC, id ASC', $this->table(), $property_id), \ARRAY_A);
        if (!\is_array($rows) || array() === $rows) {
            return array();
        }
        $rules = (new \AmeliaStay\Infrastructure\Persistence\Finance\CancellationPolicyRulesQuery($this->wpdb))->read($property_id);
        $out = array();
        foreach ($rows as $row) {
            if (!\is_array($row) || !isset($row['id'])) {
                continue;
            }
            $out[] = self::map_policy_row($row, $rules[(int) $row['id']] ?? array());
        }
        return $out;
    }
    /**
     * Map DB row and rules to aggregate.
     *
     * @param array<string, mixed> $row   Policy row.
     * @param array                $rules CancellationRule instances (DESC order from DB).
     */
    private static function map_policy_row(array $row, array $rules): CancellationPolicy
    {
        $bal = $row['balance_due_days_before'] ?? null;
        $bal = null === $bal || '' === $bal ? null : (int) $bal;
        $policy = new CancellationPolicy(new EntityId((int) $row['id']), new EntityId((int) $row['property_id']), (string) $row['name'], DepositType::from_string((string) $row['deposit_type']), (string) $row['deposit_value'], $bal, $rules);
        return $policy->with_default_flag(1 === (int) ($row['is_default'] ?? 0));
    }
    /**
     * Prefixed policies table name.
     */
    private function table(): string
    {
        return $this->wpdb->prefix . 'amst_cancellation_policies';
    }
}
