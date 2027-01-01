<?php

/**
 * Maps `amst_restrictions` rows to domain entities.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\Persistence\Restriction;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Restriction\Entity\Restriction;
/**
 * DB row ↔ {@see Restriction}.
 */
final class RestrictionMapper
{
    /**
     * Build entity from a DB row (assoc array).
     *
     * @param array<string, mixed> $row Row from wpdb.
     */
    public function row_to_entity(array $row): Restriction
    {
        return Restriction::from_persistence($this->normalize_row($row));
    }
    /**
     * Normalize a raw wpdb row for {@see Restriction::from_persistence()}.
     *
     * @param array<string, mixed> $row Raw wpdb row.
     *
     * @return array<string, mixed> Normalized row.
     */
    private function normalize_row(array $row): array
    {
        return array('id' => isset($row['id']) ? (int) $row['id'] : null, 'property_id' => (int) $row['property_id'], 'accommodation_type_id' => (int) $row['accommodation_type_id'], 'rate_plan_id' => $this->optional_int_column($row, 'rate_plan_id'), 'stay_date' => (string) $row['stay_date'], 'min_los' => $this->optional_int_column($row, 'min_los'), 'max_los' => $this->optional_int_column($row, 'max_los'), 'cta' => !empty($row['cta']), 'ctd' => !empty($row['ctd']), 'stop_sell' => !empty($row['stop_sell']), 'created_at' => (string) $row['created_at'], 'updated_at' => (string) $row['updated_at']);
    }
    /**
     * Optional integer column or null when absent/empty.
     *
     * @param array<string, mixed> $row Row.
     * @param string               $key Column key.
     */
    private function optional_int_column(array $row, string $key): ?int
    {
        if (!isset($row[$key]) || '' === $row[$key]) {
            return null;
        }
        return (int) $row[$key];
    }
    /**
     * Serialize entity for insert/update (no id / timestamps for insert).
     *
     * @param Restriction $entity Domain entity.
     *
     * @return array<string, mixed> Column map for SQL.
     */
    public function entity_to_insert_row(Restriction $entity): array
    {
        return array('property_id' => $entity->get_property_id(), 'accommodation_type_id' => $entity->get_accommodation_type_id(), 'rate_plan_id' => $entity->get_rate_plan_id(), 'stay_date' => $entity->get_stay_date()->format('Y-m-d'), 'min_los' => $entity->get_min_los(), 'max_los' => $entity->get_max_los(), 'cta' => $entity->is_cta() ? 1 : 0, 'ctd' => $entity->is_ctd() ? 1 : 0, 'stop_sell' => $entity->is_stop_sell() ? 1 : 0);
    }
}
