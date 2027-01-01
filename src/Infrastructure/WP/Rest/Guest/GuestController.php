<?php

/**
 * REST controller for guest CRUD and stats (admin).
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\WP\Rest\Guest;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Guest\Service\GuestIdDocumentService;
use AmeliaStay\Infrastructure\WP\Rest\Guest\Support\GuestIdDocumentResourceMapper;
use AmeliaStay\Application\Guest\Service\GuestQuickLookup;
use AmeliaStay\Domain\Exception\GuestException;
use AmeliaStay\Domain\Guest\Entity\Guest;
use AmeliaStay\Domain\Guest\ReadModel\GuestStats;
use AmeliaStay\Domain\Guest\Repository\GuestRepositoryInterface;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
use AmeliaStay\Infrastructure\Logger\ChannelLoggerInterface;
use AmeliaStay\Infrastructure\WP\Access\Capabilities;
use AmeliaStay\Infrastructure\WP\Rest\AbstractController;
use AmeliaStay\Infrastructure\WP\Rest\RouteDefinition;
use AmeliaStay\Infrastructure\WP\Rest\Guest\Support\GuestListRequestParser;
use AmeliaStay\Infrastructure\WP\Rest\Guest\Support\GuestPatchApplier;
use AmeliaStay\Infrastructure\WP\Rest\Guest\Support\GuestPayloadBuilder;
use AmeliaStay\Infrastructure\WP\Rest\Guest\Support\GuestControllerHelper;
use AmeliaStay\Infrastructure\WP\Rest\Guest\Support\GuestRestResourceMapper;
use AmeliaStay\Infrastructure\WP\Rest\Middleware\RateLimiter;
use AmeliaStay\Infrastructure\WP\Rest\RequestValidation;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;
/**
 * Admin guest endpoints under /admin/guests.
 */
