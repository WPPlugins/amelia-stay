<?php

/**
 * Booking list options endpoint.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Rest\Booking\Admin;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Booking\ReadModel\BookingListCriteria;
use AmeliaStay\Infrastructure\Persistence\Booking\BookingListReader;
use AmeliaStay\Infrastructure\WP\Access\Capabilities;
use AmeliaStay\Infrastructure\WP\Rest\AbstractController;
use AmeliaStay\Infrastructure\WP\Rest\RouteDefinition;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;
/**
 * Keeps the legacy booking collection response compatible while adding display reads.
 */
final class BookingListController extends AbstractController
{
    /**
     * @var BookingListReader
     */
    private BookingListReader $reader;
    /**
     * Booking route base.
     *
     * @var string
     */
    protected const REST_BASE = 'bookings';
    /**
     * Constructor.
     *
     * @param BookingListReader $reader List reader.
     */
    public function __construct(BookingListReader $reader)
    {
        $this->reader = $reader;
        parent::__construct();
    }
    /**
     * Register the list options with the booking capability and nonce checks.
     *
     * @param RouteDefinition $routes Route metadata and deferred callbacks.
     */
    public static function register_route_definitions(RouteDefinition $routes): void
    {
        $routes->register_admin_route('options', array('methods' => WP_REST_Server::READABLE, 'callback' => $routes->callback('get_options'), 'args' => self::args()), Capabilities::MANAGE_BOOKINGS);
    }
    /**
     * GET /admin/bookings/options without accommodation-management privileges.
     *
     * @param WP_REST_Request $request Request.
     */
    public function get_options(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(fn(): WP_REST_Response => $this->success(array('accommodation_types' => $this->reader->accommodation_options($this->get_property_id($request)))), 'rest:booking:options');
    }
    /**
     * Schema of the list options.
     *
     * @return array<string,mixed>
     */
    public static function args(): array
    {
        return array_merge(self::pagination_params_schema(), array('property_id' => self::property_id_param_schema(\true), 'search' => array('type' => 'string', 'maxLength' => 200, 'sanitize_callback' => 'sanitize_text_field', 'default' => ''), 'statuses' => array('type' => 'array', 'items' => array('type' => 'string', 'enum' => BookingListCriteria::STATUSES), 'default' => array()), 'accommodation_type_ids' => array('type' => 'array', 'maxItems' => 100, 'items' => array('type' => 'integer', 'minimum' => 1), 'default' => array()), 'guest_id' => array('type' => 'integer', 'minimum' => 1), 'date_type' => array('type' => 'string', 'enum' => array('check_in', 'check_out', 'stay', 'created_at'), 'default' => 'check_in'), 'date_from' => array('type' => 'string', 'default' => ''), 'date_to' => array('type' => 'string', 'default' => ''), 'order_by' => array('type' => 'string', 'enum' => BookingListCriteria::SORTS, 'default' => 'created_at'), 'order_dir' => array('type' => 'string', 'enum' => array('asc', 'desc'), 'default' => 'desc')), \AmeliaStay\Infrastructure\WP\Rest\Booking\Admin\BookingListRequest::args());
    }
}
