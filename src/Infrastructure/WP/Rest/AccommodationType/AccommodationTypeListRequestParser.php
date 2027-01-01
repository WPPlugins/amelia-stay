<?php

/**
 * Parses accommodation type list request parameters.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\WP\Rest\AccommodationType;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\AccommodationType\Repository\AccommodationTypeQueryFilter;
use WP_REST_Request;
/**
 * Converts REST list query parameters into a repository filter.
 */
final class AccommodationTypeListRequestParser
{
    /**
     * Build a repository filter from request query params.
     *
     * @param WP_REST_Request $request Request.
     */
    public static function filter(WP_REST_Request $request): AccommodationTypeQueryFilter
    {
        $page = self::bounded_int($request->get_param('page'), 1, 1, null);
        $per_page = self::bounded_int($request->get_param('per_page'), 20, 1, 100);
        $status = $request->get_param('status');
        $status = \is_string($status) ? $status : null;
        $search = $request->get_param('search');
        $search = \is_string($search) ? $search : null;
        return new AccommodationTypeQueryFilter($status, $per_page, ($page - 1) * $per_page, self::order_by($request), $search);
    }
    /**
     * Normalize an integer with optional min/max bounds.
     *
     * @param mixed    $raw     Raw value.
     * @param int      $fallback Default value.
     * @param int      $min     Minimum value.
     * @param int|null $max     Maximum value.
     */
    private static function bounded_int($raw, int $fallback, int $min, ?int $max): int
    {
        $value = (int) $raw;
        if ($value < $min) {
            $value = $fallback;
        }
        if (null !== $max && $value > $max) {
            $value = $max;
        }
        return $value;
    }
    /**
     * Resolve list sort order.
     *
     * @param WP_REST_Request $request Request.
     */
    private static function order_by(WP_REST_Request $request): string
    {
        $order = $request->get_param('order');
        $order = \is_string($order) ? \strtolower($order) : 'asc';
        $is_desc = 'desc' === $order;
        $order_by = $request->get_param('order_by');
        $order_by = \is_string($order_by) ? \strtolower($order_by) : 'sort_order';
        $sort_orders = array('sort_order' => array(AccommodationTypeQueryFilter::ORDER_SORT_ASC, AccommodationTypeQueryFilter::ORDER_SORT_DESC), 'name' => array(AccommodationTypeQueryFilter::ORDER_NAME_ASC, AccommodationTypeQueryFilter::ORDER_NAME_DESC), 'base_occupancy' => array(AccommodationTypeQueryFilter::ORDER_BASE_OCCUPANCY_ASC, AccommodationTypeQueryFilter::ORDER_BASE_OCCUPANCY_DESC), 'max_occupancy' => array(AccommodationTypeQueryFilter::ORDER_MAX_OCCUPANCY_ASC, AccommodationTypeQueryFilter::ORDER_MAX_OCCUPANCY_DESC), 'unit_count' => array(AccommodationTypeQueryFilter::ORDER_UNIT_COUNT_ASC, AccommodationTypeQueryFilter::ORDER_UNIT_COUNT_DESC), 'status' => array(AccommodationTypeQueryFilter::ORDER_STATUS_ASC, AccommodationTypeQueryFilter::ORDER_STATUS_DESC));
        $resolved = $sort_orders[$order_by] ?? $sort_orders['sort_order'];
        return $is_desc ? $resolved[1] : $resolved[0];
    }
}