final class GuestController extends AbstractController
{
    /**
     * @var GuestIdDocumentService|null
     */
    private ?GuestIdDocumentService $id_documents = null;
    /**
     * REST resource base path relative to namespace.
     *
     * @var string
     */
    protected const REST_BASE = 'guests';
    /**
     * Guest persistence.
     *
     * @var GuestRepositoryInterface
     */
    private GuestRepositoryInterface $guests;
    /**
     * Lightweight search for booking flows.
     *
     * @var GuestQuickLookup
     */
    private GuestQuickLookup $guest_quick_lookup;
    /**
     * JSON payload mapper.
     *
     * @var GuestPayloadBuilder
     */
    private GuestPayloadBuilder $payload_builder;
    /**
     * Applies PUT patches to entities.
     *
     * @var GuestPatchApplier
     */
    private GuestPatchApplier $patch_applier;
    /**
     * Constructor.
     *
     * @param GuestRepositoryInterface    $guests          Repository.
     * @param GuestPayloadBuilder|null    $payload_builder Payload helper.
     * @param GuestPatchApplier|null      $patch_applier   Patch applier.
     * @param RateLimiter|null            $rate_limiter    Rate limiter.
     * @param ChannelLoggerInterface|null $logger          Logger.
     * @param GuestIdDocumentService|null $id_documents Registration service.
     */
    public function __construct(GuestRepositoryInterface $guests, ?GuestPayloadBuilder $payload_builder = null, ?GuestPatchApplier $patch_applier = null, ?RateLimiter $rate_limiter = null, ?ChannelLoggerInterface $logger = null, ?GuestIdDocumentService $id_documents = null)
    {
        $this->id_documents = $id_documents;
        parent::__construct($rate_limiter, $logger);
        $this->guests = $guests;
        $this->guest_quick_lookup = new GuestQuickLookup($guests);
        $this->payload_builder = null !== $payload_builder ? $payload_builder : new GuestPayloadBuilder();
        $this->patch_applier = null !== $patch_applier ? $patch_applier : new GuestPatchApplier();
    }
    /**
     * Register routes.
     *
     * @param RouteDefinition $routes Route metadata and deferred callbacks.
     */
    public static function register_route_definitions(RouteDefinition $routes): void
    {
        $cap = Capabilities::MANAGE_GUESTS;
        $ns = $routes->namespace;
        $base = '/admin/guests';
        self::register_guest_collection_routes($routes, $ns, $base, $cap);
        \register_rest_route($ns, $base . '/search', array('methods' => WP_REST_Server::READABLE, 'callback' => $routes->callback('search_guests'), 'permission_callback' => function (WP_REST_Request $request) use ($routes) {
            return $routes->check_admin_permission(Capabilities::MANAGE_BOOKINGS, $request);
        }, 'args' => array('property_id' => self::property_id_param_schema(\false), 'q' => array('description' => \__('Search query (min 2 characters).', 'amelia-stay'), 'type' => 'string', 'required' => \true, 'minLength' => 2, 'sanitize_callback' => array(RequestValidation::class, 'text')))));
        $item_base = $base . '/(?P<id>[\d]+)';
        $id_args = array('id' => self::id_param_schema());
        self::register_guest_item_routes($routes, $ns, $item_base, $id_args, $cap);
        self::register_guest_bookings_route($routes, $ns, $item_base, $id_args, $cap);
        self::register_guest_stats_route($routes, $ns, $item_base, $id_args, $cap);
    }
    /**
     * List and create routes under /admin/guests.
     *
     * @param RouteDefinition $routes Route metadata and deferred callbacks.
     * @param string          $ns   REST namespace.
     * @param string          $base Route base.
     * @param string          $cap  Capability.
     */
    private static function register_guest_collection_routes(RouteDefinition $routes, string $ns, string $base, string $cap): void
    {
        \register_rest_route($ns, $base, array(array('methods' => WP_REST_Server::READABLE, 'callback' => $routes->callback('list_guests'), 'permission_callback' => function (WP_REST_Request $request) use ($cap, $routes) {
            return $routes->check_admin_permission($cap, $request);
        }, 'args' => \array_merge(self::pagination_params_schema(), self::guest_list_query_args())), array('methods' => WP_REST_Server::CREATABLE, 'callback' => $routes->callback('create_guest'), 'permission_callback' => function (WP_REST_Request $request) use ($cap, $routes) {
            return $routes->check_admin_permission($cap, $request);
        })));
        \register_rest_route($ns, $base . '/nationalities', array(array('methods' => WP_REST_Server::READABLE, 'callback' => $routes->callback('list_nationalities'), 'permission_callback' => function (WP_REST_Request $request) use ($cap, $routes) {
            return $routes->check_admin_permission($cap, $request);
        }, 'args' => array('property_id' => self::property_id_param_schema(\false)))));
    }
    /**
     * REST args schema for guest collection GET filters and sort.
     *
     * @return array<string, mixed>
     */
    private static function guest_list_query_args(): array
    {
        return array('property_id' => self::property_id_param_schema(\false), 'search' => array('description' => \__('Search name, email, or city (city when PII encryption is on).', 'amelia-stay'), 'type' => 'string', 'required' => \false, 'sanitize_callback' => array(RequestValidation::class, 'text')), 'residence_country_code' => array('description' => \__('Filter by ISO residence country code.', 'amelia-stay'), 'type' => 'string', 'required' => \false, 'sanitize_callback' => static function ($v) {
            return \strtoupper(\trim((string) $v));
        }), 'nationality_code' => array('description' => \__('Filter by ISO nationality country code.', 'amelia-stay'), 'type' => 'string', 'required' => \false, 'sanitize_callback' => static function ($v) {
            return \strtoupper(\trim((string) $v));
        }), 'is_repeat' => array('description' => \__('Filter repeat guests.', 'amelia-stay'), 'type' => 'boolean', 'required' => \false), 'check_in_from' => array('description' => \__('Filter guests by booking check-in lower bound.', 'amelia-stay'), 'type' => 'string', 'required' => \false, 'validate_callback' => array(RequestValidation::class, 'date')), 'check_in_to' => array('description' => \__('Filter guests by booking check-in upper bound.', 'amelia-stay'), 'type' => 'string', 'required' => \false, 'validate_callback' => array(RequestValidation::class, 'date')), 'check_out_from' => array('description' => \__('Filter guests by booking check-out lower bound.', 'amelia-stay'), 'type' => 'string', 'required' => \false, 'validate_callback' => array(RequestValidation::class, 'date')), 'check_out_to' => array('description' => \__('Filter guests by booking check-out upper bound.', 'amelia-stay'), 'type' => 'string', 'required' => \false, 'validate_callback' => array(RequestValidation::class, 'date')), 'order_by' => array('description' => \__('Sort field.', 'amelia-stay'), 'type' => 'string', 'enum' => array('created_at', 'last_name', 'email', 'total_stays', 'total_nights', 'total_revenue', 'first_stay_date', 'last_stay_date'), 'default' => 'created_at', 'required' => \false), 'order' => array('description' => \__('Sort direction.', 'amelia-stay'), 'type' => 'string', 'enum' => array('asc', 'desc'), 'default' => 'desc', 'required' => \false));
    }
    /**
     * CRUD routes for a single guest id.
     *
     * @param RouteDefinition      $routes Route metadata and deferred callbacks.
     * @param string               $ns        Namespace.
     * @param string               $item_base Item path pattern.
     * @param array<string, mixed> $id_args   Id schema.
     * @param string               $cap       Capability.
     */
    private static function register_guest_item_routes(RouteDefinition $routes, string $ns, string $item_base, array $id_args, string $cap): void
    {
        \register_rest_route($ns, $item_base, array(array('methods' => WP_REST_Server::READABLE, 'callback' => $routes->callback('get_guest'), 'permission_callback' => function (WP_REST_Request $request) use ($cap, $routes) {
            return $routes->check_admin_permission($cap, $request);
        }, 'args' => \array_merge($id_args, array('property_id' => self::property_id_param_schema(\false)))), array('methods' => 'PUT', 'callback' => $routes->callback('update_guest'), 'permission_callback' => function (WP_REST_Request $request) use ($cap, $routes) {
            return $routes->check_admin_permission($cap, $request);
        }, 'args' => $id_args), array('methods' => WP_REST_Server::DELETABLE, 'callback' => $routes->callback('delete_guest'), 'permission_callback' => function (WP_REST_Request $request) use ($cap, $routes) {
            return $routes->check_admin_permission($cap, $request);
        }, 'args' => $id_args)));
    }
    /**
     * Register GET /admin/guests/{id}/bookings.
     *
     * @param RouteDefinition      $routes Route metadata and deferred callbacks.
     * @param string               $ns        Namespace.
     * @param string               $item_base Item path pattern.
     * @param array<string, mixed> $id_args   Id schema.
     * @param string               $cap       Capability.
     */
    private static function register_guest_bookings_route(RouteDefinition $routes, string $ns, string $item_base, array $id_args, string $cap): void
    {
        \register_rest_route($ns, $item_base . '/bookings', array(array('methods' => WP_REST_Server::READABLE, 'callback' => $routes->callback('list_guest_bookings'), 'permission_callback' => function (WP_REST_Request $request) use ($cap, $routes) {
            return $routes->check_admin_permission($cap, $request);
        }, 'args' => \array_merge($id_args, self::pagination_params_schema()))));
    }
    /**
     * Register GET /admin/guests/{id}/stats.
     *
     * @param RouteDefinition      $routes Route metadata and deferred callbacks.
     * @param string               $ns        Namespace.
     * @param string               $item_base Item path pattern.
     * @param array<string, mixed> $id_args   Id schema.
     * @param string               $cap       Capability.
     */
    private static function register_guest_stats_route(RouteDefinition $routes, string $ns, string $item_base, array $id_args, string $cap): void
    {
        \register_rest_route($ns, $item_base . '/stats', array(array('methods' => WP_REST_Server::READABLE, 'callback' => $routes->callback('get_guest_stats'), 'permission_callback' => function (WP_REST_Request $request) use ($cap, $routes) {
            return $routes->check_admin_permission($cap, $request);
        }, 'args' => $id_args)));
    }
    /**
     * GET /admin/guests
     *
     * @param WP_REST_Request $request Request.
     */
    public function list_guests(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(function () use ($request): WP_REST_Response {
            $criteria = GuestListRequestParser::criteria_from_request($request);
            $result = $this->guests->search($criteria);
            $items = array();
            $guests = $result->guests->all();
            $documents = (($nullsafeVariable1 = $this->id_documents) ? $nullsafeVariable1->latest_for_guests(GuestControllerHelper::guest_ids($guests)) : null) ?? array();
            $stats = $this->guests->get_stats_for_guest_ids(GuestControllerHelper::guest_ids($guests), GuestControllerHelper::optional_positive_int($request->get_param('property_id')));
            foreach ($guests as $guest) {
                $row = GuestRestResourceMapper::guest_row($guest);
                $guest_id = (int) $guest->get_id();
                $row['id_document'] = GuestIdDocumentResourceMapper::masked($documents[$guest_id] ?? null);
                if (isset($stats[$guest_id])) {
                    $row['stats'] = $this->stats_to_resource($stats[$guest_id]);
                }
                $items[] = $row;
            }
            $total_pages = (int) \ceil($result->total / $result->per_page);
            return $this->success(array('guests' => $items, 'collects_guest_id_documents' => (($nullsafeVariable2 = $this->id_documents) ? $nullsafeVariable2->collected_by_any_property() : null) ?? \false, 'pagination' => array('total' => $result->total, 'page' => $result->page, 'per_page' => $result->per_page, 'total_pages' => $total_pages > 0 ? $total_pages : 1)));
        }, 'rest:guests:list');
    }
    /**
     * GET /admin/guests/search — lightweight guest lookup for booking UI.
     *
     * @param WP_REST_Request $request Request.
     */
    public function search_guests(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(function () use ($request): WP_REST_Response {
            $property_id = GuestControllerHelper::optional_positive_int($request->get_param('property_id'));
            $q = \trim((string) $request->get_param('q'));
            if (\strlen($q) < 2) {
                return $this->error('ameliastay_booking_validation_failed', \__('Search query must be at least 2 characters.', 'amelia-stay'), 422);
            }
            $items = $this->guest_quick_lookup->search_rows($q, $property_id);
            return $this->success($items);
        }, 'rest:guests:search');
    }
    /**
     * GET /admin/guests/nationalities
     *
     * @param WP_REST_Request $request Request.
     */
    public function list_nationalities(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(function () use ($request): WP_REST_Response {
            $property_id = GuestControllerHelper::optional_positive_int($request->get_param('property_id'));
            $nationalities = $this->guests->get_distinct_nationality_codes($property_id);
            return $this->success(array('nationalities' => $nationalities));
        }, 'rest:guests:nationalities');
    }
    /**
     * POST /admin/guests
     *
     * @param WP_REST_Request $request Request.
     */
    public function create_guest(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(function () use ($request): WP_REST_Response {
            $body = $request->get_json_params();
            $data = $this->payload_builder->build_create_data($body);
            $existing = $this->guests->find_by_email($data->email);
            if (null !== $existing) {
                throw GuestException::email_exists();
            }
            $guest = Guest::create($data);
            $wp = GuestControllerHelper::resolve_wp_user_for_email($data->email, null !== $data->extras ? $data->extras->wp_user_id : null);
            if (null !== $wp) {
                $guest = $guest->with_wp_user_id($wp);
            }
            $row = $this->save_guest($guest, $body);
            return $this->success($row, 201);
        }, 'rest:guests:create');
    }
    /**
     * GET /admin/guests/{id}
     *
     * @param WP_REST_Request $request Request.
     */
    public function get_guest(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(function () use ($request): WP_REST_Response {
            $guest_id = (int) $request->get_param('id');
            $guest = $this->load_guest($guest_id);
            $stats = $this->guests->get_stats(new EntityId($guest_id), GuestControllerHelper::optional_positive_int($request->get_param('property_id')));
            return $this->success(array('guest' => $this->single_row($guest), 'stats' => $this->stats_to_resource($stats)));
        }, 'rest:guests:get');
    }
    /**
     * PUT /admin/guests/{id}
     *
     * @param WP_REST_Request $request Request.
     */
    public function update_guest(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(function () use ($request): WP_REST_Response {
            $guest = $this->load_guest((int) $request->get_param('id'));
            $body = $request->get_json_params();
            $patch = $this->payload_builder->build_update_patch($body);
            if (\array_key_exists('email', $patch)) {
                $email_str = (string) $patch['email'];
                $other = $this->guests->find_by_email($email_str);
                if (null !== $other && (int) $other->get_id() !== (int) $guest->get_id()) {
                    throw GuestException::email_exists();
                }
            }
            $updated = $this->patch_applier->apply($guest, $patch);
            $row = $this->save_guest($updated, $body);
            return $this->success($row);
        }, 'rest:guests:update');
    }
    /**
     * DELETE /admin/guests/{id}
     *
     * @param WP_REST_Request $request Request.
     */
    public function delete_guest(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(function () use ($request): WP_REST_Response {
            $id = (int) $request->get_param('id');
            $this->load_guest($id);
            ($nullsafeVariable3 = $this->id_documents) ? $nullsafeVariable3->delete_all($id) : null;
            $this->guests->soft_delete(new EntityId($id));
            return $this->success(null, 204);
        }, 'rest:guests:delete');
    }
    /**
     * GET /admin/guests/{id}/bookings
     *
     * @param WP_REST_Request $request Request.
     */
    public function list_guest_bookings(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(function () use ($request): WP_REST_Response {
            $id = (int) $request->get_param('id');
            $this->load_guest($id);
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
            $page_result = $this->guests->get_booking_history(new EntityId($id), $page, $per_page);
            $rows = array();
            foreach ($page_result->items as $row) {
                $rows[] = array('id' => $row->id, 'property_id' => $row->property_id, 'property_name' => $row->display->property_name, 'property_timezone' => $row->display->property_timezone, 'accommodation_type_name' => $row->display->accommodation_type_name, 'booking_number' => $row->display->booking_number, 'check_in' => $row->check_in, 'check_out' => $row->check_out, 'total_amount_cents' => $row->total_amount_cents, 'display_amount_cents' => $row->display_amount_cents, 'display_amount_label' => $row->display_amount_label, 'payment_amount_cents' => $row->payment_amount_cents, 'refunded_amount_cents' => $row->refunded_amount_cents, 'retained_amount_cents' => $row->retained_amount_cents, 'settlement_reason' => $row->settlement_reason, 'payment_condition' => $row->payment_condition, 'currency' => $row->display->currency, 'status' => $row->status);
            }
            $total_pages = (int) \ceil($page_result->total / $page_result->per_page);
            return $this->success(array('bookings' => $rows, 'pagination' => array('total' => $page_result->total, 'page' => $page_result->page, 'per_page' => $page_result->per_page, 'total_pages' => $total_pages > 0 ? $total_pages : 1)));
        }, 'rest:guests:bookings');
    }
    /**
     * GET /admin/guests/{id}/stats
     *
     * @param WP_REST_Request $request Request.
     */
    public function get_guest_stats(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(function () use ($request): WP_REST_Response {
            $id = (int) $request->get_param('id');
            $this->load_guest($id);
            $stats = $this->guests->get_stats(new EntityId($id), GuestControllerHelper::optional_positive_int($request->get_param('property_id')));
            return $this->success($this->stats_to_resource($stats));
        }, 'rest:guests:stats');
    }
    /**
     * Load guest or throw not found.
     *
     * @param int $id Guest id.
     *
     * @return Guest
     *
     * @throws GuestException When guest is missing.
     */
    private function load_guest(int $id): Guest
    {
        $guest = $this->guests->find_by_id(new EntityId($id));
        if (null === $guest) {
            throw GuestException::not_found();
        }
        return $guest;
    }
    /**
     * Map stats read model to REST numbers and dates.
     *
     * @param GuestStats $stats Stats.
     *
     * @return array<string, mixed>
     */
    private function stats_to_resource(GuestStats $stats): array
    {
        return array('property_id' => $stats->property_id, 'total_stays' => $stats->total_stays, 'total_revenue' => null === $stats->total_revenue_cents ? null : \round($stats->total_revenue_cents / 100, 2), 'total_nights' => $stats->total_nights, 'is_repeat' => $stats->is_repeat, 'first_stay_date' => $stats->first_stay_date, 'last_stay_date' => $stats->last_stay_date, 'cancelled_bookings' => $stats->cancelled_bookings);
    }
    /**
     * Validate before the guest write. Missing input preserves unreadable numbers.
     *
     * @param Guest               $guest Guest to save.
     * @param array<string,mixed> $body JSON body.
     * @return array<string,mixed>
     */
    private function save_guest(Guest $guest, array $body): array
    {
        $data = GuestIdDocumentResourceMapper::input($body['id_document'] ?? null);
        $saved = $this->guests->save($guest);
        if (null !== $data) {
            ($nullsafeVariable4 = $this->id_documents) ? $nullsafeVariable4->replace_latest($saved, $data) : null;
        } elseif (array_key_exists('id_document', $body)) {
            ($nullsafeVariable5 = $this->id_documents) ? $nullsafeVariable5->delete_latest((int) $saved->get_id()) : null;
        }
        return $this->single_row($saved);
    }
    /**
     * Only the single-guest controller may include a plaintext number.
     *
     * @param Guest $guest Saved guest.
     * @return array<string,mixed>
     */
    private function single_row(Guest $guest): array
    {
        $row = GuestRestResourceMapper::guest_row($guest);
        $document = ($nullsafeVariable6 = $this->id_documents) ? $nullsafeVariable6->latest((int) $guest->get_id()) : null;
        $row['id_document'] = null === $document ? null : GuestIdDocumentResourceMapper::masked($document) + array('number' => $document->number);
        return $row;
    }
}
