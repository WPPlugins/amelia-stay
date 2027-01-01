<?php

/**
 * Persists selected accommodation type links for charge rules.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\Persistence\Finance;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\FinanceException;
/**
 * Handles `amst_charge_rule_accommodation_types` reads and writes.
 */
final class WpdbChargeRuleAccommodationTypeLinks
{
    /**
     * WordPress database object.
     *
     * @var object
     */
    private object $wpdb;
    /**
     * Constructor.
     *
     * @param object $wpdb WordPress DB.
     */
    public function __construct(object $wpdb)
    {
        $this->wpdb = $wpdb;
    }
    /**
     * Include selected accommodation type ids.
     *
     * @param array<string, mixed> $row DB row.
     *
     * @return array<string, mixed>
     */
    public function with_accommodation_type_ids(array $row): array
    {
        $row['accommodation_type_ids'] = array();
        if (!empty($row['applies_to_all_accommodation_types'])) {
            return $row;
        }
        $wpdb = $this->wpdb;
        $ids = $wpdb->get_col($wpdb->prepare('SELECT accommodation_type_id FROM %i WHERE property_id = %d AND charge_rule_id = %d ORDER BY accommodation_type_id ASC', $this->table(), (int) $row['property_id'], (int) $row['id']));
        $row['accommodation_type_ids'] = \array_map('intval', \is_array($ids) ? $ids : array());
        return $row;
    }
    /**
     * Sync selected accommodation types.
     *
     * @param int                  $id  Rule id.
     * @param array<string, mixed> $row Normalized row.
     *
     * @throws FinanceException When link persistence fails.
     */
    public function sync(int $id, array $row): void
    {
        $property_id = (int) $row['property_id'];
        $result = $this->wpdb->delete($this->table(), array('property_id' => $property_id, 'charge_rule_id' => $id), array('%d', '%d'));
        if (\false === $result) {
            throw $this->error('Failed to clear charge rule accommodation type links.');
        }
        if (!empty($row['applies_to_all_accommodation_types']) || !\is_array($row['accommodation_type_ids'])) {
            return;
        }
        foreach ($row['accommodation_type_ids'] as $accommodation_type_id) {
            $result = $this->wpdb->insert($this->table(), array('property_id' => $property_id, 'charge_rule_id' => $id, 'accommodation_type_id' => (int) $accommodation_type_id), array('%d', '%d', '%d'));
            if (\false === $result) {
                throw $this->error('Failed to save charge rule accommodation type link.');
            }
        }
    }
    /**
     * Build persistence exception.
     *
     * @param string $message Error message.
     */
    private function error(string $message): FinanceException
    {
        return new FinanceException($message, 'ameliastay_finance_error', 500, array());
    }
    /**
     * Get accommodation type join table.
     */
    private function table(): string
    {
        return $this->wpdb->prefix . 'amst_charge_rule_accommodation_types';
    }
}
