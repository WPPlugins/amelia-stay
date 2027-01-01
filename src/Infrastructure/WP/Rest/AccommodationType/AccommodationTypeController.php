<?php

/**
 * REST controller for accommodation type CRUD (admin, property-scoped).
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\WP\Rest\AccommodationType;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Accommodation\Service\AccommodationTypeDeletionService;
use AmeliaStay\Domain\Availability\Service\PublicStayScope;
use AmeliaStay\Domain\Exception\PropertyException;
use AmeliaStay\Domain\Exception\AccommodationTypeException;
use AmeliaStay\Domain\Accommodation\Repository\AccommodationUnitCountRepositoryInterface;
use AmeliaStay\Domain\Property\Entity\Property;
use AmeliaStay\Domain\Property\Repository\PropertyRepositoryInterface;
use AmeliaStay\Domain\AccommodationType\Entity\AccommodationType;
use AmeliaStay\Domain\AccommodationType\Repository\AccommodationTypeRepositoryInterface;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
use AmeliaStay\Domain\Shared\ValueObject\LifecycleStatus;
use AmeliaStay\Infrastructure\Logger\ChannelLoggerInterface;
use AmeliaStay\Infrastructure\WP\Access\Capabilities;
use AmeliaStay\Infrastructure\WP\Rest\AbstractController;
use AmeliaStay\Infrastructure\WP\Rest\RouteDefinition;
use AmeliaStay\Infrastructure\WP\Rest\Middleware\RateLimiter;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;
/**
 * Admin accommodation type endpoints under /admin/properties/{property_id}/accommodation-types.
 */
