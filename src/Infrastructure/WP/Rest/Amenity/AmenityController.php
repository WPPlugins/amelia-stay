<?php

/**
 * Admin amenity catalog and assignment REST endpoints.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\WP\Rest\Amenity;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Amenity\Entity\Amenity;
use AmeliaStay\Domain\Amenity\Repository\AmenityCategoryRepositoryInterface;
use AmeliaStay\Domain\Amenity\Repository\AmenityQueryFilter;
use AmeliaStay\Domain\Amenity\Repository\AmenityRepositoryInterface;
use AmeliaStay\Domain\Amenity\ValueObject\AmenityApplicability;
use AmeliaStay\Domain\Amenity\ValueObject\AmenityAssignments;
use AmeliaStay\Domain\AccommodationType\Repository\AccommodationTypeRepositoryInterface;
use AmeliaStay\Domain\Exception\AmenityException;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
use AmeliaStay\Infrastructure\Persistence\Amenity\WpdbAccommodationTypeAmenityLinks;
use AmeliaStay\Infrastructure\WP\Access\Capabilities;
use AmeliaStay\Infrastructure\WP\Rest\AbstractController;
use AmeliaStay\Infrastructure\WP\Rest\RouteDefinition;
use AmeliaStay\Infrastructure\WP\Support\SlugFromName;
use AmeliaStay\Infrastructure\WP\Translations\Pages\Property\AmenityLabels;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;
/**
 * Manages the portfolio catalog and property-scoped assignments.
 */
