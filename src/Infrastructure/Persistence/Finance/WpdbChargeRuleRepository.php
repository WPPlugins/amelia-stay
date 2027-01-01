<?php

/**
 * $wpdb implementation of charge rules.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\Persistence\Finance;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\FinanceException;
use AmeliaStay\Domain\Finance\Entity\ChargeRule;
use AmeliaStay\Domain\Finance\Repository\ChargeRuleRepositoryInterface;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
use AmeliaStay\Infrastructure\Persistence\WpdbLocalTransaction;
/**
 * Persists rows to `amst_charge_rules`.
 */
final class WpdbChargeRuleRepository implements ChargeRuleRepositoryInterface
{
    /**
     * WordPress database object.
     *
     * @var object
     */
    private object $wpdb;
    /**
     * Accommodation type join storage.
     *
     * @var WpdbChargeRuleAccommodationTypeLinks
     */
    private \AmeliaStay\Infrastructure\Persistence\Finance\WpdbChargeRuleAccommodationTypeLinks $accommodation_type_links;
    /**
     * Constructor.
     *
     * @param object $wpdb WordPress DB.
     */
    public function __construct(object $wpdb)
    {
        $this->wpdb = $wpdb;
        $this->accommodation_type_links = new \AmeliaStay\Infrastructure\Persistence\Finance\WpdbChargeRuleAccommodationTypeLinks($wpdb);
    }
    /**
     * Find rules for a property.
     *
     * @param EntityId $property_id Property id.
     * @param bool     $active_only Whether only active rules should be returned.
     *
     * @return ChargeRule[]
     */
    public function find_by_property(EntityId $property_id, bool $active_only = \true): array
    {
        $wpdb = $this->wpdb;
        if ($active_only) {
            $rows = $wpdb->get_results($wpdb->prepare('SELECT * FROM %i WHERE property_id = %d AND is_active = 1 AND deleted_at IS NULL ORDER BY sort_order ASC, id ASC', $this->table(), $property_id->to_int()), \ARRAY_A);
        } else {
            $rows = $wpdb->get_results($wpdb->prepare('SELECT * FROM %i WHERE property_id = %d AND deleted_at IS NULL ORDER BY sort_order ASC, id ASC', $this->table(), $property_id->to_int()), \ARRAY_A);
        }
        return $this->hydrate_rows(\is_array($rows) ? $rows : array());
    }
    /**
     * Find a single rule by id.
     *
     * @param EntityId $property_id Property id.
     * @param EntityId $id          Rule id.
     */
    public function find_by_id(EntityId $property_id, EntityId $id): ?ChargeRule
    {
        $wpdb = $this->wpdb;
        $row = $wpdb->get_row($wpdb->prepare('SELECT * FROM %i WHERE id = %d AND property_id = %d AND deleted_at IS NULL LIMIT 1', $this->table(), $id->to_int(), $property_id->to_int()), \ARRAY_A);
        if (!\is_array($row)) {
            return null;
        }
        return ChargeRule::from_array($this->accommodation_type_links->with_accommodation_type_ids($row));
    }
    /**
     * Save a charge rule.
     *
     * @param ChargeRule $rule Rule to save.
     *
     * @throws FinanceException When persistence fails.
     */
    public function save(ChargeRule $rule): ChargeRule
    {
        $row = $this->persist_row_from_rule($rule);
        $raw_id = $row['id'];
        $transaction = new WpdbLocalTransaction($this->wpdb);
        try {
            $this->begin_transaction($transaction);
            if (null === $raw_id || $raw_id < 1) {
                $id = $this->insert_row($row);
            } else {
                $id = (int) $raw_id;
                $this->update_row($id, $row);
            }
            $this->accommodation_type_links->sync($id, $row);
            $this->commit_transaction($transaction);
        } catch (FinanceException $exception) {
            $transaction->rollback();
            throw $exception;
        } catch (\Throwable $exception) {
            $transaction->rollback();
            throw $this->error('Failed to save charge rule.', array('detail' => \esc_html($exception->getMessage())));
        }
        $saved = $this->find_by_id(new EntityId((int) $row['property_id']), new EntityId($id));
        if (null === $saved) {
            throw $this->error('Failed to load charge rule after save.');
        }
        return $saved;
    }
    /**
     * Begin DB transaction (or join the one the caller holds).
     *
     * @param WpdbLocalTransaction $transaction The save's transaction.
     *
     * @throws FinanceException When transaction start fails.
     */
    private function begin_transaction(WpdbLocalTransaction $transaction): void
    {
        if (!$transaction->begin()) {
            throw $this->error('Failed to start charge rule transaction.');
        }
    }
    /**
     * Commit DB transaction (or leave the caller's to the caller).
     *
     * @param WpdbLocalTransaction $transaction The save's transaction.
     *
     * @throws FinanceException When transaction commit fails.
     */
    private function commit_transaction(WpdbLocalTransaction $transaction): void
    {
        if (!$transaction->commit()) {
            $transaction->rollback();
            throw $this->error('Failed to commit charge rule transaction.');
        }
    }
    /**
     * Soft delete a charge rule.
     *
     * @param EntityId $property_id Property id.
     * @param EntityId $id          Rule id.
     *
     * @throws FinanceException When persistence fails.
     */
    public function delete(EntityId $property_id, EntityId $id): void
    {
        $result = $this->wpdb->update($this->table(), array('deleted_at' => \current_time('mysql', \true), 'updated_at' => \current_time('mysql', \true)), array('id' => $id->to_int(), 'property_id' => $property_id->to_int()), array('%s', '%s'), array('%d', '%d'));
        if (\false === $result) {
            throw $this->error('Failed to archive charge rule.');
        }
    }
    /**
     * Reorder charge rules.
     *
     * @param EntityId $property_id Property id.
     * @param array    $ordered_ids Ordered rule ids.
     *
     * @throws FinanceException When reorder fails.
     */
    public function reorder(EntityId $property_id, array $ordered_ids): void
    {
        $this->assert_reorder_ids_match_property($property_id, $ordered_ids);
        $wpdb = $this->wpdb;
        $wpdb->query('START TRANSACTION');
        try {
            $order = 1;
            foreach ($ordered_ids as $rule_id) {
                $result = $wpdb->query($wpdb->prepare('UPDATE %i SET sort_order = %d, updated_at = UTC_TIMESTAMP() WHERE id = %d AND property_id = %d AND deleted_at IS NULL', $this->table(), $order, (int) $rule_id, $property_id->to_int()));
                if (\false === $result) {
                    throw $this->error('Failed to reorder charge rules.');
                }
                ++$order;
            }
            $wpdb->query('COMMIT');
        } catch (FinanceException $exception) {
            $wpdb->query('ROLLBACK');
            throw $exception;
        } catch (\Throwable $exception) {
            $wpdb->query('ROLLBACK');
            throw $this->error('Failed to reorder charge rules.', array('detail' => \esc_html($exception->getMessage())));
        }
    }
    /**
     * Hydrate rows.
     *
     * @param array<int, array<string, mixed>> $rows DB rows.
     *
     * @return list<ChargeRule>
     */
    private function hydrate_rows(array $rows): array
    {
        $out = array();
        foreach ($rows as $row) {
            if (\is_array($row)) {
                $out[] = ChargeRule::from_array($this->accommodation_type_links->with_accommodation_type_ids($row));
            }
        }
        return $out;
    }
    /**
     * Convert rule to persistence row.
     *
     * @param ChargeRule $rule Rule aggregate.
     *
     * @return array<string, mixed>
     */
    private function persist_row_from_rule(ChargeRule $rule): array
    {
        $api = $rule->to_api_array();
        return array('id' => null === $api['id'] ? null : (int) $api['id'], 'property_id' => (int) $api['property_id'], 'kind' => (string) $api['kind'], 'internal_name' => (string) $api['internal_name'], 'public_title' => (string) $api['public_title'], 'code' => $api['code'], 'charge_type' => (string) $api['charge_type'], 'rate_percent' => $api['rate_percent'], 'percentage_base' => (string) $api['percentage_base'], 'amount_cents' => $api['amount_cents'], 'adult_amount_cents' => $api['adult_amount_cents'], 'child_amount_cents' => $api['child_amount_cents'], 'applies_to_adults' => !empty($api['applies_to_adults']) ? 1 : 0, 'applies_to_children' => !empty($api['applies_to_children']) ? 1 : 0, 'applies_to_all_accommodation_types' => !empty($api['applies_to_all_accommodation_types']) ? 1 : 0, 'starts_at' => $api['starts_at'], 'ends_at' => $api['ends_at'], 'is_inclusive' => !empty($api['is_inclusive']) ? 1 : 0, 'is_compound' => !empty($api['is_compound']) ? 1 : 0, 'sort_order' => (int) $api['sort_order'], 'exemption_min_nights' => $api['exemption_min_nights'], 'max_nights_charged' => $api['max_nights_charged'], 'is_active' => !empty($api['is_active']) ? 1 : 0, 'accommodation_type_ids' => $api['accommodation_type_ids']);
    }
    /**
     * Insert rule row.
     *
     * @param array<string, mixed> $row Normalized row.
     *
     * @throws FinanceException When insert fails.
     */
    private function insert_row(array $row): int
    {
        $data = $this->row_data($row);
        $data['created_at'] = $data['updated_at'];
        $result = $this->wpdb->insert($this->table(), $data, \array_merge($this->row_formats(), array('%s')));
        if (\false === $result || (int) $this->wpdb->insert_id < 1) {
            throw $this->error('Failed to save charge rule.');
        }
        return (int) $this->wpdb->insert_id;
    }
    /**
     * Update rule row.
     *
     * @param int                  $id  Rule id.
     * @param array<string, mixed> $row Normalized row.
     *
     * @throws FinanceException When update fails.
     */
    private function update_row(int $id, array $row): void
    {
        $result = $this->wpdb->update($this->table(), $this->row_data($row), array('id' => $id, 'property_id' => (int) $row['property_id']), $this->row_formats(), array('%d', '%d'));
        if (\false === $result) {
            throw $this->error('Failed to save charge rule.');
        }
    }
    /**
     * Convert normalized row to DB data.
     *
     * @param array<string, mixed> $row Normalized row.
     *
     * @return array<string, mixed>
     */
    private function row_data(array $row): array
    {
        return array('property_id' => (int) $row['property_id'], 'kind' => (string) $row['kind'], 'internal_name' => (string) $row['internal_name'], 'public_title' => (string) $row['public_title'], 'code' => $row['code'], 'charge_type' => (string) $row['charge_type'], 'rate_percent' => $row['rate_percent'], 'percentage_base' => (string) $row['percentage_base'], 'amount_cents' => $row['amount_cents'], 'adult_amount_cents' => $row['adult_amount_cents'], 'child_amount_cents' => $row['child_amount_cents'], 'applies_to_adults' => (int) $row['applies_to_adults'], 'applies_to_children' => (int) $row['applies_to_children'], 'applies_to_all_accommodation_types' => (int) $row['applies_to_all_accommodation_types'], 'starts_at' => $row['starts_at'], 'ends_at' => $row['ends_at'], 'is_inclusive' => (int) $row['is_inclusive'], 'is_compound' => (int) $row['is_compound'], 'sort_order' => (int) $row['sort_order'], 'exemption_min_nights' => $row['exemption_min_nights'], 'max_nights_charged' => $row['max_nights_charged'], 'is_active' => (int) $row['is_active'], 'updated_at' => \gmdate('Y-m-d H:i:s'));
    }
    /**
     * Get row formats.
     *
     * @return string[]
     */
    private function row_formats(): array
    {
        return array('%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%d', '%d', '%d', '%d', '%d', '%s', '%s', '%d', '%d', '%d', '%d', '%d', '%d', '%s');
    }
    /**
     * Get charge rules table.
     */
    private function table(): string
    {
        return $this->wpdb->prefix . 'amst_charge_rules';
    }
    /**
     * Assert reorder ids match property rules.
     *
     * @param EntityId $property_id Property scope.
     * @param array    $ordered_ids Incoming ids.
     *
     * @throws FinanceException When ids do not match.
     */
    private function assert_reorder_ids_match_property(EntityId $property_id, array $ordered_ids): void
    {
        $expected = array();
        foreach ($this->find_by_property($property_id, \false) as $rule) {
            if (null !== $rule->id()) {
                $expected[] = $rule->id()->to_int();
            }
        }
        \sort($expected);
        $incoming = \array_values(\array_map('intval', $ordered_ids));
        $unique = \array_unique($incoming);
        $sorted = $incoming;
        \sort($sorted);
        if (\count($incoming) !== \count($expected) || \count($unique) !== \count($incoming) || $expected !== $sorted) {
            throw new FinanceException('Reorder ids do not match existing charge rules for this property.', 'ameliastay_finance_charge_reorder_mismatch', 422, array());
        }
    }
    /**
     * Build repository exception.
     *
     * @param string               $message Error message.
     * @param array<string, mixed> $context Error context.
     */
    private function error(string $message, array $context = array()): FinanceException
    {
        return new FinanceException($message, 'ameliastay_finance_error', 500, $context);
    }
}
