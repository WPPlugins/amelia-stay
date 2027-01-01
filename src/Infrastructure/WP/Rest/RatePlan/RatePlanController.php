<?php

/**
 * REST controller for rate plan CRUD (admin, property-scoped).
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\WP\Rest\RatePlan;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\RatePlan\Service\RatePlanAdminService;
use AmeliaStay\Domain\Exception\PricingException;
use AmeliaStay\Domain\Exception\PropertyException;
use AmeliaStay\Domain\Property\Entity\Property;
use AmeliaStay\Domain\Property\Repository\PropertyRepositoryInterface;
use AmeliaStay\Domain\RatePlan\Entity\RatePlan;
use AmeliaStay\Domain\RatePlan\Repository\RatePlanQueryFilter;
use AmeliaStay\Domain\RatePlan\Repository\RatePlanRepositoryInterface;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
use AmeliaStay\Domain\Shared\ValueObject\LifecycleStatus;
use AmeliaStay\Infrastructure\Logger\ChannelLoggerInterface;
use AmeliaStay\Infrastructure\WP\Access\Capabilities;
use AmeliaStay\Infrastructure\WP\Rest\AbstractController;
use AmeliaStay\Infrastructure\WP\Rest\RouteDefinition;
use AmeliaStay\Infrastructure\WP\Rest\Middleware\RateLimiter;
use AmeliaStay\Infrastructure\WP\Rest\RatePlan\Support\RatePlanApiEnricher;
use AmeliaStay\Infrastructure\WP\Rest\RatePlan\Support\RatePlanPayloadBuilder;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;
/**
 * Admin rate plan endpoints under /admin/properties/{property_id}/rate-plans.
 */
