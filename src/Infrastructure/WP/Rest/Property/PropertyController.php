<?php

/**
 * REST controller for property CRUD (admin).
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\WP\Rest\Property;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Property\Service\PropertyCreationService;
use AmeliaStay\Domain\Exception\PropertyException;
use AmeliaStay\Domain\Property\Entity\Property;
use AmeliaStay\Domain\Property\Repository\PropertyQueryFilter;
use AmeliaStay\Domain\Property\Repository\PropertyRepositoryInterface;
use AmeliaStay\Domain\Property\ValueObject\PropertyType;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
use AmeliaStay\Domain\Shared\ValueObject\LifecycleStatus;
use AmeliaStay\Infrastructure\Logger\ChannelLoggerInterface;
use AmeliaStay\Infrastructure\Persistence\Property\PropertyBookingReader;
use AmeliaStay\Infrastructure\WP\Access\Capabilities;
use AmeliaStay\Infrastructure\WP\Rest\AbstractController;
use AmeliaStay\Infrastructure\WP\Rest\RouteDefinition;
use AmeliaStay\Infrastructure\WP\Rest\Middleware\RateLimiter;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;
/**
 * Admin property endpoints under /admin/properties.
 */
final class PropertyController extends AbstractController
{
    /**
     * REST base segment.
     *
     * @var string
     */
    protected const REST_BASE = 'properties';
    /**
     * Property repository.
     *
     * @var PropertyRepositoryInterface
     */
    private PropertyRepositoryInterface $properties;
    /**
     * Payload builder for request validation and mapping.
     *
     * @var PropertyPayloadBuilder
     */
    private \AmeliaStay\Infrastructure\WP\Rest\Property\PropertyPayloadBuilder $payload_builder;
    /**
     * Creates a property together with its default booking policy.
     *
     * @var PropertyCreationService
     */
    private PropertyCreationService $creation;
    /**
     * Property-scoped booking metadata.
     *
     * @var PropertyBookingReader
     */
    private PropertyBookingReader $bookings;
    /**
     * Constructor.
     *
     * @param PropertyRepositoryInterface $properties   Repository.
     * @param PropertyCreationService     $creation     Property creation (with default booking policy).
     * @param PropertyBookingReader       $bookings     Booking existence reader.
     * @param PropertyPayloadBuilder|null $payload_builder Request and response mapper.
     * @param RateLimiter|null            $rate_limiter Optional rate limiter.
     * @param ChannelLoggerInterface|null $logger       Optional logger.
     */
    public function __construct(PropertyRepositoryInterface $properties, PropertyCreationService $creation, PropertyBookingReader $bookings, ?\AmeliaStay\Infrastructure\WP\Rest\Property\PropertyPayloadBuilder $payload_builder = null, ?RateLimiter $rate_limiter = null, ?ChannelLoggerInterface $logger = null)
    {
        parent::__construct($rate_limiter, $logger);
        $this->properties = $properties;
        $this->creation = $creation;
        $this->bookings = $bookings;
        $this->payload_builder = null !== $payload_builder ? $payload_builder : new \AmeliaStay\Infrastructure\WP\Rest\Property\PropertyPayloadBuilder();
    }
    /**
     * Register property routes.
     *
     * @param RouteDefinition $routes Route metadata and deferred callbacks.
     */
    public static function register_route_definitions(RouteDefinition $routes): void
    {
        $cap = Capabilities::MANAGE_PROPERTIES;
        $routes->register_admin_routes('', array(array('methods' => WP_REST_Server::READABLE, 'callback' => $routes->callback('list_properties'), 'permission_callback' => function (WP_REST_Request $request) use ($cap, $routes) {
            return $routes->check_admin_permission($cap, $request);
        }, 'args' => \array_merge(self::pagination_params_schema(), array('status' => array('description' => \__('Filter by status (active or inactive).', 'amelia-stay'), 'type' => 'string', 'enum' => array(LifecycleStatus::Active()->value, LifecycleStatus::Inactive()->value), 'required' => \false), 'type' => array('description' => \__('Filter by property type.', 'amelia-stay'), 'type' => 'string', 'enum' => PropertyType::allowed_strings(), 'required' => \false), 'country_code' => array('description' => \__('Filter by ISO country code.', 'amelia-stay'), 'type' => 'string', 'required' => \false, 'sanitize_callback' => static function ($v) {
            return \strtoupper(\trim((string) $v));
        })))), array('methods' => WP_REST_Server::CREATABLE, 'callback' => $routes->callback('create_property'), 'permission_callback' => function (WP_REST_Request $request) use ($cap, $routes) {
            return $routes->check_admin_permission($cap, $request);
        })), $cap);
        $id_args = array('id' => self::id_param_schema());
        $routes->register_admin_routes('/(?P<id>[\d]+)', array(array('methods' => WP_REST_Server::READABLE, 'callback' => $routes->callback('get_property'), 'permission_callback' => function (WP_REST_Request $request) use ($cap, $routes) {
            return $routes->check_admin_permission($cap, $request);
        }, 'args' => $id_args), array('methods' => 'PUT', 'callback' => $routes->callback('replace_property'), 'permission_callback' => function (WP_REST_Request $request) use ($cap, $routes) {
            return $routes->check_admin_permission($cap, $request);
        }, 'args' => $id_args), array('methods' => 'PATCH', 'callback' => $routes->callback('patch_property'), 'permission_callback' => function (WP_REST_Request $request) use ($cap, $routes) {
            return $routes->check_admin_permission($cap, $request);
        }, 'args' => $id_args), array('methods' => WP_REST_Server::DELETABLE, 'callback' => $routes->callback('delete_property'), 'permission_callback' => function (WP_REST_Request $request) use ($cap, $routes) {
            return $routes->check_admin_permission($cap, $request);
        }, 'args' => $id_args)), $cap);
    }
    /**
     * GET /admin/properties
     *
     * @param WP_REST_Request $request Request.
     */
    public function list_properties(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(function () use ($request): array {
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
            $type = $request->get_param('type');
            $type = \is_string($type) ? $type : null;
            $country = $request->get_param('country_code');
            $country = \is_string($country) && '' !== $country ? $country : null;
            $filter = new PropertyQueryFilter($status, $type, $country, $per_page, ($page - 1) * $per_page);
            $collection = $this->properties->find_all($filter);
            $data = array();
            foreach ($collection as $property) {
                $data[] = $this->payload_builder->response($property);
            }
            return $data;
        }, 'rest:properties:list');
    }
    /**
     * GET /admin/properties/{id}
     *
     * @param WP_REST_Request $request Request.
     */
    public function get_property(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(function () use ($request): array {
            $property = $this->load_non_deleted_property((int) $request->get_param('id'));
            return array_merge($this->payload_builder->response($property), array('has_bookings' => $this->bookings->has_bookings((int) $property->id())));
        }, 'rest:properties:get');
    }
    /**
     * POST /admin/properties
     *
     * @param WP_REST_Request $request Request.
     */
    public function create_property(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(function () use ($request): WP_REST_Response {
            $body = $request->get_json_params();
            if (!\is_array($body)) {
                $body = array();
            }
            $payload = $this->payload_builder->build_create_payload($body);
            $entity = $this->creation->create($payload);
            return $this->success($this->payload_builder->response($entity), 201);
        }, 'rest:properties:create');
    }
    /**
     * PUT /admin/properties/{id}
     *
     * @param WP_REST_Request $request Request.
     */
    public function replace_property(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(function () use ($request) {
            $property = $this->load_non_deleted_property((int) $request->get_param('id'));
            $body = $request->get_json_params();
            if (!\is_array($body)) {
                $body = array();
            }
            if (\array_key_exists('settings', $body) && !\is_array($body['settings'])) {
                return $this->error('ameliastay_property_invalid_field', \__('Settings must be an object.', 'amelia-stay'), 422, array(), array('field' => 'settings'));
            }
            $update = $this->payload_builder->build_full_replace_payload($body, $property->to_array());
            $property->apply_update($update);
            if (\array_key_exists('settings', $body) && \is_array($body['settings'])) {
                $this->merge_settings_payload($property, $body['settings']);
            }
            $this->properties->save($property);
            return $this->payload_builder->response($property);
        }, 'rest:properties:put');
    }
    /**
     * PATCH /admin/properties/{id}
     *
     * @param WP_REST_Request $request Request.
     */
    public function patch_property(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(function () use ($request) {
            $property = $this->load_non_deleted_property((int) $request->get_param('id'));
            $body = $request->get_json_params();
            if (!\is_array($body)) {
                $body = array();
            }
            if (\array_key_exists('settings', $body) && !\is_array($body['settings'])) {
                return $this->error('ameliastay_property_invalid_field', \__('Settings must be an object.', 'amelia-stay'), 422, array(), array('field' => 'settings'));
            }
            $patch = $this->payload_builder->build_patch_payload($body);
            if (array() !== $patch) {
                $property->apply_update($patch);
            }
            if (\array_key_exists('settings', $body) && \is_array($body['settings'])) {
                $this->merge_settings_payload($property, $body['settings']);
            }
            // After validation, so a field error is not hidden by a failed lookup; before save,
            // so a failed lookup still prevents persistence.
            $has_bookings = $this->bookings->has_bookings((int) $property->id());
            $this->properties->save($property);
            return array_merge($this->payload_builder->response($property), array('has_bookings' => $has_bookings));
        }, 'rest:properties:patch');
    }
    /**
     * DELETE /admin/properties/{id}
     *
     * @param WP_REST_Request $request Request.
     */
    public function delete_property(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(function () use ($request): WP_REST_Response {
            $id = (int) $request->get_param('id');
            $this->load_non_deleted_property($id);
            $this->properties->soft_delete(new EntityId($id));
            return $this->success(null, 200);
        }, 'rest:properties:delete');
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
            throw new PropertyException('Property not found.', 'ameliastay_property_not_found', 404);
        }
        return $property;
    }
    /**
     * Merge validated settings from request into the entity (preserves DB-only keys).
     *
     * @param Property             $property Entity being updated.
     * @param array<string, mixed> $settings Request settings object.
     *
     * @return void
     *
     * @throws PropertyException When settings are invalid.
     */
    private function merge_settings_payload(Property $property, array $settings): void
    {
        $property->merge_settings($this->payload_builder->validated_settings($settings));
    }
}
