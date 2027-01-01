<?php

/**
 * Public per-day availability calendar endpoint.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Rest\Availability;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Availability\Service\AvailabilityCalendarService;
use AmeliaStay\Infrastructure\WP\Rest\AbstractController;
use AmeliaStay\Infrastructure\WP\Rest\Middleware\RateLimiterInterface;
use AmeliaStay\Infrastructure\WP\Rest\RouteDefinition;
use WP_REST_Request;
use WP_REST_Response;
/**
 * GET /public/availability/calendar: which days can start a stay and which cannot end one.
 */
final class AvailabilityCalendarController extends AbstractController
{
    /**
     * REST base segment, shared with the other availability routes.
     *
     * @var string
     */
    protected const REST_BASE = 'availability';
    /**
     * Calendar use case.
     *
     * @var AvailabilityCalendarService
     */
    private AvailabilityCalendarService $calendar;
    /**
     * Constructor.
     *
     * No logger is passed on: an invalid public request must not be logged as an error.
     *
     * @param AvailabilityCalendarService $calendar     Calendar use case.
     * @param RateLimiterInterface|null   $rate_limiter Rate limiter.
     */
    public function __construct(AvailabilityCalendarService $calendar, ?RateLimiterInterface $rate_limiter = null)
    {
        parent::__construct($rate_limiter);
        $this->calendar = $calendar;
    }
    /**
     * {@inheritDoc}
     *
     * @param RouteDefinition $routes Route metadata and deferred callbacks.
     */
    public static function register_route_definitions(RouteDefinition $routes): void
    {
        $routes->register_public_route('calendar', \AmeliaStay\Infrastructure\WP\Rest\Availability\AvailabilityRouteDefinitions::calendar_endpoint($routes->callback('calendar')), \true, 'availability_calendar');
    }
    /**
     * GET calendar: one entry per day of the inclusive range.
     *
     * @param WP_REST_Request $request Request.
     */
    public function calendar(WP_REST_Request $request): WP_REST_Response
    {
        $response = $this->execute_with_error_handling(function () use ($request): array {
            $type_ids = \AmeliaStay\Infrastructure\WP\Rest\Availability\AccommodationTypeListFilter::from_request($request);
            $type_id = $request->get_param('accommodation_type_id');
            return $this->calendar->calendar($this->get_property_id($request), null === $type_id || '' === $type_id ? null : (int) $type_id, (string) $request->get_param('from'), (string) $request->get_param('to'), $type_ids)->to_array();
        }, 'rest:availability:calendar');
        // Holds and bookings change within seconds; no response of this route may be cached.
        $response->header('Cache-Control', 'no-store');
        return $response;
    }
}
