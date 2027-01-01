<?php

/**
 * Builds {@see CancellationPolicy} from snapshot arrays.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Finance\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\FinanceException;
use AmeliaStay\Domain\Finance\Entity\CancellationPolicy;
use AmeliaStay\Domain\Finance\ValueObject\BookingPolicySnapshot;
use AmeliaStay\Domain\Finance\ValueObject\CancellationBasis;
use AmeliaStay\Domain\Finance\ValueObject\CancellationRule;
use AmeliaStay\Domain\Finance\ValueObject\DepositType;
use AmeliaStay\Domain\Finance\ValueObject\PenaltyType;
use AmeliaStay\Domain\Shared\ValueObject\CurrencyCode;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
/**
 * Isolates snapshot parsing from the aggregate to keep complexity bounded.
 */
final class CancellationPolicySnapshotHydrator
{
    /**
     * Rehydrate from booking snapshot JSON.
     *
     * @param array<string, mixed> $snapshot    Snapshot payload.
     * @param EntityId             $property_id Owning property (from booking).
     *
     * @throws FinanceException When payload is invalid.
     */
    public static function from_snapshot_array(array $snapshot, EntityId $property_id): CancellationPolicy
    {
        self::assert_schema_version($snapshot);
        $policy = self::require_policy_block($snapshot);
        $header = self::parse_policy_header($policy);
        $rules = self::parse_rules_rows($snapshot['rules'] ?? null);
        $policy_id = (int) ($policy['id'] ?? 0);
        return new CancellationPolicy($policy_id > 0 ? new EntityId($policy_id) : null, $property_id, $header['name'], DepositType::from_string((string) $header['deposit_type']), $header['deposit_value'], $header['balance_due_days_before'], $rules);
    }
    /**
     * Frozen basis of a schema-3 snapshot.
     *
     * @param array<string, mixed> $snapshot Snapshot payload.
     *
     * @throws FinanceException When the basis block is missing or malformed.
     */
    public static function basis_from_snapshot_array(array $snapshot): CancellationBasis
    {
        self::assert_schema_version($snapshot);
        $basis = $snapshot['basis'] ?? null;
        if (!\is_array($basis) || !\is_int($basis['booking_total_cents'] ?? null) || !\is_int($basis['grand_total_cents'] ?? null) || !\is_int($basis['first_night_cents'] ?? null) || !\is_int($basis['nights'] ?? null) || !\is_string($basis['currency'] ?? null)) {
            throw new FinanceException('Snapshot basis is missing or invalid.', 'ameliastay_finance_invalid_field', 422, array('field' => 'basis'));
        }
        return CancellationBasis::from_cents($basis['booking_total_cents'], $basis['first_night_cents'], $basis['nights'], new CurrencyCode($basis['currency']), $basis['grand_total_cents']);
    }
    /**
     * Require the current snapshot schema version.
     *
     * @param array<string, mixed> $snapshot Snapshot payload.
     *
     * @throws FinanceException When schema version is missing or unsupported.
     */
    private static function assert_schema_version(array $snapshot): void
    {
        $version = $snapshot['schema_version'] ?? null;
        if (BookingPolicySnapshot::SCHEMA_VERSION !== $version) {
            throw new FinanceException('Invalid cancellation policy snapshot.', 'ameliastay_finance_invalid_field', 422, array('field' => 'schema_version'));
        }
    }
    /**
     * Require the policy object section.
     *
     * @param array<string, mixed> $snapshot Snapshot payload.
     *
     * @return array<string, mixed>
     *
     * @throws FinanceException When policy section is missing.
     */
    private static function require_policy_block(array $snapshot): array
    {
        $policy = $snapshot['policy'] ?? null;
        if (!\is_array($policy)) {
            throw new FinanceException('Snapshot missing policy object.', 'ameliastay_finance_invalid_field', 422, array('field' => 'policy'));
        }
        return $policy;
    }
    /**
     * Normalize deposit header fields from snapshot policy section.
     *
     * @param array<string, mixed> $policy Policy section.
     *
     * @return array{name: string, deposit_type: string, deposit_value: string, balance_due_days_before: int|null}
     */
    private static function parse_policy_header(array $policy): array
    {
        $name = isset($policy['name']) ? (string) $policy['name'] : '';
        $dep = isset($policy['deposit_type']) ? (string) $policy['deposit_type'] : '';
        $dval = isset($policy['deposit_value']) ? (string) $policy['deposit_value'] : '0';
        $bal = \array_key_exists('balance_due_days_before', $policy) ? $policy['balance_due_days_before'] : null;
        $bal_int = null;
        if (null !== $bal && '' !== $bal) {
            $bal_int = (int) $bal;
        }
        return array('name' => $name, 'deposit_type' => $dep, 'deposit_value' => $dval, 'balance_due_days_before' => $bal_int);
    }
    /**
     * Build rule objects from snapshot rows.
     *
     * Rows must appear in non-increasing days_before_checkin order (DESC), matching
     * {@see CancellationPolicy::to_snapshot_array()} output.
     *
     * @param mixed $rules_raw Rules section from snapshot.
     *
     * @return array<int, CancellationRule>
     *
     * @throws FinanceException When rules are missing, out of order, or empty after parsing.
     */
    private static function parse_rules_rows($rules_raw): array
    {
        if (!\is_array($rules_raw) || array() === $rules_raw) {
            throw new FinanceException('Snapshot rules are required.', 'ameliastay_finance_rules_required', 422, array('field' => 'rules'));
        }
        $rows = array_values(array_filter($rules_raw, static function ($row): bool {
            return \is_array($row);
        }));
        self::assert_snapshot_rules_desc_order($rows);
        $rules = array();
        foreach ($rows as $row) {
            $rules[] = new CancellationRule((int) ($row['days_before_checkin'] ?? 0), PenaltyType::from_string((string) ($row['penalty_type'] ?? 'none')), (string) ($row['penalty_value'] ?? '0'));
        }
        if (array() === $rules) {
            throw new FinanceException('Snapshot rules are required.', 'ameliastay_finance_rules_required', 422, array('field' => 'rules'));
        }
        return $rules;
    }
    /**
     * Snapshot rule rows must be stored in non-increasing days_before_checkin order.
     *
     * @param array<int, array<string, mixed>> $rows Filtered rule rows.
     *
     * @throws FinanceException When a later row has a greater threshold than an earlier row.
     */
    private static function assert_snapshot_rules_desc_order(array $rows): void
    {
        $prev_days = null;
        foreach ($rows as $row) {
            $days = (int) ($row['days_before_checkin'] ?? 0);
            if (null !== $prev_days && $days > $prev_days) {
                throw new FinanceException('Cancellation policy snapshot rules must be ordered by days_before_checkin descending.', 'ameliastay_finance_invalid_field', 422, array('field' => 'rules'));
            }
            $prev_days = $days;
        }
    }
}
