<?php

/**
 * Read-only cancellation / no-show settlement preview (AMST-143).
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Rest\Booking;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Booking\Service\BookingSettlementPreviewService;
use AmeliaStay\Infrastructure\Logger\ChannelLoggerInterface;
use AmeliaStay\Infrastructure\WP\Access\Capabilities;
use AmeliaStay\Infrastructure\WP\Rest\AbstractController;
use AmeliaStay\Infrastructure\WP\Rest\Middleware\RateLimiter;
use AmeliaStay\Infrastructure\WP\Rest\RouteDefinition;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;
/**
 * POST /admin/bookings/{id}/settlement-preview — the amounts cancel or no-show would record now.
 */
final class BookingSettlementPreviewController extends AbstractController
{
    /**
     * @var BookingSettlementPreviewService
     * @readonly
     */
    private BookingSettlementPreviewService $previews;
    /**
     * REST base path.
     *
     * @var string
     */
    protected const REST_BASE = 'bookings';
    /**
     * Constructor.
     *
     * @param BookingSettlementPreviewService $previews     Preview workflow.
     * @param RateLimiter|null                $rate_limiter Optional limiter.
     * @param ChannelLoggerInterface|null     $logger       Optional logger.
     */
    public function __construct(BookingSettlementPreviewService $previews, ?RateLimiter $rate_limiter = null, ?ChannelLoggerInterface $logger = null)
    {
        $this->previews = $previews;
        parent::__construct($rate_limiter, $logger);
    }
    /**
     * {@inheritDoc}
     *
     * @param RouteDefinition $routes Route metadata and deferred callbacks.
     */
    public static function register_route_definitions(RouteDefinition $routes): void
    {
        $routes->register_admin_route('(?P<id>[\d]+)/settlement-preview', array('methods' => WP_REST_Server::CREATABLE, 'callback' => $routes->callback('preview'), 'args' => array('id' => self::id_param_schema(), 'property_id' => self::property_id_param_schema(\true))), Capabilities::MANAGE_BOOKINGS);
    }
    /**
     * Preview the settlement. Nothing is saved.
     *
     * @param WP_REST_Request $request REST request.
     */
    public function preview(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(function () use ($request): WP_REST_Response {
            $property_id = $this->get_property_id($request);
            if ($property_id < 1) {
                return $this->error('ameliastay_missing_property', \__('property_id is required.', 'amelia-stay'), 422);
            }
            $params = $request->get_json_params();
            $settlement = $this->previews->preview((int) $request->get_param('id'), $property_id, \AmeliaStay\Infrastructure\WP\Rest\Booking\BookingSettlementRequestParser::action($params), \AmeliaStay\Infrastructure\WP\Rest\Booking\BookingSettlementRequestParser::strict_waive_fee($params));
            return $this->success($settlement->to_array());
        }, 'rest:booking:lifecycle');
    }
}