final class AmenityController extends AbstractController
{
    /**
     * @var AmenityRepositoryInterface
     * @readonly
     */
    private AmenityRepositoryInterface $amenities;
    /**
     * @var AmenityCategoryRepositoryInterface
     * @readonly
     */
    private AmenityCategoryRepositoryInterface $categories;
    /**
     * @var AccommodationTypeRepositoryInterface
     * @readonly
     */
    private AccommodationTypeRepositoryInterface $accommodation_types;
    /**
     * @var WpdbAccommodationTypeAmenityLinks
     * @readonly
     */
    private WpdbAccommodationTypeAmenityLinks $links;
    /**
     * @var AmenityCatalogQuery
     * @readonly
     */
    private \AmeliaStay\Infrastructure\WP\Rest\Amenity\AmenityCatalogQuery $catalog_query;
    /**
     * REST base.
     *
     * @var string
     */
    protected const REST_BASE = 'amenities';
    /**
     * Constructor.
     *
     * @param AmenityRepositoryInterface           $amenities           Amenity repository.
     * @param AmenityCategoryRepositoryInterface   $categories          Category repository.
     * @param AccommodationTypeRepositoryInterface $accommodation_types Accommodation type repository.
     * @param WpdbAccommodationTypeAmenityLinks    $links               Assignment persistence.
     * @param AmenityCatalogQuery                  $catalog_query       Localized catalog query.
     */
    public function __construct(AmenityRepositoryInterface $amenities, AmenityCategoryRepositoryInterface $categories, AccommodationTypeRepositoryInterface $accommodation_types, WpdbAccommodationTypeAmenityLinks $links, \AmeliaStay\Infrastructure\WP\Rest\Amenity\AmenityCatalogQuery $catalog_query)
    {
        $this->amenities = $amenities;
        $this->categories = $categories;
        $this->accommodation_types = $accommodation_types;
        $this->links = $links;
        $this->catalog_query = $catalog_query;
        parent::__construct();
    }
    /**
     * Register amenity routes.
     *
     * @param RouteDefinition $routes Route metadata and deferred callbacks.
     */
    public static function register_route_definitions(RouteDefinition $routes): void
    {
        $permission = function (WP_REST_Request $request) use ($routes) {
            return $routes->check_admin_permission(Capabilities::MANAGE_ACCOMMODATIONS, $request);
        };
        register_rest_route($routes->namespace, '/admin/amenity-categories', array(array('methods' => WP_REST_Server::READABLE, 'callback' => $routes->callback('list_categories'), 'permission_callback' => $permission)));
        register_rest_route($routes->namespace, '/admin/amenities', array(array('methods' => WP_REST_Server::READABLE, 'callback' => $routes->callback('list_amenities'), 'permission_callback' => $permission), array('methods' => WP_REST_Server::CREATABLE, 'callback' => $routes->callback('create_amenity'), 'permission_callback' => $permission)));
        register_rest_route($routes->namespace, '/admin/amenities/(?P<id>[\d]+)', array(array('methods' => WP_REST_Server::READABLE, 'callback' => $routes->callback('get_amenity'), 'permission_callback' => $permission), array('methods' => 'PATCH', 'callback' => $routes->callback('update_amenity'), 'permission_callback' => $permission), array('methods' => WP_REST_Server::DELETABLE, 'callback' => $routes->callback('delete_amenity'), 'permission_callback' => $permission)));
        register_rest_route($routes->namespace, '/admin/properties/(?P<property_id>[\d]+)/accommodation-types/(?P<id>[\d]+)/amenities', array(array('methods' => WP_REST_Server::READABLE, 'callback' => $routes->callback('get_assignments'), 'permission_callback' => $permission), array('methods' => 'PUT', 'callback' => $routes->callback('put_assignments'), 'permission_callback' => $permission)));
    }
    /** List predefined categories. */
    public function list_categories(): WP_REST_Response
    {
        return $this->execute_with_error_handling(function (): WP_REST_Response {
            $locale = \get_user_locale();
            $data = array_map(fn($category): array => $this->category_payload($category->to_array(), $locale), $this->categories->find_all());
            return $this->success($data);
        }, 'amenities');
    }
    /**
     * List amenity definitions.
     *
     * @param WP_REST_Request $request REST request.
     */
    public function list_amenities(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(function () use ($request): WP_REST_Response {
            [$filter, $page, $per_page] = $this->list_filter($request);
            $locale = \get_user_locale();
            $result = $this->catalog_query->find_page($filter, $locale);
            $items = $this->amenity_payloads($result['items']->all(), $filter->usage_property_id(), $locale, $result['usage_counts']);
            return $this->success(array('items' => $items, 'pagination' => array('page' => $page, 'per_page' => $per_page, 'total' => $result['total'])));
        }, 'amenities');
    }
    /**
     * Build a whitelisted list filter and pagination values.
     *
     * @param WP_REST_Request $request REST request.
     *
     * @return array{0: AmenityQueryFilter, 1: int, 2: int}
     */
    private function list_filter(WP_REST_Request $request): array
    {
        $page = max(1, $this->integer_param($request, 'page', 1));
        $per_page = min(100, max(1, $this->integer_param($request, 'per_page', 20)));
        $filter = new AmenityQueryFilter($per_page, ($page - 1) * $per_page, $this->optional_string_param($request, 'search'), $this->optional_integer_param($request, 'category_id'), $this->optional_boolean_param($request, 'is_system'), $this->order_by_param($request) . ' ' . $this->order_direction_param($request), $this->optional_integer_param($request, 'property_id'), $this->assignable_to_param($request));
        return array($filter, $page, $per_page);
    }
    /**
     * Read an integer request parameter with a default.
     *
     * @param WP_REST_Request $request REST request.
     * @param string          $key     Parameter key.
     * @param int             $default_value Default value.
     */
    private function integer_param(WP_REST_Request $request, string $key, int $default_value): int
    {
        $value = $request->get_param($key);
        return null === $value ? $default_value : (int) $value;
    }
    /**
     * Read an optional integer request parameter.
     *
     * @param WP_REST_Request $request REST request.
     * @param string          $key     Parameter key.
     */
    private function optional_integer_param(WP_REST_Request $request, string $key): ?int
    {
        $value = $request->get_param($key);
        return null === $value || '' === $value ? null : (int) $value;
    }
    /**
     * Read an optional string request parameter.
     *
     * @param WP_REST_Request $request REST request.
     * @param string          $key     Parameter key.
     */
    private function optional_string_param(WP_REST_Request $request, string $key): ?string
    {
        $value = $request->get_param($key);
        return is_string($value) ? $value : null;
    }
    /**
     * Read an optional boolean request parameter.
     *
     * @param WP_REST_Request $request REST request.
     * @param string          $key     Parameter key.
     */
    private function optional_boolean_param(WP_REST_Request $request, string $key): ?bool
    {
        $value = $request->get_param($key);
        return null === $value ? null : rest_sanitize_boolean($value);
    }
    /**
     * Read and validate an optional assignment target.
     *
     * @param WP_REST_Request $request REST request.
     * @throws AmenityException When the target is unsupported.
     */
    private function assignable_to_param(WP_REST_Request $request): ?string
    {
        $value = $this->optional_string_param($request, 'assignable_to');
        $allowed = array(AmenityApplicability::PROPERTY, AmenityApplicability::ACCOMMODATION_TYPE);
        if (null === $value || in_array($value, $allowed, \true)) {
            return $value;
        }
        throw new AmenityException(esc_html__('assignable_to must be property or accommodation_type.', 'amelia-stay'), 'ameliastay_amenity_invalid_field', 422, array('field' => 'assignable_to'));
    }
    /**
     * Resolve a whitelisted catalog order column.
     *
     * @param WP_REST_Request $request REST request.
     */
    private function order_by_param(WP_REST_Request $request): string
    {
        $value = $this->optional_string_param($request, 'order_by');
        return in_array($value, array('sort_order', 'name', 'category', 'usage'), \true) ? (string) $value : 'sort_order';
    }
    /**
     * Resolve an ascending or descending order direction.
     *
     * @param WP_REST_Request $request REST request.
     */
    private function order_direction_param(WP_REST_Request $request): string
    {
        return 'DESC' === strtoupper((string) $request->get_param('order')) ? 'DESC' : 'ASC';
    }
    /**
     * Translate a predefined system label by stable slug.
     *
     * @param string $slug     Stable system slug.
     * @param string $fallback Canonical English fallback.
     * @param string $locale   Administrator locale.
     */
    private function translated_system_name(string $slug, string $fallback, string $locale): string
    {
        return AmenityLabels::label($slug, $fallback, $locale);
    }
    /**
     * Localize a predefined category name while preserving custom text.
     *
     * @param array<string, mixed> $data   Category payload.
     * @param string               $locale Administrator locale.
     * @return array<string, mixed>
     */
    private function category_payload(array $data, string $locale): array
    {
        if (!empty($data['is_system'])) {
            $data['name'] = $this->translated_system_name((string) $data['slug'], (string) $data['name'], $locale);
        }
        return $data;
    }
    /**
     * Build an amenity payload with a localized system fallback name.
     *
     * @param Amenity $amenity Amenity entity.
     * @param string  $locale  Administrator locale.
     * @return array<string, mixed>
     */
    private function amenity_payload(Amenity $amenity, string $locale): array
    {
        $data = $amenity->to_array();
        if ($amenity->is_system()) {
            $data['name'] = $this->translated_system_name($amenity->slug(), $amenity->name(), $locale);
        }
        return $data;
    }
    /**
     * Build amenity payloads with optional property usage counts.
     *
     * @param Amenity[]       $amenities   Amenity page.
     * @param int|null        $property_id Optional usage-count property.
     * @param string          $locale      Administrator locale.
     *
     * @param array<int, int> $loaded_usage_counts Counts already loaded by the catalog query.
     * @return array<int, array<string, mixed>>
     */
    private function amenity_payloads(array $amenities, ?int $property_id, string $locale, array $loaded_usage_counts = array()): array
    {
        $usage_counts = null === $property_id ? array() : (array() !== $loaded_usage_counts ? $loaded_usage_counts : $this->amenities->usage_counts(array_map(static fn(Amenity $amenity): int => (int) $amenity->id(), $amenities), $property_id));
        return array_map(function (Amenity $amenity) use ($property_id, $locale, $usage_counts): array {
            $data = $this->amenity_payload($amenity, $locale);
            if (null !== $property_id) {
                $data['usage_count'] = $usage_counts[(int) $amenity->id()] ?? 0;
            }
            return $data;
        }, $amenities);
    }
    /**
     * Create a custom amenity.
     *
     * @param WP_REST_Request $request REST request.
     */
    public function create_amenity(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_custom_mutation(function () use ($request): WP_REST_Response {
            $body = \AmeliaStay\Infrastructure\WP\Rest\Amenity\AmenityRequestBody::read($request);
            $name = trim((string) ($body['name'] ?? ''));
            $category_id = (int) ($body['category_id'] ?? 0);
            $this->assert_predefined_category($category_id);
            $slug = SlugFromName::underscored($name, 'amenity');
            $item = Amenity::create_custom($category_id, $slug, $name, isset($body['icon_name']) ? (string) $body['icon_name'] : null);
            $this->amenities->save($item);
            return $this->success($item->to_array(), 201);
        });
    }
    /**
     * Get one amenity.
     *
     * @param WP_REST_Request $request REST request.
     */
    public function get_amenity(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(function () use ($request): WP_REST_Response {
            return $this->success($this->amenity_payload($this->require_amenity((int) $request['id']), \get_user_locale()));
        }, 'amenities');
    }
    /**
     * Update a custom amenity.
     *
     * @param WP_REST_Request $request REST request.
     */
    public function update_amenity(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_custom_mutation(function () use ($request): WP_REST_Response {
            $item = $this->require_amenity((int) $request['id']);
            $body = \AmeliaStay\Infrastructure\WP\Rest\Amenity\AmenityRequestBody::read($request);
            $category_id = (int) ($body['category_id'] ?? $item->category_id());
            $this->assert_predefined_category($category_id);
            $item->update_custom($category_id, (string) ($body['name'] ?? $item->name()), array_key_exists('icon_name', $body) ? (string) $body['icon_name'] : (string) ($item->to_array()['icon_name'] ?? ''));
            $this->amenities->save($item);
            return $this->success($item->to_array());
        });
    }
    /**
     * Delete an unused custom amenity.
     *
     * @param WP_REST_Request $request REST request.
     */
    public function delete_amenity(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_custom_mutation(function () use ($request): WP_REST_Response {
            $this->amenities->delete($this->require_amenity((int) $request['id']));
            return $this->success(null);
        });
    }
    /**
     * Execute a custom-amenity mutation.
     *
     * @param callable $callback Mutation callback.
     */
    private function execute_custom_mutation(callable $callback): WP_REST_Response
    {
        return $this->execute_with_error_handling($callback, 'amenities');
    }
    /**
     * Get ordered accommodation type assignments.
     *
     * @param WP_REST_Request $request REST request.
     */
    public function get_assignments(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(function () use ($request): WP_REST_Response {
            $property_id = (int) $request['property_id'];
            $id = (int) $request['id'];
            $this->assert_accommodation_type($property_id, $id);
            return $this->success($this->links->load_one($property_id, $id));
        }, 'amenities');
    }
    /**
     * Replace ordered accommodation type assignments.
     *
     * @param WP_REST_Request $request REST request.
     */
    public function put_assignments(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(function () use ($request): WP_REST_Response {
            $property_id = (int) $request['property_id'];
            $id = (int) $request['id'];
            $this->assert_accommodation_type($property_id, $id);
            $body = $request->get_json_params();
            if (!is_array($body)) {
                throw new AmenityException(esc_html__('Assignments must be an ordered array.', 'amelia-stay'), 'ameliastay_amenity_invalid_field', 422);
            }
            $items = array_key_exists('items', $body) ? $body['items'] : $body;
            if (!is_array($items)) {
                throw new AmenityException(esc_html__('Assignments must be an ordered array.', 'amelia-stay'), 'ameliastay_amenity_invalid_field', 422);
            }
            $this->links->transactional_replace($property_id, $id, new AmenityAssignments($items));
            return $this->success($this->links->load_one($property_id, $id));
        }, 'amenities');
    }
    /**
     * Require an existing amenity.
     *
     * @param int $id Amenity id.
     * @throws AmenityException When not found.
     */
    private function require_amenity(int $id): Amenity
    {
        $item = $this->amenities->find_by_id($id);
        if (null === $item) {
            throw new AmenityException(esc_html__('Amenity not found.', 'amelia-stay'), 'ameliastay_amenity_not_found', 404);
        }
        return $item;
    }
    /**
     * Require an existing predefined category.
     *
     * @param int $id Category id.
     * @throws AmenityException When not found.
     */
    private function assert_predefined_category(int $id): void
    {
        if (null === $this->categories->find_by_id($id)) {
            throw new AmenityException(esc_html__('Amenity category not found.', 'amelia-stay'), 'ameliastay_amenity_category_not_found', 422);
        }
    }
    /**
     * Require an accommodation type owned by the property.
     *
     * @param int $property_id Property id.
     * @param int $id Accommodation type id.
     * @throws AmenityException When not found in the property.
     */
    private function assert_accommodation_type(int $property_id, int $id): void
    {
        if (null === $this->accommodation_types->find_by_id(new EntityId($property_id), new EntityId($id))) {
            throw new AmenityException(esc_html__('Accommodation type not found.', 'amelia-stay'), 'ameliastay_accommodation_type_not_found', 404);
        }
    }
}