final class AccommodationTypeController extends AbstractController
{
    /**
     * @var AccommodationTypeDeletionService|null
     */
    private ?AccommodationTypeDeletionService $deletion = null;
    /**
     * REST base segment (secondary to explicit route registration).
     *
     * @var string
     */
    protected const REST_BASE = 'accommodation-types';
    /**
     * Accommodation type repository.
     *
     * @var AccommodationTypeRepositoryInterface
     */
    private AccommodationTypeRepositoryInterface $accommodation_types;
    /**
     * Property repository (existence checks).
     *
     * @var PropertyRepositoryInterface
     */
    private PropertyRepositoryInterface $properties;
    /**
     * Accommodation units repository for list enrichment.
     *
     * @var AccommodationUnitCountRepositoryInterface|null
     */
    private ?AccommodationUnitCountRepositoryInterface $unit_counts;
    /**
     * Response payload builder.
     *
     * @var AccommodationTypeResponsePayloadBuilder
     */
    private \AmeliaStay\Infrastructure\WP\Rest\AccommodationType\AccommodationTypeResponsePayloadBuilder $response_payload_builder;
    /**
     * Request payload builder.
     *
     * @var AccommodationTypePayloadBuilder
     */
    private \AmeliaStay\Infrastructure\WP\Rest\AccommodationType\AccommodationTypePayloadBuilder $payload_builder;
    /**
     * Constructor.
     *
     * @param AccommodationTypeRepositoryInterface           $accommodation_types      Accommodation types.
     * @param PropertyRepositoryInterface                    $properties      Properties.
     * @param AccommodationUnitCountRepositoryInterface|null $unit_counts Optional accommodation unit counts.
     * @param AccommodationTypePayloadBuilder|null           $payload_builder Optional payload mapper.
     * @param RateLimiter|null                               $rate_limiter    Optional rate limiter.
     * @param ChannelLoggerInterface|null                    $logger          Optional logger.
     * @param AccommodationTypeDeletionService|null          $deletion        Optional deletion workflow.
     * @param PublicStayScope|null                           $scope           Price eligibility.
     */
    public function __construct(AccommodationTypeRepositoryInterface $accommodation_types, PropertyRepositoryInterface $properties, ?AccommodationUnitCountRepositoryInterface $unit_counts = null, ?\AmeliaStay\Infrastructure\WP\Rest\AccommodationType\AccommodationTypePayloadBuilder $payload_builder = null, ?RateLimiter $rate_limiter = null, ?ChannelLoggerInterface $logger = null, ?AccommodationTypeDeletionService $deletion = null, ?PublicStayScope $scope = null)
    {
        $this->deletion = $deletion;
        parent::__construct($rate_limiter, $logger);
        $this->accommodation_types = $accommodation_types;
        $this->properties = $properties;
        $this->unit_counts = $unit_counts;
        $this->payload_builder = null !== $payload_builder ? $payload_builder : new \AmeliaStay\Infrastructure\WP\Rest\AccommodationType\AccommodationTypePayloadBuilder();
        $this->response_payload_builder = new \AmeliaStay\Infrastructure\WP\Rest\AccommodationType\AccommodationTypeResponsePayloadBuilder(null, $scope);
    }
    /**
     * Register property-scoped accommodation type routes.
     *
     * @param RouteDefinition $routes Route metadata and deferred callbacks.
     */
    public static function register_route_definitions(RouteDefinition $routes): void
    {
        $cap = Capabilities::MANAGE_ACCOMMODATIONS;
        $ns = $routes->namespace;
        $base = '/admin/properties/(?P<property_id>[\d]+)/accommodation-types';
        self::register_accommodation_type_reorder_route($routes, $ns, $base, $cap);
        self::register_accommodation_type_collection_routes($routes, $ns, $base, $cap);
        self::register_accommodation_type_item_routes($routes, $ns, $base, $cap);
    }
    /**
     * Register PUT .../reorder.
     *
     * @param RouteDefinition $routes Route metadata and deferred callbacks.
     * @param string          $ns   Namespace.
     * @param string          $base Base path including property segment.
     * @param string          $cap  Capability slug.
     *
     * @return void
     */
    private static function register_accommodation_type_reorder_route(RouteDefinition $routes, string $ns, string $base, string $cap): void
    {
        \register_rest_route($ns, $base . '/reorder', array(array('methods' => 'PUT', 'callback' => $routes->callback('reorder_accommodation_types'), 'permission_callback' => function (WP_REST_Request $request) use ($cap, $routes) {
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
    private static function register_accommodation_type_collection_routes(RouteDefinition $routes, string $ns, string $base, string $cap): void
    {
        \register_rest_route($ns, $base, array(array('methods' => WP_REST_Server::READABLE, 'callback' => $routes->callback('list_accommodation_types'), 'permission_callback' => function (WP_REST_Request $request) use ($cap, $routes) {
            return $routes->check_admin_permission($cap, $request);
        }, 'args' => \array_merge(array('property_id' => self::property_id_param_schema(\true)), self::pagination_params_schema(), array('status' => array('description' => \__('Filter by status (active or inactive).', 'amelia-stay'), 'type' => 'string', 'enum' => array(LifecycleStatus::Active()->value, LifecycleStatus::Inactive()->value), 'required' => \false), 'order' => array('description' => \__('Sort order: sort_order asc (default) or desc.', 'amelia-stay'), 'type' => 'string', 'enum' => array('asc', 'desc'), 'required' => \false), 'order_by' => array('description' => \__('Column to sort by.', 'amelia-stay'), 'type' => 'string', 'enum' => array('sort_order', 'name', 'base_occupancy', 'max_occupancy', 'unit_count', 'status'), 'required' => \false), 'search' => array('description' => \__('Search by accommodation type name or code.', 'amelia-stay'), 'type' => 'string', 'required' => \false)))), array('methods' => WP_REST_Server::CREATABLE, 'callback' => $routes->callback('create_accommodation_type'), 'permission_callback' => function (WP_REST_Request $request) use ($cap, $routes) {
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
     *
     * @return void
     */
    private static function register_accommodation_type_item_routes(RouteDefinition $routes, string $ns, string $base, string $cap): void
    {
        $id_args = array('property_id' => self::property_id_param_schema(\true), 'id' => self::id_param_schema());
        \register_rest_route($ns, $base . '/(?P<id>[\d]+)', array(array('methods' => WP_REST_Server::READABLE, 'callback' => $routes->callback('get_accommodation_type'), 'permission_callback' => function (WP_REST_Request $request) use ($cap, $routes) {
            return $routes->check_admin_permission($cap, $request);
        }, 'args' => $id_args), array('methods' => 'PUT', 'callback' => $routes->callback('replace_accommodation_type'), 'permission_callback' => function (WP_REST_Request $request) use ($cap, $routes) {
            return $routes->check_admin_permission($cap, $request);
        }, 'args' => $id_args), array('methods' => 'PATCH', 'callback' => $routes->callback('patch_accommodation_type'), 'permission_callback' => function (WP_REST_Request $request) use ($cap, $routes) {
            return $routes->check_admin_permission($cap, $request);
        }, 'args' => $id_args), array('methods' => WP_REST_Server::DELETABLE, 'callback' => $routes->callback('delete_accommodation_type'), 'permission_callback' => function (WP_REST_Request $request) use ($cap, $routes) {
            return $routes->check_admin_permission($cap, $request);
        }, 'args' => $id_args)));
    }
    /**
     * GET collection.
     *
     * @param WP_REST_Request $request Request.
     */
    public function list_accommodation_types(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(function () use ($request): array {
            $property_id = $this->resolve_property_id($request);
            $property = $this->load_non_deleted_property($property_id);
            $filter = \AmeliaStay\Infrastructure\WP\Rest\AccommodationType\AccommodationTypeListRequestParser::filter($request);
            $property_id_obj = new EntityId($property_id);
            $collection = $this->accommodation_types->find_by_property($property_id_obj, $filter);
            $counts = $this->unit_counts_for_collection($property_id, $collection->all());
            $priced = $this->response_payload_builder->priced_types($property, $collection->all());
            $items = array();
            foreach ($collection as $accommodation_type) {
                $items[] = $this->response_payload_builder->list_payload($accommodation_type, $counts, $priced);
            }
            return array('items' => $items, 'total' => $this->accommodation_types->count_by_property($property_id_obj, $filter), 'page' => (int) $request->get_param('page') > 0 ? (int) $request->get_param('page') : 1, 'per_page' => $filter->limit(), 'total_unit_count' => $this->accommodation_types->count_units_by_property($property_id_obj, $filter));
        }, 'rest:accommodation-types:list');
    }
    /**
     * GET single.
     *
     * @param WP_REST_Request $request Request.
     */
    public function get_accommodation_type(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(function () use ($request): array {
            $property_id = $this->resolve_property_id($request);
            $property = $this->load_non_deleted_property($property_id);
            $accommodation_type = $this->load_accommodation_type_for_property($property_id, (int) $request->get_param('id'));
            return $this->response_payload_builder->detail_payload($accommodation_type, $this->unit_counts_for_collection($property_id, array($accommodation_type)), $this->response_payload_builder->priced_types($property, array($accommodation_type)));
        }, 'rest:accommodation-types:get');
    }
    /**
     * POST create.
     *
     * @param WP_REST_Request $request Request.
     */
    public function create_accommodation_type(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(function () use ($request): WP_REST_Response {
            $property_id = $this->resolve_property_id($request);
            $this->load_non_deleted_property($property_id);
            $body = \AmeliaStay\Infrastructure\WP\Rest\AccommodationType\AccommodationTypeJsonBodyParser::body($request);
            $payload = $this->payload_builder->build_create_payload($body);
            \AmeliaStay\Infrastructure\WP\Rest\AccommodationType\AccommodationTypePhotoAttachmentValidator::assert_exist($payload['photos'] ?? null);
            $payload['property_id'] = $property_id;
            $entity = AccommodationType::create($payload);
            $this->accommodation_types->save($entity);
            return $this->success($this->response_payload_builder->detail_payload($entity), 201);
        }, 'rest:accommodation-types:create');
    }
    /**
     * PUT full replace.
     *
     * @param WP_REST_Request $request Request.
     */
    public function replace_accommodation_type(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(function () use ($request): array {
            $property_id = $this->resolve_property_id($request);
            $property = $this->load_non_deleted_property($property_id);
            $accommodation_type = $this->load_accommodation_type_for_property($property_id, (int) $request->get_param('id'));
            $body = \AmeliaStay\Infrastructure\WP\Rest\AccommodationType\AccommodationTypeJsonBodyParser::body($request);
            $full = $this->payload_builder->build_full_replace_payload($body, $accommodation_type->to_array());
            \AmeliaStay\Infrastructure\WP\Rest\AccommodationType\AccommodationTypePhotoAttachmentValidator::assert_exist($full['photos'] ?? null);
            unset($full['property_id']);
            $accommodation_type->apply_update($full);
            $this->accommodation_types->save($accommodation_type);
            return $this->response_payload_builder->detail_payload($accommodation_type, array(), $this->response_payload_builder->priced_types($property, array($accommodation_type)));
        }, 'rest:accommodation-types:put');
    }
    /**
     * PATCH partial update.
     *
     * @param WP_REST_Request $request Request.
     */
    public function patch_accommodation_type(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(function () use ($request): array {
            $property_id = $this->resolve_property_id($request);
            $property = $this->load_non_deleted_property($property_id);
            $accommodation_type = $this->load_accommodation_type_for_property($property_id, (int) $request->get_param('id'));
            $body = \AmeliaStay\Infrastructure\WP\Rest\AccommodationType\AccommodationTypeJsonBodyParser::body($request);
            $patch = $this->payload_builder->build_patch_payload($body, $accommodation_type->to_array());
            if (\array_key_exists('photos', $patch)) {
                \AmeliaStay\Infrastructure\WP\Rest\AccommodationType\AccommodationTypePhotoAttachmentValidator::assert_exist($patch['photos']);
            }
            if (array() !== $patch) {
                $accommodation_type->apply_update($patch);
                $this->accommodation_types->save($accommodation_type);
            }
            return $this->response_payload_builder->detail_payload($accommodation_type, array(), $this->response_payload_builder->priced_types($property, array($accommodation_type)));
        }, 'rest:accommodation-types:patch');
    }
    /**
     * DELETE soft-delete.
     *
     * @param WP_REST_Request $request Request.
     */
    public function delete_accommodation_type(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(function () use ($request): WP_REST_Response {
            $property_id = $this->resolve_property_id($request);
            $this->load_non_deleted_property($property_id);
            $id = (int) $request->get_param('id');
            $this->load_accommodation_type_for_property($property_id, $id);
            if (null !== $this->deletion) {
                $this->deletion->delete($property_id, $id);
                return $this->success(null, 200);
            }
            $this->accommodation_types->soft_delete(new EntityId($property_id), new EntityId($id));
            return $this->success(null, 200);
        }, 'rest:accommodation-types:delete');
    }
    /**
     * PUT reorder.
     *
     * @param WP_REST_Request $request Request.
     */
    public function reorder_accommodation_types(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(function () use ($request): array {
            $property_id = $this->resolve_property_id($request);
            $this->load_non_deleted_property($property_id);
            $body = \AmeliaStay\Infrastructure\WP\Rest\AccommodationType\AccommodationTypeJsonBodyParser::body($request);
            if (!isset($body['ids']) || !\is_array($body['ids'])) {
                throw new AccommodationTypeException(\esc_html__('Request body must include an "ids" array.', 'amelia-stay'), 'ameliastay_accommodation_type_invalid_field', 422, array('field' => 'ids'));
            }
            $ids = array();
            foreach ($body['ids'] as $raw) {
                $ids[] = (int) $raw;
            }
            $this->accommodation_types->reorder(new EntityId($property_id), $ids);
            return array('ok' => \true);
        }, 'rest:accommodation-types:reorder');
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
     * Load accommodation type and ensure it belongs to the property.
     *
     * @param int $property_id  Property id from URL.
     * @param int $accommodation_type_id Accommodation type id.
     *
     * @return AccommodationType
     *
     * @throws AccommodationTypeException When missing or wrong property.
     */
    private function load_accommodation_type_for_property(int $property_id, int $accommodation_type_id): AccommodationType
    {
        $accommodation_type = $this->accommodation_types->find_by_id(new EntityId($property_id), new EntityId($accommodation_type_id));
        if (null === $accommodation_type) {
            throw new AccommodationTypeException(\esc_html__('Accommodation type not found.', 'amelia-stay'), 'ameliastay_accommodation_type_not_found', 404);
        }
        return $accommodation_type;
    }
    /**
     * Count units for a set of accommodation types.
     *
     * @param int                 $property_id          Property id.
     * @param AccommodationType[] $accommodation_types  Accommodation types.
     *
     * @return array<int, int>
     */
    private function unit_counts_for_collection(int $property_id, array $accommodation_types): array
    {
        if (null === $this->unit_counts || array() === $accommodation_types) {
            return array();
        }
        $ids = array();
        foreach ($accommodation_types as $accommodation_type) {
            $id = $accommodation_type->id();
            if (null !== $id) {
                $ids[] = $id;
            }
        }
        if (array() === $ids) {
            return array();
        }
        return $this->unit_counts->count_by_accommodation_type_ids(new EntityId($property_id), $ids, null);
    }
}
