<?php

/**
 * Accommodation type admin list SQL query helper.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\Persistence\AccommodationType;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\AccommodationType\Repository\AccommodationTypeQueryFilter;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
use AmeliaStay\Domain\Shared\ValueObject\LifecycleStatus;
/**
 * Keeps list/search/sort/count SQL out of the repository aggregate persistence class.
 */
final class WpdbAccommodationTypeListQuery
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
     * Fetch paged accommodation type rows.
     *
     * @param EntityId                     $property_id Property id.
     * @param AccommodationTypeQueryFilter $filter      Query filter.
     *
     * @return mixed
     */
    public function find_rows(EntityId $property_id, AccommodationTypeQueryFilter $filter)
    {
        return $this->is_descending_order($filter) ? $this->find_rows_desc($property_id, $filter) : $this->find_rows_asc($property_id, $filter);
    }
    /**
     * Count accommodation types matching the list filters.
     *
     * @param EntityId                     $property_id Property id.
     * @param AccommodationTypeQueryFilter $filter      Query filter.
     */
    public function count_types(EntityId $property_id, AccommodationTypeQueryFilter $filter): int
    {
        $wpdb = $this->wpdb;
        $filter_parts = $this->filter_prepare_parts($filter);
        $count = $wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM %i rt INNER JOIN %i p ON p.id = rt.property_id WHERE rt.property_id = %d AND rt.deleted_at IS NULL AND rt.status != %s AND p.status != %s AND (%d = 0 OR rt.status = %s) AND (%d = 0 OR rt.name LIKE %s OR rt.code LIKE %s)', $this->accommodation_types_table(), $this->properties_table(), $property_id->to_int(), LifecycleStatus::Deleted()->value, LifecycleStatus::Deleted()->value, $filter_parts['has_status'], $filter_parts['status'], $filter_parts['has_search'], $filter_parts['search'], $filter_parts['search']));
        return (int) $count;
    }
    /**
     * Count accommodation units matching the accommodation type list filters.
     *
     * @param EntityId                     $property_id Property id.
     * @param AccommodationTypeQueryFilter $filter      Query filter.
     */
    public function count_units(EntityId $property_id, AccommodationTypeQueryFilter $filter): int
    {
        $wpdb = $this->wpdb;
        $filter_parts = $this->filter_prepare_parts($filter);
        $count = $wpdb->get_var($wpdb->prepare('SELECT COUNT(r.id) FROM %i r INNER JOIN %i rt ON rt.id = r.accommodation_type_id INNER JOIN %i p ON p.id = rt.property_id WHERE r.property_id = %d AND rt.property_id = %d AND r.status != %s AND rt.deleted_at IS NULL AND rt.status != %s AND p.status != %s AND (%d = 0 OR rt.status = %s) AND (%d = 0 OR rt.name LIKE %s OR rt.code LIKE %s)', $this->accommodations_table(), $this->accommodation_types_table(), $this->properties_table(), $property_id->to_int(), $property_id->to_int(), LifecycleStatus::Deleted()->value, LifecycleStatus::Deleted()->value, LifecycleStatus::Deleted()->value, $filter_parts['has_status'], $filter_parts['status'], $filter_parts['has_search'], $filter_parts['search'], $filter_parts['search']));
        return (int) $count;
    }
    /**
     * List rows in ascending order for the requested whitelisted column.
     *
     * @param EntityId                     $property_id Property id.
     * @param AccommodationTypeQueryFilter $filter      Query filter.
     *
     * @return mixed
     */
    private function find_rows_asc(EntityId $property_id, AccommodationTypeQueryFilter $filter)
    {
        $wpdb = $this->wpdb;
        $filter_parts = $this->filter_prepare_parts($filter);
        $order_column = $this->order_column($filter);
        return $wpdb->get_results($wpdb->prepare('SELECT rt.* FROM %i rt INNER JOIN %i p ON p.id = rt.property_id LEFT JOIN (SELECT r.accommodation_type_id, COUNT(*) AS unit_count FROM %i r WHERE r.property_id = %d AND r.status != %s GROUP BY r.accommodation_type_id) unit_counts ON unit_counts.accommodation_type_id = rt.id WHERE rt.property_id = %d AND rt.deleted_at IS NULL AND rt.status != %s AND p.status != %s AND (%d = 0 OR rt.status = %s) AND (%d = 0 OR rt.name LIKE %s OR rt.code LIKE %s) ORDER BY CASE WHEN %s = "sort_order" THEN rt.sort_order END ASC, CASE WHEN %s = "base_occupancy" THEN rt.base_occupancy END ASC, CASE WHEN %s = "max_occupancy" THEN rt.max_occupancy END ASC, CASE WHEN %s = "unit_count" THEN COALESCE(unit_counts.unit_count, 0) END ASC, CASE WHEN %s = "name" THEN rt.name END ASC, CASE WHEN %s = "status" THEN rt.status END ASC, rt.id ASC LIMIT %d OFFSET %d', $this->accommodation_types_table(), $this->properties_table(), $this->accommodations_table(), $property_id->to_int(), LifecycleStatus::Deleted()->value, $property_id->to_int(), LifecycleStatus::Deleted()->value, LifecycleStatus::Deleted()->value, $filter_parts['has_status'], $filter_parts['status'], $filter_parts['has_search'], $filter_parts['search'], $filter_parts['search'], $order_column, $order_column, $order_column, $order_column, $order_column, $order_column, \max(1, $filter->limit()), \max(0, $filter->offset())), \ARRAY_A);
    }
    /**
     * List rows in descending order for the requested whitelisted column.
     *
     * @param EntityId                     $property_id Property id.
     * @param AccommodationTypeQueryFilter $filter      Query filter.
     *
     * @return mixed
     */
    private function find_rows_desc(EntityId $property_id, AccommodationTypeQueryFilter $filter)
    {
        $wpdb = $this->wpdb;
        $filter_parts = $this->filter_prepare_parts($filter);
        $order_column = $this->order_column($filter);
        return $wpdb->get_results($wpdb->prepare('SELECT rt.* FROM %i rt INNER JOIN %i p ON p.id = rt.property_id LEFT JOIN (SELECT r.accommodation_type_id, COUNT(*) AS unit_count FROM %i r WHERE r.property_id = %d AND r.status != %s GROUP BY r.accommodation_type_id) unit_counts ON unit_counts.accommodation_type_id = rt.id WHERE rt.property_id = %d AND rt.deleted_at IS NULL AND rt.status != %s AND p.status != %s AND (%d = 0 OR rt.status = %s) AND (%d = 0 OR rt.name LIKE %s OR rt.code LIKE %s) ORDER BY CASE WHEN %s = "sort_order" THEN rt.sort_order END DESC, CASE WHEN %s = "base_occupancy" THEN rt.base_occupancy END DESC, CASE WHEN %s = "max_occupancy" THEN rt.max_occupancy END DESC, CASE WHEN %s = "unit_count" THEN COALESCE(unit_counts.unit_count, 0) END DESC, CASE WHEN %s = "name" THEN rt.name END DESC, CASE WHEN %s = "status" THEN rt.status END DESC, rt.id ASC LIMIT %d OFFSET %d', $this->accommodation_types_table(), $this->properties_table(), $this->accommodations_table(), $property_id->to_int(), LifecycleStatus::Deleted()->value, $property_id->to_int(), LifecycleStatus::Deleted()->value, LifecycleStatus::Deleted()->value, $filter_parts['has_status'], $filter_parts['status'], $filter_parts['has_search'], $filter_parts['search'], $filter_parts['search'], $order_column, $order_column, $order_column, $order_column, $order_column, $order_column, \max(1, $filter->limit()), \max(0, $filter->offset())), \ARRAY_A);
    }
    /**
     * Build fixed optional filter values for prepared list queries.
     *
     * @param AccommodationTypeQueryFilter $filter Query filter.
     *
     * @return array{has_status:int,status:string,has_search:int,search:string}
     */
    private function filter_prepare_parts(AccommodationTypeQueryFilter $filter): array
    {
        $search = null !== $filter->search() ? $this->like_pattern($filter->search()) : '';
        return array('has_status' => null !== $filter->status() ? 1 : 0, 'status' => (string) ($filter->status() ?? ''), 'has_search' => '' !== $search ? 1 : 0, 'search' => $search);
    }
    /**
     * Whether the requested order is descending.
     *
     * @param AccommodationTypeQueryFilter $filter Query filter.
     */
    private function is_descending_order(AccommodationTypeQueryFilter $filter): bool
    {
        return \in_array($filter->order_by(), array(AccommodationTypeQueryFilter::ORDER_SORT_DESC, AccommodationTypeQueryFilter::ORDER_NAME_DESC, AccommodationTypeQueryFilter::ORDER_BASE_OCCUPANCY_DESC, AccommodationTypeQueryFilter::ORDER_MAX_OCCUPANCY_DESC, AccommodationTypeQueryFilter::ORDER_UNIT_COUNT_DESC, AccommodationTypeQueryFilter::ORDER_STATUS_DESC), \true);
    }
    /**
     * Resolve the requested order column key.
     *
     * @param AccommodationTypeQueryFilter $filter Query filter.
     */
    private function order_column(AccommodationTypeQueryFilter $filter): string
    {
        $columns = array(AccommodationTypeQueryFilter::ORDER_SORT_ASC => 'sort_order', AccommodationTypeQueryFilter::ORDER_SORT_DESC => 'sort_order', AccommodationTypeQueryFilter::ORDER_NAME_ASC => 'name', AccommodationTypeQueryFilter::ORDER_NAME_DESC => 'name', AccommodationTypeQueryFilter::ORDER_BASE_OCCUPANCY_ASC => 'base_occupancy', AccommodationTypeQueryFilter::ORDER_BASE_OCCUPANCY_DESC => 'base_occupancy', AccommodationTypeQueryFilter::ORDER_MAX_OCCUPANCY_ASC => 'max_occupancy', AccommodationTypeQueryFilter::ORDER_MAX_OCCUPANCY_DESC => 'max_occupancy', AccommodationTypeQueryFilter::ORDER_UNIT_COUNT_ASC => 'unit_count', AccommodationTypeQueryFilter::ORDER_UNIT_COUNT_DESC => 'unit_count', AccommodationTypeQueryFilter::ORDER_STATUS_ASC => 'status', AccommodationTypeQueryFilter::ORDER_STATUS_DESC => 'status');
        return $columns[$filter->order_by()] ?? 'sort_order';
    }
    /**
     * Build a LIKE pattern with SQL wildcard escaping.
     *
     * @param string $value Search value.
     */
    private function like_pattern(string $value): string
    {
        return '%' . \addcslashes($value, '\_%') . '%';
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
    /**
     * Accommodations table name.
     */
    private function accommodations_table(): string
    {
        return $this->wpdb->prefix . 'amst_accommodations';
    }
}
