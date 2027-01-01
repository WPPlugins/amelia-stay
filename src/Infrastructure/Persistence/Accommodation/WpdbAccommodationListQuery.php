<?php

/**
 * Executes joined accommodation listing queries for {@see WpdbAccommodationRepository}.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\Persistence\Accommodation;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Accommodation\Entity\Accommodation;
use AmeliaStay\Domain\Accommodation\Repository\AccommodationCollection;
use AmeliaStay\Domain\Accommodation\Repository\AccommodationQueryFilter;
use AmeliaStay\Domain\Shared\ValueObject\LifecycleStatus;
/**
 * Fetches accommodation rows with property and accommodation-type join constraints.
 */
final class WpdbAccommodationListQuery
{
    /**
     * @var object
     */
    private object $wpdb;
    /**
     * @var string
     */
    private string $accommodations_table;
    /**
     * @var string
     */
    private string $accommodation_types_table;
    /**
     * @var string
     */
    private string $properties_table;
    /**
     * Constructor.
     *
     * @param object $wpdb             WordPress {@see \wpdb} (untyped for test doubles).
     * @param string $accommodations_table      Accommodations table name.
     * @param string $accommodation_types_table Accommodation types table name.
     * @param string $properties_table Properties table name.
     */
    public function __construct(object $wpdb, string $accommodations_table, string $accommodation_types_table, string $properties_table)
    {
        $this->wpdb = $wpdb;
        $this->accommodations_table = $accommodations_table;
        $this->accommodation_types_table = $accommodation_types_table;
        $this->properties_table = $properties_table;
    }
    /**
     * List accommodations scoped to an accommodation type or a property.
     *
     * @param int|null                 $fixed_accommodation_type_id Accommodation type id or null.
     * @param int|null                 $fixed_property_id  Property id or null.
     * @param AccommodationQueryFilter $filter             Filters.
     *
     * @return AccommodationCollection
     */
    public function fetch(?int $fixed_accommodation_type_id, ?int $fixed_property_id, AccommodationQueryFilter $filter): AccommodationCollection
    {
        $b = \AmeliaStay\Infrastructure\Persistence\Accommodation\AccommodationListSqlBindings::from_filter($filter);
        $order_desc = AccommodationQueryFilter::ORDER_SORT_DESC === $filter->order_by();
        if (null !== $fixed_accommodation_type_id) {
            $rows = $order_desc ? $this->fetch_by_accommodation_type_desc($fixed_accommodation_type_id, $b) : $this->fetch_by_accommodation_type_asc($fixed_accommodation_type_id, $b);
        } elseif (null !== $fixed_property_id && $fixed_property_id > 0) {
            $property_id = $fixed_property_id;
            $rows = $order_desc ? $this->fetch_by_property_desc($property_id, $b) : $this->fetch_by_property_asc($property_id, $b);
        } else {
            $rows = null;
        }
        return $this->hydrate_collection($rows);
    }
    /**
     * Map SQL rows to a {@see AccommodationCollection}.
     *
     * @param mixed $rows Raw rows from {@see wpdb::get_results()}.
     */
    private function hydrate_collection($rows): AccommodationCollection
    {
        if (!\is_array($rows)) {
            return new AccommodationCollection(array());
        }
        $items = array();
        foreach ($rows as $row) {
            if (\is_array($row)) {
                $items[] = Accommodation::reconstitute($row);
            }
        }
        return new AccommodationCollection($items);
    }
    /**
     * List by accommodation type, ascending sort_order.
     *
     * @param int                          $fixed_accommodation_type_id Accommodation type id.
     * @param AccommodationListSqlBindings $b                  Bind values.
     *
     * @return list<array<string, mixed>>|null
     */
    private function fetch_by_accommodation_type_asc(int $fixed_accommodation_type_id, \AmeliaStay\Infrastructure\Persistence\Accommodation\AccommodationListSqlBindings $b): ?array
    {
        $wpdb = $this->wpdb;
        return $wpdb->get_results($wpdb->prepare('SELECT r.*, rt.name AS accommodation_type_name FROM %i r INNER JOIN %i rt ON rt.id = r.accommodation_type_id INNER JOIN %i p ON p.id = r.property_id WHERE r.accommodation_type_id = %d AND r.status != %s AND rt.deleted_at IS NULL AND rt.status != %s AND p.status != %s AND (%d = 0 OR r.status = %s) AND (%d = 0 OR r.housekeeping_status = %s) AND (%d = 0 OR r.floor = %s) ORDER BY r.sort_order ASC, r.id ASC LIMIT %d OFFSET %d', $this->accommodations_table, $this->accommodation_types_table, $this->properties_table, $fixed_accommodation_type_id, LifecycleStatus::Deleted()->value, LifecycleStatus::Deleted()->value, LifecycleStatus::Deleted()->value, $b->has_status, $b->status_val, $b->has_hk, $b->hk_val, $b->has_floor, $b->floor_val, $b->limit, $b->offset), \ARRAY_A);
    }
    /**
     * List by accommodation type, descending sort_order.
     *
     * @param int                          $fixed_accommodation_type_id Accommodation type id.
     * @param AccommodationListSqlBindings $b                  Bind values.
     *
     * @return list<array<string, mixed>>|null
     */
    private function fetch_by_accommodation_type_desc(int $fixed_accommodation_type_id, \AmeliaStay\Infrastructure\Persistence\Accommodation\AccommodationListSqlBindings $b): ?array
    {
        $wpdb = $this->wpdb;
        return $wpdb->get_results($wpdb->prepare('SELECT r.*, rt.name AS accommodation_type_name FROM %i r INNER JOIN %i rt ON rt.id = r.accommodation_type_id INNER JOIN %i p ON p.id = r.property_id WHERE r.accommodation_type_id = %d AND r.status != %s AND rt.deleted_at IS NULL AND rt.status != %s AND p.status != %s AND (%d = 0 OR r.status = %s) AND (%d = 0 OR r.housekeeping_status = %s) AND (%d = 0 OR r.floor = %s) ORDER BY r.sort_order DESC, r.id ASC LIMIT %d OFFSET %d', $this->accommodations_table, $this->accommodation_types_table, $this->properties_table, $fixed_accommodation_type_id, LifecycleStatus::Deleted()->value, LifecycleStatus::Deleted()->value, LifecycleStatus::Deleted()->value, $b->has_status, $b->status_val, $b->has_hk, $b->hk_val, $b->has_floor, $b->floor_val, $b->limit, $b->offset), \ARRAY_A);
    }
    /**
     * List by property, ascending sort_order.
     *
     * @param int                          $property_id Property id.
     * @param AccommodationListSqlBindings $b           Bind values.
     *
     * @return list<array<string, mixed>>|null
     */
    private function fetch_by_property_asc(int $property_id, \AmeliaStay\Infrastructure\Persistence\Accommodation\AccommodationListSqlBindings $b): ?array
    {
        $wpdb = $this->wpdb;
        return $wpdb->get_results($wpdb->prepare('SELECT r.*, rt.name AS accommodation_type_name FROM %i r INNER JOIN %i rt ON rt.id = r.accommodation_type_id INNER JOIN %i p ON p.id = r.property_id WHERE r.property_id = %d AND r.status != %s AND rt.deleted_at IS NULL AND rt.status != %s AND p.status != %s AND (%d = 0 OR r.accommodation_type_id = %d) AND (%d = 0 OR r.status = %s) AND (%d = 0 OR r.housekeeping_status = %s) AND (%d = 0 OR r.floor = %s) ORDER BY r.sort_order ASC, r.id ASC LIMIT %d OFFSET %d', $this->accommodations_table, $this->accommodation_types_table, $this->properties_table, $property_id, LifecycleStatus::Deleted()->value, LifecycleStatus::Deleted()->value, LifecycleStatus::Deleted()->value, $b->has_filter_rt, $b->filter_rt_id, $b->has_status, $b->status_val, $b->has_hk, $b->hk_val, $b->has_floor, $b->floor_val, $b->limit, $b->offset), \ARRAY_A);
    }
    /**
     * List by property, descending sort_order.
     *
     * @param int                          $property_id Property id.
     * @param AccommodationListSqlBindings $b           Bind values.
     *
     * @return list<array<string, mixed>>|null
     */
    private function fetch_by_property_desc(int $property_id, \AmeliaStay\Infrastructure\Persistence\Accommodation\AccommodationListSqlBindings $b): ?array
    {
        $wpdb = $this->wpdb;
        return $wpdb->get_results($wpdb->prepare('SELECT r.*, rt.name AS accommodation_type_name FROM %i r INNER JOIN %i rt ON rt.id = r.accommodation_type_id INNER JOIN %i p ON p.id = r.property_id WHERE r.property_id = %d AND r.status != %s AND rt.deleted_at IS NULL AND rt.status != %s AND p.status != %s AND (%d = 0 OR r.accommodation_type_id = %d) AND (%d = 0 OR r.status = %s) AND (%d = 0 OR r.housekeeping_status = %s) AND (%d = 0 OR r.floor = %s) ORDER BY r.sort_order DESC, r.id ASC LIMIT %d OFFSET %d', $this->accommodations_table, $this->accommodation_types_table, $this->properties_table, $property_id, LifecycleStatus::Deleted()->value, LifecycleStatus::Deleted()->value, LifecycleStatus::Deleted()->value, $b->has_filter_rt, $b->filter_rt_id, $b->has_status, $b->status_val, $b->has_hk, $b->hk_val, $b->has_floor, $b->floor_val, $b->limit, $b->offset), \ARRAY_A);
    }
}
