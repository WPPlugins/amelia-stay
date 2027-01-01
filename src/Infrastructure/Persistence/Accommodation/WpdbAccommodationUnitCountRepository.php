<?php

/**
 * WordPress $wpdb accommodation unit count queries.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\Persistence\Accommodation;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Accommodation\Repository\AccommodationUnitCountRepositoryInterface;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
use AmeliaStay\Domain\Shared\ValueObject\LifecycleStatus;
/**
 * Queries grouped accommodation counts for accommodation type admin payloads.
 */
final class WpdbAccommodationUnitCountRepository implements AccommodationUnitCountRepositoryInterface
{
    /**
     * WordPress database abstraction (or test double).
     *
     * @var object
     */
    private $wpdb;
    /**
     * Constructor.
     *
     * @param object $wpdb Database object.
     */
    public function __construct(object $wpdb)
    {
        $this->wpdb = $wpdb;
    }
    /**
     * Count accommodations for multiple accommodation types scoped to one property.
     *
     * @param EntityId    $property_id            Property id.
     * @param int[]       $accommodation_type_ids Accommodation type ids.
     * @param string|null $status                 active|inactive or null for any non-deleted.
     *
     * @return array<int, int>
     */
    public function count_by_accommodation_type_ids(EntityId $property_id, array $accommodation_type_ids, ?string $status = null): array
    {
        $ids = $this->normalize_ids($accommodation_type_ids);
        if (array() === $ids || LifecycleStatus::Deleted()->value === $status) {
            return array();
        }
        return $this->count_by_ids($property_id, $ids, $status);
    }
    /**
     * Normalize requested ids.
     *
     * @param int[] $accommodation_type_ids Raw ids.
     *
     * @return int[]
     */
    private function normalize_ids(array $accommodation_type_ids): array
    {
        return array_values(array_unique(array_filter(array_map('intval', $accommodation_type_ids), static function (int $id): bool {
            return $id > 0;
        })));
    }
    /**
     * Count ids for any non-deleted status or an explicit status.
     *
     * @param EntityId    $property_id Property id.
     * @param int[]       $ids         Accommodation type ids.
     * @param string|null $status      Optional status.
     *
     * @return array<int, int>
     */
    private function count_by_ids(EntityId $property_id, array $ids, ?string $status): array
    {
        $wpdb = $this->wpdb;
        if (null !== $status) {
            $rows = $wpdb->get_results($wpdb->prepare('SELECT r.accommodation_type_id, COUNT(*) AS unit_count FROM %i r INNER JOIN %i rt ON rt.id = r.accommodation_type_id INNER JOIN %i p ON p.id = r.property_id WHERE r.property_id = %d AND r.status = %s AND r.status != %s AND rt.deleted_at IS NULL AND rt.status != %s AND p.status != %s', $this->accommodations_table(), $this->accommodation_types_table(), $this->properties_table(), $property_id->to_int(), $status, LifecycleStatus::Deleted()->value, LifecycleStatus::Deleted()->value, LifecycleStatus::Deleted()->value) . ' AND r.accommodation_type_id IN (' . \implode(',', \array_map('intval', $ids)) . ')' . ' GROUP BY r.accommodation_type_id', \ARRAY_A);
            return $this->map_count_rows($rows);
        }
        $rows = $wpdb->get_results($wpdb->prepare('SELECT r.accommodation_type_id, COUNT(*) AS unit_count FROM %i r INNER JOIN %i rt ON rt.id = r.accommodation_type_id INNER JOIN %i p ON p.id = r.property_id WHERE r.property_id = %d AND r.status != %s AND rt.deleted_at IS NULL AND rt.status != %s AND p.status != %s', $this->accommodations_table(), $this->accommodation_types_table(), $this->properties_table(), $property_id->to_int(), LifecycleStatus::Deleted()->value, LifecycleStatus::Deleted()->value, LifecycleStatus::Deleted()->value) . ' AND r.accommodation_type_id IN (' . \implode(',', \array_map('intval', $ids)) . ')' . ' GROUP BY r.accommodation_type_id', \ARRAY_A);
        return $this->map_count_rows($rows);
    }
    /**
     * Map grouped count rows.
     *
     * @param mixed $rows Raw wpdb rows.
     *
     * @return array<int, int>
     */
    private function map_count_rows($rows): array
    {
        $counts = array();
        if (!\is_array($rows)) {
            return $counts;
        }
        foreach ($rows as $row) {
            if (\is_array($row)) {
                $counts[(int) $row['accommodation_type_id']] = (int) $row['unit_count'];
            }
        }
        return $counts;
    }
    /**
     * Accommodations table name.
     */
    private function accommodations_table(): string
    {
        return $this->wpdb->prefix . 'amst_accommodations';
    }
    /**
     * Accommodation types table name.
     */
    private function accommodation_types_table(): string
    {
        return $this->wpdb->prefix . 'amst_accommodation_types';
    }
    /**
     * Properties table name.
     */
    private function properties_table(): string
    {
        return $this->wpdb->prefix . 'amst_properties';
    }
}
