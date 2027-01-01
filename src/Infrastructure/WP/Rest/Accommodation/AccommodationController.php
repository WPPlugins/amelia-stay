<?php

/**
 * REST controller for accommodation CRUD (admin, property-scoped).
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\WP\Rest\Accommodation;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Accommodation\Service\AccommodationBookingImpactService;
use AmeliaStay\Application\Accommodation\Service\AccommodationDeletionService;
use AmeliaStay\Application\Accommodation\Service\AccommodationUpdateService;
use AmeliaStay\Domain\Exception\PropertyException;
use AmeliaStay\Domain\Exception\AccommodationException;
use AmeliaStay\Domain\Exception\AccommodationTypeException;
use AmeliaStay\Domain\Property\Entity\Property;
use AmeliaStay\Domain\Property\Repository\PropertyRepositoryInterface;
use AmeliaStay\Domain\Accommodation\Entity\Accommodation;
use AmeliaStay\Domain\Accommodation\Repository\AccommodationQueryFilter;
use AmeliaStay\Domain\Accommodation\Repository\AccommodationRepositoryInterface;
use AmeliaStay\Domain\Accommodation\ValueObject\HousekeepingStatus;
use AmeliaStay\Domain\AccommodationType\Repository\AccommodationTypeRepositoryInterface;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
use AmeliaStay\Domain\Shared\ValueObject\LifecycleStatus;
use AmeliaStay\Infrastructure\Logger\ChannelLoggerInterface;
use AmeliaStay\Infrastructure\WP\Access\Capabilities;
use AmeliaStay\Infrastructure\WP\Rest\AbstractController;
use AmeliaStay\Infrastructure\WP\Rest\RouteDefinition;
use AmeliaStay\Infrastructure\WP\Rest\Middleware\RateLimiter;
use AmeliaStay\Infrastructure\WP\Rest\RequestValidation;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;
/**
 * Admin accommodation endpoints under /admin/properties/{property_id}/accommodations.
 */