final class RatePlanController extends AbstractController
{
    /**
     * REST base segment.
     *
     * @var string
     */
    protected const REST_BASE = 'rate-plans';
    /**
     * Rate plan repository.
     *
     * @var RatePlanRepositoryInterface
     */
    private RatePlanRepositoryInterface $rate_plans;
    /**
     * Property repository (existence checks).
     *
     * @var PropertyRepositoryInterface
     */
    private PropertyRepositoryInterface $properties;
    /**
     * Payload builder.
     *
     * @var RatePlanPayloadBuilder
     */
    private RatePlanPayloadBuilder $payload_builder;
    /**
     * API response enricher.
     *
     * @var RatePlanApiEnricher
     */
    private RatePlanApiEnricher $api_enricher;
    /**
     * Rate plan mutation service (create / replace / patch with derived cascading).
     *
     * @var RatePlanAdminService
     */
    private RatePlanAdminService $admin_service;
    /**
     * Constructor.
     *
     * @param RatePlanRepositoryInterface $rate_plans      Rate plans.
     * @param PropertyRepositoryInterface $properties      Properties.
     * @param RatePlanAdminService        $admin_service   Application service for mutations.
     * @param RatePlanPayloadBuilder|null $payload_builder Optional payload mapper.
     * @param RatePlanApiEnricher|null    $api_enricher    Optional enricher.
     * @param RateLimiter|null            $rate_limiter    Optional rate limiter.
     * @param ChannelLoggerInterface|null $logger          Optional logger.
     */
    public function __construct(RatePlanRepositoryInterface $rate_plans, PropertyRepositoryInterface $properties, RatePlanAdminService $admin_service, ?RatePlanPayloadBuilder $payload_builder = null, ?RatePlanApiEnricher $api_enricher = null, ?RateLimiter $rate_limiter = null, ?ChannelLoggerInterface $logger = null)
    {
        parent::__construct($rate_limiter, $logger);
        $this->rate_plans = $rate_plans;
        $this->properties = $properties;
        $this->admin_service = $admin_service;
        $this->payload_builder = null !== $payload_builder ? $payload_builder : new RatePlanPayloadBuilder();
        $this->api_enricher = null !== $api_enricher ? $api_enricher : new RatePlanApiEnricher($rate_plans);
    }
    /**
     * Register property-scoped rate plan routes.
     *
     * @param RouteDefinition $routes Route metadata and deferred callbacks.
     */
    public static function register_route_definitions(RouteDefinition $routes): void
    {
        $cap = Capabilities::MANAGE_RATES;
        $ns = $routes->namespace;
        $base = '/admin/properties/(?P<property_id>[\d]+)/rate-plans';
        self::register_rate_plan_collection_routes($routes, $ns, $base, $cap);
        self::register_rate_plan_item_routes($routes, $ns, $base, $cap);
    }
    /**
     * Register collection GET/POST routes.
     *
     * @param RouteDefinition $routes Route metadata and deferred callbacks.
     * @param string          $ns   Namespace.
     * @param string          $base Base path including property segment.
     * @param string          $cap  Capability slug.
     */
    private static function register_rate_plan_collection_routes(RouteDefinition $routes, string $ns, string $base, string $cap): void
    {
        \register_rest_route($ns, $base, array(array('methods' => WP_REST_Server::READABLE, 'callback' => $routes->callback('list_rate_plans'), 'permission_callback' => function (WP_REST_Request $request) use ($cap, $routes) {
            return $routes->check_admin_permission($cap, $request);
        }, 'args' => \array_merge(array('property_id' => self::property_id_param_schema(\true)), self::pagination_params_schema(), array('status' => array('description' => \__('Filter by status (active or inactive).', 'amelia-stay'), 'type' => 'string', 'enum' => array(LifecycleStatus::Active()->value, LifecycleStatus::Inactive()->value), 'required' => \false), 'is_public' => array('description' => \__('Filter by public visibility.', 'amelia-stay'), 'type' => 'boolean', 'required' => \false), 'order' => array('description' => \__('Sort order: sort_order asc (default) or desc.', 'amelia-stay'), 'type' => 'string', 'enum' => array('asc', 'desc'), 'required' => \false)))), array('methods' => WP_REST_Server::CREATABLE, 'callback' => $routes->callback('create_rate_plan'), 'permission_callback' => function (WP_REST_Request $request) use ($cap, $routes) {
            return $routes->check_admin_permission($cap, $request);
        }, 'args' => array('property_id' => self::property_id_param_schema(\true)))));
    }
    /**
     * Register single resource routes.
     *
     * @param RouteDefinition $routes Route metadata and deferred callbacks.
     * @param string          $ns   Namespace.
     * @param string          $base Base path including property segment.
     * @param string          $cap  Capability slug.
     */
    private static function register_rate_plan_item_routes(RouteDefinition $routes, string $ns, string $base, string $cap): void
    {
        $id_args = array('property_id' => self::property_id_param_schema(\true), 'id' => self::id_param_schema());
        \register_rest_route($ns, $base . '/(?P<id>[\d]+)', array(array('methods' => WP_REST_Server::READABLE, 'callback' => $routes->callback('get_rate_plan'), 'permission_callback' => function (WP_REST_Request $request) use ($cap, $routes) {
            return $routes->check_admin_permission($cap, $request);
        }, 'args' => $id_args), array('methods' => 'PUT', 'callback' => $routes->callback('replace_rate_plan'), 'permission_callback' => function (WP_REST_Request $request) use ($cap, $routes) {
            return $routes->check_admin_permission($cap, $request);
        }, 'args' => $id_args), array('methods' => 'PATCH', 'callback' => $routes->callback('patch_rate_plan'), 'permission_callback' => function (WP_REST_Request $request) use ($cap, $routes) {
            return $routes->check_admin_permission($cap, $request);
        }, 'args' => $id_args), array('methods' => WP_REST_Server::DELETABLE, 'callback' => $routes->callback('delete_rate_plan'), 'permission_callback' => function (WP_REST_Request $request) use ($cap, $routes) {
            return $routes->check_admin_permission($cap, $request);
        }, 'args' => $id_args)));
    }
    /**
     * GET collection.
     *
     * @param WP_REST_Request $request Request.
     */
    public function list_rate_plans(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(function () use ($request): array {
            $property_id = $this->resolve_property_id($request);
            $this->load_non_deleted_property($property_id);
            $page = (int) $request->get_param('page');
            $per_page = (int) $request->get_param('per_page');
            if ($page < 1) {
                $page = 1;
            }
            if ($per_page < 1) {
                $per_page = 20;
            }
            if ($per_page > 100) {
                $per_page = 100;
            }
            $status = $request->get_param('status');
            $status = \is_string($status) ? $status : null;
            $is_public = $request->get_param('is_public');
            $is_public = null !== $is_public ? (bool) $is_public : null;
            $order = $request->get_param('order');
            $order = \is_string($order) ? \strtolower($order) : 'asc';
            $order_by = 'desc' === $order ? RatePlanQueryFilter::ORDER_SORT_DESC : RatePlanQueryFilter::ORDER_SORT_ASC;
            $filter = new RatePlanQueryFilter($status, $is_public, $per_page, ($page - 1) * $per_page, $order_by);
            $collection = $this->rate_plans->find_by_property(new EntityId($property_id), $filter);
            $items = array();
            foreach ($collection as $rate_plan) {
                $items[] = $rate_plan;
            }
            return $this->api_enricher->enrich_list($items);
        }, 'rest:rate-plans:list');
    }
    /**
     * GET single.
     *
     * @param WP_REST_Request $request Request.
     */
    public function get_rate_plan(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(function () use ($request): array {
            $property_id = $this->resolve_property_id($request);
            $this->load_non_deleted_property($property_id);
            $rate_plan = $this->load_rate_plan_for_property($property_id, (int) $request->get_param('id'));
            return $this->api_enricher->enrich_detail($rate_plan);
        }, 'rest:rate-plans:get');
    }
    /**
     * POST create — delegates mutation logic to RatePlanAdminService.
     *
     * @param WP_REST_Request $request Request.
     */
    public function create_rate_plan(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(function () use ($request): WP_REST_Response {
            $property_id = $this->resolve_property_id($request);
            $this->load_non_deleted_property($property_id);
            $body = $request->get_json_params();
            $payload = $this->payload_builder->build_create_payload(\is_array($body) ? $body : array());
            $result = $this->admin_service->create($property_id, $payload);
            return $this->success($this->api_enricher->enrich_one($result->rate_plan), 201, $result->warnings);
        }, 'rest:rate-plans:create');
    }
    /**
     * PUT full replace — delegates mutation logic to RatePlanAdminService.
     *
     * @param WP_REST_Request $request Request.
     */
    public function replace_rate_plan(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(function () use ($request): WP_REST_Response {
            $property_id = $this->resolve_property_id($request);
            $this->load_non_deleted_property($property_id);
            $rate_plan = $this->load_rate_plan_for_property($property_id, (int) $request->get_param('id'));
            $body = $request->get_json_params();
            $full = $this->payload_builder->build_full_replace_payload(\is_array($body) ? $body : array(), $rate_plan->to_array());
            unset($full['property_id']);
            $result = $this->admin_service->replace($rate_plan, $property_id, $full);
            return $this->success($this->api_enricher->enrich_one($result->rate_plan), 200, $result->warnings);
        }, 'rest:rate-plans:put');
    }
    /**
     * PATCH partial update — delegates mutation logic to RatePlanAdminService.
     *
     * @param WP_REST_Request $request Request.
     */
    public function patch_rate_plan(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(function () use ($request): array {
            $property_id = $this->resolve_property_id($request);
            $this->load_non_deleted_property($property_id);
            $rate_plan = $this->load_rate_plan_for_property($property_id, (int) $request->get_param('id'));
            $body = $request->get_json_params();
            $patch = $this->payload_builder->build_patch_payload(\is_array($body) ? $body : array(), $rate_plan->is_derived());
            $updated = $this->admin_service->patch($rate_plan, $property_id, $patch);
            return $this->api_enricher->enrich_one($updated);
        }, 'rest:rate-plans:patch');
    }
    /**
     * DELETE soft-delete.
     *
     * @param WP_REST_Request $request Request.
     */
    public function delete_rate_plan(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(function () use ($request): WP_REST_Response {
            $property_id = $this->resolve_property_id($request);
            $this->load_non_deleted_property($property_id);
            $id = (int) $request->get_param('id');
            $this->load_rate_plan_for_property($property_id, $id);
            $children = $this->rate_plans->find_by_parent_for_property(new EntityId($property_id), new EntityId($id));
            $this->admin_service->delete($property_id, $id);
            $warnings = array();
            if ($children->count() > 0) {
                $warnings[] = array('code' => 'ameliastay_rate_plan_deleted_with_derived_children', 'message' => \__('This rate plan had derived child plans. They were not deleted; reassign or remove them manually.', 'amelia-stay'));
            }
            return $this->success(null, 200, $warnings);
        }, 'rest:rate-plans:delete');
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
    /**
     * Load rate plan and ensure it belongs to the property.
     *
     * @param int $property_id  Property id from URL.
     * @param int $rate_plan_id Rate plan id.
     *
     * @return RatePlan
     *
     * @throws PricingException When missing or wrong property.
     */
    private function load_rate_plan_for_property(int $property_id, int $rate_plan_id): RatePlan
    {
        $rate_plan = $this->rate_plans->find_by_id(new EntityId($rate_plan_id));
        if (null === $rate_plan) {
            throw new PricingException(\esc_html__('Rate plan not found.', 'amelia-stay'), 'ameliastay_rate_plan_not_found', 404);
        }
        if ($rate_plan->get_property_id() !== $property_id) {
            throw new PricingException(\esc_html__('Resource belongs to a different property.', 'amelia-stay'), 'ameliastay_cross_property_access', 403);
        }
        return $rate_plan;
    }
}
