<?php

/**
 * REST controller for the admin nightly rate grid.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\WP\Rest\RatePlan;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\Persistence\RatePlan\RateCalendarQuery;
use AmeliaStay\Domain\Exception\PropertyException;
use AmeliaStay\Domain\Property\Entity\Property;
use AmeliaStay\Domain\Property\Repository\PropertyRepositoryInterface;
use AmeliaStay\Domain\RatePlan\Repository\NightlyRateRepositoryInterface;
use AmeliaStay\Domain\Shared\ValueObject\DateRange;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
use AmeliaStay\Infrastructure\Logger\ChannelLoggerInterface;
use AmeliaStay\Infrastructure\WP\Access\Capabilities;
use AmeliaStay\Infrastructure\WP\Rest\AbstractController;
use AmeliaStay\Infrastructure\WP\Rest\RouteDefinition;
use AmeliaStay\Infrastructure\WP\Rest\Middleware\RateLimiter;
use AmeliaStay\Infrastructure\WP\Rest\RatePlan\Support\NightlyRatePayloadBuilder;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;
/**
 * Admin nightly rate endpoints under /admin/properties/{property_id}/rates.
 */
final class NightlyRateController extends AbstractController
{
    /**
     * @var RateCalendarQuery|null
     */
    private ?RateCalendarQuery $calendar = null;
    /**
     * REST base segment.
     *
     * @var string
     */
    protected const REST_BASE = 'rates';
    /**
     * Nightly rate repository.
     *
     * @var NightlyRateRepositoryInterface
     */
    private NightlyRateRepositoryInterface $nightly_rates;
    /**
     * Property repository (existence checks).
     *
     * @var PropertyRepositoryInterface
     */
    private PropertyRepositoryInterface $properties;
    /**
     * Payload builder.
     *
     * @var NightlyRatePayloadBuilder
     */
    private NightlyRatePayloadBuilder $payload_builder;
    /**
     * Constructor.
     *
     * @param NightlyRateRepositoryInterface $nightly_rates   Nightly rates.
     * @param PropertyRepositoryInterface    $properties      Properties.
     * @param NightlyRatePayloadBuilder|null $payload_builder Optional payload mapper.
     * @param RateLimiter|null               $rate_limiter    Optional rate limiter.
     * @param ChannelLoggerInterface|null    $logger          Optional logger.
     * @param RateCalendarQuery|null         $calendar Calendar projection.
     */
    public function __construct(NightlyRateRepositoryInterface $nightly_rates, PropertyRepositoryInterface $properties, ?NightlyRatePayloadBuilder $payload_builder = null, ?RateLimiter $rate_limiter = null, ?ChannelLoggerInterface $logger = null, ?RateCalendarQuery $calendar = null)
    {
        $this->calendar = $calendar;
        parent::__construct($rate_limiter, $logger);
        $this->nightly_rates = $nightly_rates;
        $this->properties = $properties;
        $this->payload_builder = null !== $payload_builder ? $payload_builder : new NightlyRatePayloadBuilder();
    }
    /**
     * Register the admin rate grid route.
     *
     * @param RouteDefinition $routes Route metadata and deferred callbacks.
     */
    public static function register_route_definitions(RouteDefinition $routes): void
    {
        $cap = Capabilities::MANAGE_RATES;
        $ns = $routes->namespace;
        $base = '/admin/properties/(?P<property_id>[\d]+)/rates';
        self::register_grid_route($routes, $ns, $base, $cap);
    }
    /**
     * Register GET rate grid.
     *
     * @param RouteDefinition $routes Route metadata and deferred callbacks.
     * @param string          $ns   Namespace.
     * @param string          $base Base path.
     * @param string          $cap  Capability slug.
     */
    private static function register_grid_route(RouteDefinition $routes, string $ns, string $base, string $cap): void
    {
        \register_rest_route($ns, $base, array(array('methods' => WP_REST_Server::READABLE, 'callback' => $routes->callback('get_rate_grid'), 'permission_callback' => function (WP_REST_Request $request) use ($cap, $routes) {
            return $routes->check_admin_permission($cap, $request);
        }, 'args' => array('property_id' => self::property_id_param_schema(\true), 'view' => array('type' => 'string', 'enum' => array('grid', 'calendar'), 'default' => 'grid'), 'include_occupancy' => array('type' => 'boolean', 'default' => \false), 'start_date' => array('description' => \__('Start date (Y-m-d).', 'amelia-stay'), 'type' => 'string', 'required' => \true), 'end_date' => array('description' => \__('End date (Y-m-d).', 'amelia-stay'), 'type' => 'string', 'required' => \true), 'accommodation_type_ids' => array('description' => \__('Comma-separated accommodation type IDs.', 'amelia-stay'), 'type' => 'string', 'required' => \false), 'rate_plan_ids' => array('description' => \__('Comma-separated rate plan IDs.', 'amelia-stay'), 'type' => 'string', 'required' => \false)))));
    }
    /**
     * GET rate grid.
     *
     * @param WP_REST_Request $request Request.
     */
    public function get_rate_grid(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(function () use ($request): array {
            $property_id = $this->resolve_property_id($request);
            $this->load_non_deleted_property($property_id);
            $grid_params = $this->payload_builder->build_grid_params($request->get_query_params());
            if ('calendar' === $request->get_param('view') && null !== $this->calendar) {
                return $this->calendar->read($property_id, $grid_params, (bool) $request->get_param('include_occupancy'));
            }
            $range = DateRange::from_strings($grid_params['start_date'], $grid_params['end_date'], 90);
            return $this->nightly_rates->find_grid(new EntityId($property_id), $range, $grid_params['accommodation_type_ids'], $grid_params['rate_plan_ids']);
        }, 'rest:rates:grid');
    }
    /**
     * Resolve property id from route.
     *
     * @param WP_REST_Request $request Request.
     *
     * @return int
     *
     * @throws PropertyException When missing or invalid.
     */
    private function resolve_property_id(WP_REST_Request $request): int
    {
        $id = $this->get_property_id($request);
        if ($id < 1) {
            throw new PropertyException(\esc_html__('Property not found.', 'amelia-stay'), 'ameliastay_property_not_found', 404);
        }
        return $id;
    }
    /**
     * Load property or throw not-found.
     *
     * @param int $id Property id.
     *
     * @return Property
     *
     * @throws PropertyException When the property does not exist.
     */
    private function load_non_deleted_property(int $id): Property
    {
        $property = $this->properties->find_by_id(new EntityId($id));
        if (null === $property) {
            throw new PropertyException(\esc_html__('Property not found.', 'amelia-stay'), 'ameliastay_property_not_found', 404);
        }
        return $property;
    }
}