final class AccommodationController extends AbstractController
{
    /**
     * @var AccommodationUpdateService
     */
    private AccommodationUpdateService $updates;
    /**
     * REST base segment (secondary to explicit route registration).
     *
     * @var string
     */
    protected const REST_BASE = 'accommodations';
    /**
     * Accommodation repository.
     *
     * @var AccommodationRepositoryInterface
     */
    private AccommodationRepositoryInterface $accommodations;
    /**
     * Property repository.
     *
     * @var PropertyRepositoryInterface
     */
    private PropertyRepositoryInterface $properties;
    /**
     * Accommodation type repository.
     *
     * @var AccommodationTypeRepositoryInterface
     */
    private AccommodationTypeRepositoryInterface $accommodation_types;
    /**
     * Payload builder.
     *
     * @var AccommodationPayloadBuilder
     */
    private \AmeliaStay\Infrastructure\WP\Rest\Accommodation\AccommodationPayloadBuilder $payload_builder;
    /**
     * Assigned booking lookup used for upcoming booking counts.
     *
     * @var AccommodationBookingImpactService|null
     */
    private ?AccommodationBookingImpactService $booking_impact;
    /**
     * Deletion workflow that unassigns upcoming bookings.
     *
     * @var AccommodationDeletionService|null
     */
    private ?AccommodationDeletionService $deletion;
    /**
     * Constructor.
     *
     * @param AccommodationRepositoryInterface       $accommodations           Accommodations.
     * @param PropertyRepositoryInterface            $properties      Properties.
     * @param AccommodationTypeRepositoryInterface   $accommodation_types      Accommodation types.
     * @param AccommodationUpdateService             $updates Room update workflow.
     * @param AccommodationPayloadBuilder|null       $payload_builder Optional payload mapper.
     * @param RateLimiter|null                       $rate_limiter    Optional rate limiter.
     * @param ChannelLoggerInterface|null            $logger          Optional logger.
     * @param AccommodationBookingImpactService|null $booking_impact Optional upcoming booking lookup.
     * @param AccommodationDeletionService|null      $deletion       Optional deletion workflow.
     */
    public function __construct(AccommodationRepositoryInterface $accommodations, PropertyRepositoryInterface $properties, AccommodationTypeRepositoryInterface $accommodation_types, AccommodationUpdateService $updates, ?\AmeliaStay\Infrastructure\WP\Rest\Accommodation\AccommodationPayloadBuilder $payload_builder = null, ?RateLimiter $rate_limiter = null, ?ChannelLoggerInterface $logger = null, ?AccommodationBookingImpactService $booking_impact = null, ?AccommodationDeletionService $deletion = null)
    {
        $this->updates = $updates;
        parent::__construct($rate_limiter, $logger);
        $this->booking_impact = $booking_impact;
        $this->deletion = $deletion;
        $this->accommodations = $accommodations;
        $this->properties = $properties;
        $this->accommodation_types = $accommodation_types;
        $this->payload_builder = null !== $payload_builder ? $payload_builder : new \AmeliaStay\Infrastructure\WP\Rest\Accommodation\AccommodationPayloadBuilder();
    }
    /**
     * Register property-scoped accommodation routes.
     *
     * @param RouteDefinition $routes Route metadata and deferred callbacks.
     */
    public static function register_route_definitions(RouteDefinition $routes): void
    {
        $cap = Capabilities::MANAGE_ACCOMMODATIONS;
        $ns = $routes->namespace;
        $base = '/admin/properties/(?P<property_id>[\d]+)/accommodations';
        self::register_accommodation_bulk_route($routes, $ns, $base, $cap);
        self::register_accommodation_collection_routes($routes, $ns, $base, $cap);
        self::register_accommodation_item_routes($routes, $ns, $base, $cap);
    }
    /**
     * Register POST .../bulk.
     *
     * @param RouteDefinition $routes Route metadata and deferred callbacks.
     * @param string          $ns   Namespace.
     * @param string          $base Base path including property segment.
     * @param string          $cap  Capability slug.
     *
     * @return void
     */
    private static function register_accommodation_bulk_route(RouteDefinition $routes, string $ns, string $base, string $cap): void
    {
        \register_rest_route($ns, $base . '/bulk', array(array('methods' => WP_REST_Server::CREATABLE, 'callback' => $routes->callback('bulk_create_accommodations'), 'permission_callback' => function (WP_REST_Request $request) use ($cap, $routes) {
            return $routes->check_admin_permission($cap, $request);
        }, 'args' => array('property_id' => self::property_id_param_schema(\true)))));
    }
    /**
     * Register collection GET/POST routes.
     *
     * @param RouteDefinition $routes Route metadata and deferred callbacks.
     * @param string          $ns   Namespace.
     * @param string          $base Base path including property segment.
     * @param string          $cap  Capability slug.
     *
     * @return void
     */
    private static function register_accommodation_collection_routes(RouteDefinition $routes, string $ns, string $base, string $cap): void
    {
        $hk_enum = \array_map(static fn(HousekeepingStatus $status): string => $status->value, HousekeepingStatus::cases());
        \register_rest_route($ns, $base, array(array('methods' => WP_REST_Server::READABLE, 'callback' => $routes->callback('list_accommodations'), 'permission_callback' => function (WP_REST_Request $request) use ($cap, $routes) {
            return $routes->check_admin_permission($cap, $request);
        }, 'args' => \array_merge(array('property_id' => self::property_id_param_schema(\true)), self::accommodation_pagination_params_schema(), array('accommodation_type_id' => array('description' => \__('Filter by accommodation type id.', 'amelia-stay'), 'type' => 'integer', 'minimum' => 1, 'required' => \false, 'sanitize_callback' => 'absint'), 'status' => array('description' => \__('Filter by status (active or inactive).', 'amelia-stay'), 'type' => 'string', 'enum' => array(LifecycleStatus::Active()->value, LifecycleStatus::Inactive()->value), 'required' => \false), 'housekeeping_status' => array('description' => \__('Filter by housekeeping status.', 'amelia-stay'), 'type' => 'string', 'enum' => $hk_enum, 'required' => \false), 'floor' => array('description' => \__('Filter by floor label.', 'amelia-stay'), 'type' => 'string', 'required' => \false, 'sanitize_callback' => array(RequestValidation::class, 'text')), 'order' => array('description' => \__('Sort order: sort_order asc (default) or desc.', 'amelia-stay'), 'type' => 'string', 'enum' => array('asc', 'desc'), 'required' => \false)))), array('methods' => WP_REST_Server::CREATABLE, 'callback' => $routes->callback('create_accommodation'), 'permission_callback' => function (WP_REST_Request $request) use ($cap, $routes) {
            return $routes->check_admin_permission($cap, $request);
        }, 'args' => array('property_id' => self::property_id_param_schema(\true)))));
    }
    /**
     * Pagination for accommodation lists (default 50, max 200).
     *
     * @return array<string, array<string, mixed>>
     */
    private static function accommodation_pagination_params_schema(): array
    {
        return array('page' => array('description' => \__('Current page of the collection.', 'amelia-stay'), 'type' => 'integer', 'default' => 1, 'minimum' => 1, 'sanitize_callback' => 'absint', 'validate_callback' => array(RequestValidation::class, 'positive_int')), 'per_page' => array('description' => \__('Maximum number of items per page.', 'amelia-stay'), 'type' => 'integer', 'default' => 50, 'minimum' => 1, 'maximum' => 200, 'sanitize_callback' => 'absint', 'validate_callback' => array(RequestValidation::class, 'positive_int')));
    }
    /**
     * Register single resource routes.
     *
     * @param RouteDefinition $routes Route metadata and deferred callbacks.
     * @param string          $ns   Namespace.
     * @param string          $base Base path including property segment.
     * @param string          $cap  Capability slug.
     *
     * @return void
     */
    private static function register_accommodation_item_routes(RouteDefinition $routes, string $ns, string $base, string $cap): void
    {
        $id_args = array('property_id' => self::property_id_param_schema(\true), 'id' => self::id_param_schema());
        \register_rest_route($ns, $base . '/(?P<id>[\d]+)', array(array('methods' => WP_REST_Server::READABLE, 'callback' => $routes->callback('get_accommodation'), 'permission_callback' => function (WP_REST_Request $request) use ($cap, $routes) {
            return $routes->check_admin_permission($cap, $request);
        }, 'args' => $id_args), array('methods' => 'PUT', 'callback' => $routes->callback('replace_accommodation'), 'permission_callback' => function (WP_REST_Request $request) use ($cap, $routes) {
            return $routes->check_admin_permission($cap, $request);
        }, 'args' => $id_args), array('methods' => 'PATCH', 'callback' => $routes->callback('patch_accommodation'), 'permission_callback' => function (WP_REST_Request $request) use ($cap, $routes) {
            return $routes->check_admin_permission($cap, $request);
        }, 'args' => $id_args), array('methods' => WP_REST_Server::DELETABLE, 'callback' => $routes->callback('delete_accommodation'), 'permission_callback' => function (WP_REST_Request $request) use ($cap, $routes) {
            return $routes->check_admin_permission($cap, $request);
        }, 'args' => $id_args)));
    }
    /**
     * GET collection.
     *
     * @param WP_REST_Request $request Request.
     */
    public function list_accommodations(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(function () use ($request): array {
            $property_id = $this->resolve_property_id($request);
            $this->load_non_deleted_property($property_id);
            $filter = $this->accommodation_query_filter_from_request($request);
            $collection = $this->accommodations->find_by_property(new EntityId($property_id), $filter);
            $counts = $this->upcoming_booking_counts($property_id);
            $data = array();
            foreach ($collection as $accommodation) {
                $data[] = $this->accommodation_payload($accommodation, $counts);
            }
            return $data;
        }, 'rest:accommodations:list');
    }
    /**
     * Build listing filter from query params.
     *
     * @param WP_REST_Request $request Request.
     */
    private function accommodation_query_filter_from_request(WP_REST_Request $request): AccommodationQueryFilter
    {
        list($page, $per_page) = $this->accommodation_list_pagination($request);
        $filters = $this->accommodation_list_scalar_filters($request);
        $order_by = $this->accommodation_list_order_by_clause($request);
        return new AccommodationQueryFilter($filters['status'], $filters['housekeeping_status'], $filters['floor'], $filters['accommodation_type_id'], $per_page, ($page - 1) * $per_page, $order_by);
    }
    /**
     * Parse page and per_page with guardrails.
     *
     * @param WP_REST_Request $request Request.
     *
     * @return array{0: int, 1: int} Page (1-based) and per_page.
     */
    private function accommodation_list_pagination(WP_REST_Request $request): array
    {
        $page = (int) $request->get_param('page');
        $per_page = (int) $request->get_param('per_page');
        if ($page < 1) {
            $page = 1;
        }
        if ($per_page < 1) {
            $per_page = 50;
        }
        if ($per_page > 200) {
            $per_page = 200;
        }
        return array($page, $per_page);
    }
    /**
     * Parse optional filter query params.
     *
     * @param WP_REST_Request $request Request.
     *
     * @return array{status: ?string, housekeeping_status: ?string, floor: ?string, accommodation_type_id: ?int}
     */
    private function accommodation_list_scalar_filters(WP_REST_Request $request): array
    {
        $status = $request->get_param('status');
        $status = \is_string($status) ? $status : null;
        $hk = $request->get_param('housekeeping_status');
        $hk = \is_string($hk) ? $hk : null;
        $floor = $request->get_param('floor');
        $floor = \is_string($floor) ? $floor : null;
        $accommodation_type_filter = $request->get_param('accommodation_type_id');
        $accommodation_type_filter = null !== $accommodation_type_filter && '' !== (string) $accommodation_type_filter ? (int) $accommodation_type_filter : null;
        return array('status' => $status, 'housekeeping_status' => $hk, 'floor' => $floor, 'accommodation_type_id' => $accommodation_type_filter);
    }
    /**
     * Whitelist sort order from the "order" query param.
     *
     * @param WP_REST_Request $request Request.
     */
    private function accommodation_list_order_by_clause(WP_REST_Request $request): string
    {
        $order = $request->get_param('order');
        $order = \is_string($order) ? \strtolower($order) : 'asc';
        return 'desc' === $order ? AccommodationQueryFilter::ORDER_SORT_DESC : AccommodationQueryFilter::ORDER_SORT_ASC;
    }
    /**
     * GET single.
     *
     * @param WP_REST_Request $request Request.
     */
    public function get_accommodation(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(function () use ($request): array {
            $property_id = $this->resolve_property_id($request);
            $this->load_non_deleted_property($property_id);
            $accommodation = $this->load_accommodation_for_property($property_id, (int) $request->get_param('id'));
            return $this->accommodation_payload($accommodation, $this->upcoming_booking_counts($property_id));
        }, 'rest:accommodations:get');
    }
    /**
     * POST create.
     *
     * @param WP_REST_Request $request Request.
     */
    public function create_accommodation(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(function () use ($request): WP_REST_Response {
            $property_id = $this->resolve_property_id($request);
            $this->load_non_deleted_property($property_id);
            $body = $request->get_json_params();
            $payload = $this->payload_builder->build_create_payload($body);
            $this->assert_accommodation_type_belongs_to_property($property_id, (int) $payload['accommodation_type_id']);
            $payload['property_id'] = $property_id;
            $entity = Accommodation::create($payload);
            $this->accommodations->save($entity);
            return $this->success($entity->to_api_array(), 201);
        }, 'rest:accommodations:create');
    }
    /**
     * POST bulk create.
     *
     * @param WP_REST_Request $request Request.
     */
    public function bulk_create_accommodations(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(function () use ($request): WP_REST_Response {
            $property_id = $this->resolve_property_id($request);
            $this->load_non_deleted_property($property_id);
            $body = $request->get_json_params();
            $payloads = $this->payload_builder->build_bulk_create_payloads($property_id, $body);
            $rt_id = (int) ($payloads[0]['accommodation_type_id'] ?? 0);
            $this->assert_accommodation_type_belongs_to_property($property_id, $rt_id);
            $entities = array();
            foreach ($payloads as $p) {
                $entities[] = Accommodation::create($p);
            }
            $this->accommodations->bulk_create($entities);
            $api_accommodations = array();
            foreach ($entities as $entity) {
                $api_accommodations[] = $entity->to_api_array();
            }
            return $this->success(array('created_count' => \count($entities), 'accommodations' => $api_accommodations), 201);
        }, 'rest:accommodations:bulk');
    }
    /**
     * PUT full replace.
     *
     * @param WP_REST_Request $request Request.
     */
    public function replace_accommodation(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(function () use ($request): array {
            $property_id = $this->resolve_property_id($request);
            $this->load_non_deleted_property($property_id);
            $accommodation = $this->load_accommodation_for_property($property_id, (int) $request->get_param('id'));
            $body = $request->get_json_params();
            $full = $this->payload_builder->build_full_replace_payload($body, $accommodation->to_array());
            $this->assert_accommodation_type_belongs_to_property($property_id, (int) $full['accommodation_type_id']);
            // Omitted fields keep the value the room has when the change is saved, not the one read above.
            return $this->updates->update($property_id, (int) $accommodation->id(), \array_intersect_key($full, $body))->to_api_array();
        }, 'rest:accommodations:put');
    }
    /**
     * PATCH partial update.
     *
     * @param WP_REST_Request $request Request.
     */
    public function patch_accommodation(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(function () use ($request): array {
            $property_id = $this->resolve_property_id($request);
            $this->load_non_deleted_property($property_id);
            $accommodation = $this->load_accommodation_for_property($property_id, (int) $request->get_param('id'));
            $body = $request->get_json_params();
            $patch = $this->payload_builder->build_patch_payload($body);
            if (isset($patch['accommodation_type_id'])) {
                $this->assert_accommodation_type_belongs_to_property($property_id, (int) $patch['accommodation_type_id']);
            }
            return $this->accommodation_payload($this->updates->update($property_id, (int) $accommodation->id(), $patch), $this->upcoming_booking_counts($property_id));
        }, 'rest:accommodations:patch');
    }
    /**
     * DELETE soft-delete.
     *
     * @param WP_REST_Request $request Request.
     */
    public function delete_accommodation(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(function () use ($request): WP_REST_Response {
            $property_id = $this->resolve_property_id($request);
            $this->load_non_deleted_property($property_id);
            $id = (int) $request->get_param('id');
            $this->load_accommodation_for_property($property_id, $id);
            if (null !== $this->deletion) {
                $unassigned = $this->deletion->delete($property_id, $id, \get_current_user_id(), self::blocks_action($request->get_param('blocks')));
                return $this->success(array('unassigned_booking_count' => $unassigned), 200);
            }
            $this->accommodations->soft_delete(new EntityId($property_id), new EntityId($id));
            return $this->success(null, 200);
        }, 'rest:accommodations:delete');
    }
    /**
     * Choice for the blocked dates of a deleted room; null asks for one when the room has blocks.
     *
     * @param mixed $value Raw `blocks` parameter.
     * @throws AccommodationException When it is neither of the choices.
     */
    private static function blocks_action($value): ?string
    {
        if (null === $value || \in_array($value, array(AccommodationDeletionService::BLOCKS_MOVE, AccommodationDeletionService::BLOCKS_DELETE), \true)) {
            return $value;
        }
        throw new AccommodationException(\esc_html__('Invalid field value.', 'amelia-stay'), 'ameliastay_accommodation_invalid_field', 422, array('field' => 'blocks'));
    }
    /**
     * Upcoming booking counts keyed by accommodation id.
     *
     * @param int $property_id Property id.
     *
     * @return array<int, int>
     */
    private function upcoming_booking_counts(int $property_id): array
    {
        return null === $this->booking_impact ? array() : $this->booking_impact->upcoming_counts($property_id);
    }
    /**
     * API representation with the number of in-house and upcoming assigned bookings.
     *
     * @param Accommodation   $accommodation Accommodation aggregate.
     * @param array<int, int> $counts        Upcoming booking counts keyed by accommodation id.
     *
     * @return array<string, mixed>
     */
    private function accommodation_payload(Accommodation $accommodation, array $counts): array
    {
        $payload = $accommodation->to_api_array();
        $payload['upcoming_booking_count'] = $counts[(int) $accommodation->id()] ?? 0;
        return $payload;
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
     * Load accommodation and ensure it belongs to the property.
     *
     * @param int $property_id Property id from URL.
     * @param int $accommodation_id     Accommodation id.
     *
     * @return Accommodation
     *
     * @throws AccommodationException When missing or wrong property.
     */
    private function load_accommodation_for_property(int $property_id, int $accommodation_id): Accommodation
    {
        $accommodation = $this->accommodations->find_by_id(new EntityId($accommodation_id));
        if (null === $accommodation || $accommodation->property_id() !== $property_id) {
            throw new AccommodationException(\esc_html__('Accommodation not found.', 'amelia-stay'), 'ameliastay_accommodation_not_found', 404);
        }
        return $accommodation;
    }
    /**
     * Ensure accommodation type exists, is not deleted, and belongs to the property.
     *
     * @param int $property_id  Property id.
     * @param int $accommodation_type_id Accommodation type id.
     *
     * @return void
     *
     * @throws AccommodationTypeException When invalid.
     */
    private function assert_accommodation_type_belongs_to_property(int $property_id, int $accommodation_type_id): void
    {
        $accommodation_type = $this->accommodation_types->find_by_id(new EntityId($property_id), new EntityId($accommodation_type_id));
        if (null === $accommodation_type) {
            throw new AccommodationTypeException(\esc_html__('Accommodation type not found.', 'amelia-stay'), 'ameliastay_accommodation_type_not_found', 404);
        }
    }
}
