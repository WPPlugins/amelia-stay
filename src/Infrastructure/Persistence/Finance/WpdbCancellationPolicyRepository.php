<?php

/**
 * $wpdb implementation of cancellation policy repository.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\Persistence\Finance;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\FinanceException;
use AmeliaStay\Domain\Finance\Entity\CancellationPolicy;
use AmeliaStay\Domain\Finance\Repository\CancellationPolicyRepositoryInterface;
use AmeliaStay\Domain\Finance\ValueObject\DepositType;
use AmeliaStay\Domain\Finance\ValueObject\PenaltyType;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
use AmeliaStay\Domain\Shared\Port\TransactionManagerInterface;
use AmeliaStay\Domain\Shared\ValueObject\LifecycleStatus;
use AmeliaStay\Infrastructure\Persistence\WpdbTransactionManager;
/**
 * Persists policies and rules to `amst_cancellation_*` tables.
 */
final class WpdbCancellationPolicyRepository implements CancellationPolicyRepositoryInterface
{
    /**
     * WordPress database access object (`wpdb`).
     *
     * @var object
     */
    private object $wpdb;
    /**
     * Nesting-aware transaction boundaries (joins an outer transaction instead of committing it).
     *
     * @var TransactionManagerInterface
     */
    private TransactionManagerInterface $transactions;
    /**
     * Constructor.
     *
     * @param object                           $wpdb         WordPress DB object.
     * @param TransactionManagerInterface|null $transactions Transaction manager (defaults to the wpdb manager).
     */
    public function __construct(object $wpdb, ?TransactionManagerInterface $transactions = null)
    {
        $this->wpdb = $wpdb;
        $this->transactions = $transactions ?? new WpdbTransactionManager($wpdb);
    }
    /**
     * {@inheritDoc}
     *
     * @param EntityId $property_id Property scope.
     */
    public function lock_property(EntityId $property_id): void
    {
        (new \AmeliaStay\Infrastructure\Persistence\Finance\CancellationPolicyLockQuery($this->wpdb))->property($property_id->to_int());
    }
    /**
     * {@inheritDoc}
     *
     * @param EntityId $property_id Property scope.
     */
    public function find_default_for_update(EntityId $property_id): ?CancellationPolicy
    {
        return (new \AmeliaStay\Infrastructure\Persistence\Finance\CancellationPolicyReadQuery($this->wpdb))->find_default($property_id->to_int(), \true);
    }
    /**
     * Check payment requirements without loading policy aggregates or rules.
     *
     * @param EntityId $property_id Property scope.
     */
    public function has_policy_in_use_with_deposit(EntityId $property_id): bool
    {
        return (new \AmeliaStay\Infrastructure\Persistence\Finance\CancellationPolicyReadQuery($this->wpdb))->has_policy_in_use_with_deposit($property_id->to_int());
    }
    /**
     * {@inheritDoc}
     *
     * @param CancellationPolicy $policy Unsaved policy.
     * @throws FinanceException When creation input or persistence is invalid.
     * @throws \Throwable On any failure, after rolling back the complete operation.
     */
    public function create_with_default(CancellationPolicy $policy): CancellationPolicy
    {
        if (null !== $policy->id()) {
            throw new FinanceException('Creation requires an unsaved policy.', 'ameliastay_finance_invalid_field', 422);
        }
        $property = new EntityId((int) $policy->to_array()['property_id']);
        $this->transactions->begin();
        try {
            $this->lock_property($property);
            $default = $this->find_default_for_update($property);
            $saved = $this->save($policy);
            if (null === $default) {
                $id = $saved->id();
                if (null === $id) {
                    throw new FinanceException('Created policy has no id.', 'ameliastay_finance_error', 500);
                }
                $this->set_default($property, $id);
                $saved = $saved->with_default_flag(\true);
            }
            $this->transactions->commit();
            return $saved;
        } catch (\Throwable $error) {
            $this->transactions->rollback();
            throw $error;
        }
    }
    /**
     * {@inheritDoc}
     *
     * @param EntityId $property_id Property scope.
     */
    public function find_default(EntityId $property_id): ?CancellationPolicy
    {
        return (new \AmeliaStay\Infrastructure\Persistence\Finance\CancellationPolicyReadQuery($this->wpdb))->find_default($property_id->to_int());
    }
    /**
     * {@inheritDoc}
     *
     * @param EntityId $property_id Property scope.
     * @param EntityId $policy_id   Policy that becomes the only default.
     *
     * @throws \Throwable FinanceException when the policy is not in the property or the update fails.
     */
    public function set_default(EntityId $property_id, EntityId $policy_id): void
    {
        $this->transactions->begin();
        try {
            $this->lock_property($property_id);
            (new \AmeliaStay\Infrastructure\Persistence\Finance\CancellationPolicyDefaultQuery($this->wpdb))->make_default($property_id->to_int(), $policy_id->to_int());
            $this->transactions->commit();
        } catch (\Throwable $e) {
            $this->transactions->rollback();
            throw $e;
        }
    }
    /**
     * {@inheritDoc}
     */
    public function property_ids_without_default(): array
    {
        return (new \AmeliaStay\Infrastructure\Persistence\Finance\CancellationPolicyDefaultQuery($this->wpdb))->property_ids_without_default();
    }
    /**
     * {@inheritDoc}
     *
     * @param EntityId $property_id Property scope.
     * @param EntityId $id          Policy id.
     */
    public function find_by_id(EntityId $property_id, EntityId $id): ?CancellationPolicy
    {
        return (new \AmeliaStay\Infrastructure\Persistence\Finance\CancellationPolicyReadQuery($this->wpdb))->find_by_id($property_id->to_int(), $id->to_int());
    }
    /**
     * {@inheritDoc}
     *
     * @param EntityId $property_id Property scope.
     */
    public function find_by_property(EntityId $property_id): array
    {
        return (new \AmeliaStay\Infrastructure\Persistence\Finance\CancellationPolicyReadQuery($this->wpdb))->find_by_property($property_id->to_int());
    }
    /**
     * Persist create or full replace of rules.
     *
     * @param CancellationPolicy $policy Policy aggregate.
     *
     * @throws FinanceException When persistence fails or the policy cannot be reloaded after commit.
     */
    public function save(CancellationPolicy $policy): CancellationPolicy
    {
        $wpdb = $this->wpdb;
        $pt = $this->table('cancellation_policies');
        $rt = $this->table('cancellation_rules');
        $api = $policy->to_array();
        $prop_id = (int) $api['property_id'];
        $name = (string) $api['name'];
        $dep_t = (string) $api['deposit_type'];
        $dep_v = self::normalize_deposit_value(DepositType::from_string($dep_t), (string) $api['deposit_value']);
        $bal = $api['balance_due_days_before'];
        $bal = null === $bal || '' === $bal ? null : (int) $bal;
        $this->transactions->begin();
        try {
            $this->lock_property(new EntityId($prop_id));
            if (null !== $policy->id()) {
                (new \AmeliaStay\Infrastructure\Persistence\Finance\CancellationPolicyLockQuery($wpdb))->existing($prop_id, $policy->id()->to_int());
            }
            $new_id = $this->upsert_policy_header($wpdb, $pt, $rt, $prop_id, $name, $dep_t, $dep_v, $bal, $api);
            $this->insert_rule_rows_from_api($wpdb, $rt, $new_id, $prop_id, $api);
            $this->transactions->commit();
        } catch (FinanceException $e) {
            $this->transactions->rollback();
            throw $e;
        } catch (\Throwable $e) {
            $this->transactions->rollback();
            throw new FinanceException('Failed to save cancellation policy.', 'ameliastay_finance_error', 500, array('detail' => \esc_html($e->getMessage())));
        }
        return $this->require_policy_after_save(new EntityId($prop_id), $new_id);
    }
    /**
     * Insert or update policy header; returns policy id.
     *
     * @param object               $wpdb    WordPress DB.
     * @param string               $pt      Policies table name.
     * @param string               $rt      Rules table name.
     * @param int                  $prop_id Property id.
     * @param string               $name    Policy name.
     * @param string               $dep_t   Deposit type.
     * @param string               $dep_v   Deposit value.
     * @param int|null             $bal     Balance due days.
     * @param array<string, mixed> $api     Policy to_array payload.
     */
    private function upsert_policy_header(object $wpdb, string $pt, string $rt, int $prop_id, string $name, string $dep_t, string $dep_v, ?int $bal, array $api): int
    {
        $raw_id = $api['id'];
        if (null === $raw_id || $raw_id < 1) {
            return $this->insert_policy_row($pt, $prop_id, $name, $dep_t, $dep_v, $bal);
        }
        $new_id = (int) $raw_id;
        $this->update_policy_row($pt, $new_id, $prop_id, $name, $dep_t, $dep_v, $bal);
        $wpdb->delete($rt, array('policy_id' => $new_id), array('%d'));
        return $new_id;
    }
    /**
     * Persist rules from API row shapes.
     *
     * @param object               $wpdb   WordPress DB.
     * @param string               $rt     Rules table name.
     * @param int                  $new_id   Policy id.
     * @param int                  $prop_id  Property id.
     * @param array<string, mixed> $api      Policy to_array payload.
     *
     * @throws FinanceException When a rule row insert fails.
     */
    private function insert_rule_rows_from_api(object $wpdb, string $rt, int $new_id, int $prop_id, array $api): void
    {
        $rules = isset($api['rules']) && \is_array($api['rules']) ? $api['rules'] : array();
        foreach ($rules as $rule) {
            if (!\is_array($rule)) {
                continue;
            }
            $result = $wpdb->insert($rt, array('property_id' => $prop_id, 'policy_id' => $new_id, 'days_before_checkin' => (int) ($rule['days_before_checkin'] ?? 0), 'penalty_type' => (string) ($rule['penalty_type'] ?? PenaltyType::None()->value), 'penalty_value' => (string) ($rule['penalty_value'] ?? '0')), array('%d', '%d', '%d', '%s', '%s'));
            if (\false === $result) {
                throw new FinanceException('Failed to save cancellation rule.', 'ameliastay_finance_error', 500);
            }
        }
    }
    /**
     * Load policy after commit or fail.
     *
     * @param EntityId $property_id Property scope.
     * @param int      $new_id      Persisted policy id.
     *
     * @throws FinanceException When the row cannot be reloaded.
     */
    private function require_policy_after_save(EntityId $property_id, int $new_id): CancellationPolicy
    {
        $saved = $this->find_by_id($property_id, new EntityId($new_id));
        if (null === $saved) {
            throw new FinanceException('Failed to load cancellation policy after save.', 'ameliastay_finance_error', 500);
        }
        return $saved;
    }
    /**
     * Insert policy row; returns new id.
     *
     * @param string   $pt      Full table name.
     * @param int      $prop_id Property id.
     * @param string   $name    Name.
     * @param string   $dep_t   Deposit type.
     * @param string   $dep_v   Deposit value.
     * @param int|null $bal     Balance due days or null.
     *
     * @throws FinanceException When insert fails.
     */
    private function insert_policy_row(string $pt, int $prop_id, string $name, string $dep_t, string $dep_v, ?int $bal): int
    {
        $wpdb = $this->wpdb;
        if (null === $bal) {
            $result = $wpdb->query($wpdb->prepare('INSERT INTO %i (property_id, name, deposit_type, deposit_value, balance_due_days_before, created_at, updated_at) VALUES (%d, %s, %s, %s, NULL, UTC_TIMESTAMP(), UTC_TIMESTAMP())', $pt, $prop_id, $name, $dep_t, $dep_v));
        } else {
            $result = $wpdb->query($wpdb->prepare('INSERT INTO %i (property_id, name, deposit_type, deposit_value, balance_due_days_before, created_at, updated_at) VALUES (%d, %s, %s, %s, %d, UTC_TIMESTAMP(), UTC_TIMESTAMP())', $pt, $prop_id, $name, $dep_t, $dep_v, $bal));
        }
        if (\false === $result) {
            throw new FinanceException('Failed to save cancellation policy.', 'ameliastay_finance_error', 500);
        }
        return (int) $wpdb->insert_id;
    }
    /**
     * Update policy row.
     *
     * @param string   $pt      Table name.
     * @param int      $id      Policy id.
     * @param int      $prop_id Property id.
     * @param string   $name    Name.
     * @param string   $dep_t   Deposit type.
     * @param string   $dep_v   Deposit value.
     * @param int|null $bal     Balance due days or null.
     *
     * @throws FinanceException When update fails.
     */
    private function update_policy_row(string $pt, int $id, int $prop_id, string $name, string $dep_t, string $dep_v, ?int $bal): void
    {
        $wpdb = $this->wpdb;
        if (null === $bal) {
            $result = $wpdb->query($wpdb->prepare('UPDATE %i SET name = %s, deposit_type = %s, deposit_value = %s, balance_due_days_before = NULL, updated_at = UTC_TIMESTAMP() WHERE id = %d AND property_id = %d', $pt, $name, $dep_t, $dep_v, $id, $prop_id));
        } else {
            $result = $wpdb->query($wpdb->prepare('UPDATE %i SET name = %s, deposit_type = %s, deposit_value = %s, balance_due_days_before = %d, updated_at = UTC_TIMESTAMP() WHERE id = %d AND property_id = %d', $pt, $name, $dep_t, $dep_v, $bal, $id, $prop_id));
        }
        if (\false === $result) {
            throw new FinanceException('Failed to save cancellation policy.', 'ameliastay_finance_error', 500);
        }
    }
    /**
     * {@inheritDoc}
     *
     * @param EntityId $property_id Property scope.
     * @param EntityId $id          Policy id.
     *
     * @throws FinanceException When policy is in use.
     */
    public function delete(EntityId $property_id, EntityId $id): void
    {
        $wpdb = $this->wpdb;
        $rt = $this->table('cancellation_rules');
        $pt = $this->table('cancellation_policies');
        $this->transactions->begin();
        try {
            $this->lock_property($property_id);
            (new \AmeliaStay\Infrastructure\Persistence\Finance\CancellationPolicyLockQuery($wpdb))->deletable($property_id->to_int(), $id->to_int());
            (new \AmeliaStay\Infrastructure\Persistence\Finance\CancellationPolicyUsageQuery($wpdb))->prepare_deletion($property_id->to_int(), $id->to_int());
            $rules_result = $wpdb->delete($rt, array('policy_id' => $id->to_int(), 'property_id' => $property_id->to_int()), array('%d', '%d'));
            if (\false === $rules_result) {
                throw new FinanceException('Failed to delete cancellation rules.', 'ameliastay_finance_error', 500);
            }
            $policy_result = $wpdb->delete($pt, array('id' => $id->to_int(), 'property_id' => $property_id->to_int()), array('%d', '%d'));
            if (\false === $policy_result) {
                throw new FinanceException('Failed to delete cancellation policy.', 'ameliastay_finance_error', 500);
            }
            $this->transactions->commit();
        } catch (FinanceException $e) {
            $this->transactions->rollback();
            throw $e;
        } catch (\Throwable $e) {
            $this->transactions->rollback();
            throw new FinanceException('Failed to delete cancellation policy.', 'ameliastay_finance_error', 500, array('detail' => \esc_html($e->getMessage())));
        }
    }
    /**
     * {@inheritDoc}
     *
     * @param EntityId $property_id Property scope.
     * @param EntityId $policy_id   Policy id.
     */
    public function is_referenced_by_rate_plan(EntityId $property_id, EntityId $policy_id): bool
    {
        $wpdb = $this->wpdb;
        $rp = $this->table('rate_plans');
        $val = $wpdb->get_var($wpdb->prepare('SELECT id FROM %i WHERE property_id = %d AND cancellation_policy_id = %d AND status != %s LIMIT 1', $rp, $property_id->to_int(), $policy_id->to_int(), LifecycleStatus::Deleted()->value));
        return null !== $val && (int) $val > 0;
    }
    /**
     * Zero deposit_value when not percentage.
     *
     * @param DepositType $deposit_type Deposit type.
     * @param string      $deposit_value Raw value.
     */
    private static function normalize_deposit_value(DepositType $deposit_type, string $deposit_value): string
    {
        $v = \trim($deposit_value);
        if (DepositType::Percentage() !== $deposit_type) {
            return '0';
        }
        return '' === $v ? '0' : $v;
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
