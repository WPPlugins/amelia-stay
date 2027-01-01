<?php

/**
 * Public search results: accommodation types with prices for dates and guests.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Rest\Search;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Availability\DTO\StaySearchQuery;
use AmeliaStay\Application\Availability\Service\StaySearchService;
use AmeliaStay\Infrastructure\Logger\ChannelLoggerInterface;
use AmeliaStay\Infrastructure\WP\Rest\AbstractController;
use AmeliaStay\Infrastructure\WP\Rest\Middleware\RateLimiter;
use AmeliaStay\Infrastructure\WP\Rest\RouteDefinition;
use DateTimeImmutable;
use DateTimeZone;
use WP_REST_Request;
use WP_REST_Response;
/**
 * GET /public/search/results. Reads only: no inventory hold and no booking.
 */
class SearchResultsController extends AbstractController
{
    /**
     * @var StaySearchService
     */
    private StaySearchService $search;
    /**
     * Route base under the public group.
     *
     * @var string
     */
    protected const REST_BASE = 'search';
    /**
     * Units left are returned only when this many or fewer remain.
     */
    private const LOW_UNITS_THRESHOLD = 5;
    /**
     * Constructor.
     *
     * @param StaySearchService           $search       Search use case.
     * @param RateLimiter|null            $rate_limiter Public rate limiter.
     * @param ChannelLoggerInterface|null $logger       Logger.
     */
    public function __construct(StaySearchService $search, ?RateLimiter $rate_limiter = null, ?ChannelLoggerInterface $logger = null)
    {
        $this->search = $search;
        parent::__construct($rate_limiter, $logger);
    }
    /**
     * Register routes.
     *
     * @param RouteDefinition $routes Route metadata and deferred callbacks.
     */
    public static function register_route_definitions(RouteDefinition $routes): void
    {
        $routes->register_public_route('results', \AmeliaStay\Infrastructure\WP\Rest\Search\SearchResultsRouteDefinitions::results_endpoint($routes->callback('results')), \true, 'search_results');
    }
    /**
     * GET results: every accommodation type of the property for the stay.
     *
     * @param WP_REST_Request $request Request.
     */
    public function results(WP_REST_Request $request): WP_REST_Response
    {
        $response = $this->execute_with_error_handling(function () use ($request): array {
            $property_id = $this->get_property_id($request);
            /**
             * Units left of an accommodation type are returned only when this many or fewer remain.
             *
             * @param int $threshold   Default threshold.
             * @param int $property_id Searched property.
             */
            $threshold = (int) \apply_filters('ameliastay_search_low_units_threshold', self::LOW_UNITS_THRESHOLD, $property_id);
            return $this->search->search(new StaySearchQuery($property_id, self::date((string) $request->get_param('check_in')), self::date((string) $request->get_param('check_out')), (int) $request->get_param('adults'), (int) ($request->get_param('children') ?? 0), \max(0, $threshold)));
        }, 'rest:search:results');
        $response->header('Cache-Control', 'no-store');
        return $response;
    }
    /**
     * Calendar date at UTC midnight, as the availability engine expects stay dates.
     *
     * @param string $value Date validated as Y-m-d by the route arguments.
     */
    private static function date(string $value): DateTimeImmutable
    {
        return new DateTimeImmutable($value . ' 00:00:00', new DateTimeZone('UTC'));
    }
}
