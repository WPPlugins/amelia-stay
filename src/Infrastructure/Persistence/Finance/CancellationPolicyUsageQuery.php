<?php

/**
 * Rate plans preventing deletion of a booking policy.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Persistence\Finance;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\FinanceException;
/** Property-scoped deletion guard, called inside the policy deletion transaction. */
final class CancellationPolicyUsageQuery
{
    /**
     * @var object
     * @readonly
     */
    private object $wpdb;
    /**
     * Constructor.
     *
     * @param object $wpdb WordPress database connection.
     */
    public function __construct(object $wpdb)
    {
        $this->wpdb = $wpdb;
    }
    /**
     * Reject live references and clear references owned by already deleted plans.
     *
     * @param int $property_id Property scope.
     * @param int $policy_id Policy being deleted.
     * @throws FinanceException On live references or database failure.
     */
    public function prepare_deletion(int $property_id, int $policy_id): void
    {
        $plans = $this->references($property_id, $policy_id);
        if (array() !== $plans) {
            $exception = new FinanceException('Cancellation policy is in use by a rate plan.', 'ameliastay_finance_policy_in_use', 409, array('policy_id' => $policy_id, 'rate_plan_ids' => array_column($plans, 'id'), 'rate_plans' => $plans));
            throw $exception;
        }
        $wpdb = $this->wpdb;
        $result = $wpdb->query($wpdb->prepare('UPDATE %i SET cancellation_policy_id = NULL, updated_at = UTC_TIMESTAMP() WHERE property_id = %d AND cancellation_policy_id = %d AND status = %s', $wpdb->prefix . 'amst_rate_plans', $property_id, $policy_id, 'deleted'));
        if (\false === $result) {
            throw new FinanceException('Could not release deleted rate plan references.', 'ameliastay_finance_error', 500);
        }
    }
    /**
     * Read all live references, including inactive plans and same-property parent labels.
     *
     * @param int $property_id Property scope.
     * @param int $policy_id Policy id.
     * @return list<array{id: int, name: string, status: string, parent_rate_plan_id: int|null, parent_rate_plan_name: string|null}>
     * @throws FinanceException When the reference query fails.
     */
    private function references(int $property_id, int $policy_id): array
    {
        $wpdb = $this->wpdb;
        $table = $wpdb->prefix . 'amst_rate_plans';
        $rows = $wpdb->get_results($wpdb->prepare('SELECT rp.id, rp.name, rp.status, rp.parent_rate_plan_id, parent.name AS parent_rate_plan_name FROM %i rp LEFT JOIN %i parent ON parent.id = rp.parent_rate_plan_id AND parent.property_id = rp.property_id WHERE rp.property_id = %d AND rp.cancellation_policy_id = %d AND rp.status <> %s ORDER BY rp.name ASC, rp.id ASC FOR UPDATE', $table, $table, $property_id, $policy_id, 'deleted'), \ARRAY_A);
        if (!is_array($rows) || '' !== $wpdb->last_error) {
            throw new FinanceException('Could not read policy references.', 'ameliastay_finance_error', 500);
        }
        return array_values(array_map(\Closure::fromCallable([self::class, 'reference_from_row']), $rows));
    }
    /**
     * Normalize database scalar types for the error contract.
     *
     * @param array<string, mixed> $row Database row.
     * @return array{id: int, name: string, status: string, parent_rate_plan_id: int|null, parent_rate_plan_name: string|null}
     */
    private static function reference_from_row(array $row): array
    {
        return array('id' => (int) $row['id'], 'name' => (string) $row['name'], 'status' => (string) $row['status'], 'parent_rate_plan_id' => null === $row['parent_rate_plan_id'] ? null : (int) $row['parent_rate_plan_id'], 'parent_rate_plan_name' => null === $row['parent_rate_plan_name'] ? null : (string) $row['parent_rate_plan_name']);
    }
}
