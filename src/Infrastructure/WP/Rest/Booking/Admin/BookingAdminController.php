<?php

/**
 * Admin booking endpoints: list, detail, create, and price preview.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\WP\Rest\Booking\Admin;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Booking\Command\AdminBookingCommand;
use AmeliaStay\Application\Booking\Service\AdminBookingCreationService;
use AmeliaStay\Application\Booking\Service\CalendarBookingDetailsService;
use AmeliaStay\Application\Booking\Service\BookingEditService;
use AmeliaStay\Application\Booking\Service\RetainedStayPricingService;
use AmeliaStay\Domain\Availability\Service\AvailabilityEngineInterface;
use AmeliaStay\Domain\Booking\Entity\Booking;
use AmeliaStay\Domain\Booking\Repository\BookingRepositoryInterface;
use AmeliaStay\Domain\Booking\Repository\BookingSearchCriteria;
use AmeliaStay\Domain\Booking\Service\BookingEditPolicy;
use AmeliaStay\Domain\Property\Repository\PropertyRepositoryInterface;
use AmeliaStay\Domain\RatePlan\Repository\RatePlanRepositoryInterface;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
use AmeliaStay\Infrastructure\Logger\ChannelLoggerInterface;
use AmeliaStay\Infrastructure\WP\Error\DomainExceptionConverter;
use AmeliaStay\Infrastructure\WP\Access\Capabilities;
use AmeliaStay\Infrastructure\WP\Rest\AbstractController;
use AmeliaStay\Infrastructure\WP\Rest\AfterCommitRead;
use AmeliaStay\Infrastructure\WP\Rest\RouteDefinition;
use AmeliaStay\Infrastructure\WP\Rest\BookingEditToken;
use AmeliaStay\Infrastructure\WP\Rest\Booking\BookingChargeLineSnapshotMapper;
use AmeliaStay\Infrastructure\WP\Rest\Booking\Request\BookingRequestField;
use AmeliaStay\Infrastructure\WP\Rest\Booking\Request\BookingRequestFields;
use AmeliaStay\Infrastructure\WP\Rest\Middleware\RateLimiter;
use AmeliaStay\Infrastructure\WP\Rest\RequestValidation;
use InvalidArgumentException;
use Throwable;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;
/**
 * Admin endpoints under `/admin/bookings`.
 */
final class BookingAdminController extends AbstractController
{
    /**
     * REST base path.
     *
     * @var string
     */
    protected const REST_BASE = 'bookings';
    /**
     * Booking repository.
     *
     * @var BookingRepositoryInterface
     */
    private BookingRepositoryInterface $bookings;
    /**
     * Admin booking creation orchestrator.
     *
     * @var AdminBookingCreationService
     */
    private AdminBookingCreationService $admin_creation;
    /**
     * Availability engine (price preview).
     *
     * @var AvailabilityEngineInterface
     */
    private AvailabilityEngineInterface $availability;
    /**
     * Property lookup (base currency).
     *
     * @var PropertyRepositoryInterface
     */
    private PropertyRepositoryInterface $properties;
    /**
     * Rate plan lookup for booking detail labels.
     *
     * @var RatePlanRepositoryInterface
     */
    private RatePlanRepositoryInterface $rate_plans;
    /**
     * JSON → admin booking command.
     *
     * @var AdminBookingCommandHydrator
     */
    private \AmeliaStay\Infrastructure\WP\Rest\Booking\Admin\AdminBookingCommandHydrator $admin_booking_hydrator;
    /**
     * Price preview without persistence.
     *
     * @var AdminBookingPricePreviewRunner
     */
    private \AmeliaStay\Infrastructure\WP\Rest\Booking\Admin\AdminBookingPricePreviewRunner $admin_price_preview;
    /**
     * Booking drawer presentation policies.
     *
     * @var CalendarBookingDetailsService
     */
    private CalendarBookingDetailsService $calendar_details;
    /**
     * Booking edit application workflow.
     *
     * @var BookingEditService|null
     */
    private ?BookingEditService $edit_service;
    /**
     * Booking edit field policy.
     *
     * @var BookingEditPolicy
     */
    private BookingEditPolicy $edit_policy;
    /**
     * Booking edit request hydrator.
     *
     * @var BookingEditTargetHydrator
     */
    private \AmeliaStay\Infrastructure\WP\Rest\Booking\Admin\BookingEditTargetHydrator $edit_hydrator;
    /**
     * Constructor.
     *
     * @param BookingRepositoryInterface    $bookings        Booking persistence.
     * @param AdminBookingCreationService   $admin_creation  Manual booking flow.
     * @param AdminBookingPricingInputs     $pricing Pricing collaborators.
     * @param PropertyRepositoryInterface   $properties      Property scope.
     * @param RatePlanRepositoryInterface   $rate_plans      Rate plan lookup.
     * @param CalendarBookingDetailsService $calendar_details Drawer presentation policies.
     * @param RateLimiter|null              $rate_limiter    Rate limiter.
     * @param ChannelLoggerInterface|null   $logger          Logger.
     */
    public function __construct(BookingRepositoryInterface $bookings, AdminBookingCreationService $admin_creation, \AmeliaStay\Infrastructure\WP\Rest\Booking\Admin\AdminBookingPricingInputs $pricing, PropertyRepositoryInterface $properties, RatePlanRepositoryInterface $rate_plans, CalendarBookingDetailsService $calendar_details, ?RateLimiter $rate_limiter = null, ?ChannelLoggerInterface $logger = null)
    {
        parent::__construct($rate_limiter, $logger);
        $this->bookings = $bookings;
        $this->admin_creation = $admin_creation;
        $this->availability = $pricing->availability;
        $this->properties = $properties;
        $this->rate_plans = $rate_plans;
        $this->calendar_details = $calendar_details;
        $this->edit_service = null;
        $this->edit_policy = new BookingEditPolicy();
        $this->edit_hydrator = new \AmeliaStay\Infrastructure\WP\Rest\Booking\Admin\BookingEditTargetHydrator();
        $this->admin_booking_hydrator = new \AmeliaStay\Infrastructure\WP\Rest\Booking\Admin\AdminBookingCommandHydrator($this->properties);
        $this->admin_price_preview = new \AmeliaStay\Infrastructure\WP\Rest\Booking\Admin\AdminBookingPricePreviewRunner($this->availability, $pricing->preview, $this->properties, $this->admin_creation, function (string $code, string $message, int $status = 400, array $errors = array(), array $data = array()): WP_REST_Response {
            return $this->error($code, $message, $status, $errors, $data);
        });
    }
    /**
     * Attach the optional edit workflow after controller construction.
     *
     * @param BookingEditService $edit_service Booking edit workflow.
     */
    public function set_edit_service(BookingEditService $edit_service): void
    {
        $this->edit_service = $edit_service;
    }
    /**
     * {@inheritDoc}
     *
     * @param RouteDefinition $routes Route metadata and deferred callbacks.
     */
    public static function register_route_definitions(RouteDefinition $routes): void
    {
        $routes->register_admin_routes('', array(array('methods' => WP_REST_Server::READABLE, 'callback' => $routes->callback('list_bookings'), 'args' => self::list_args()), array('methods' => WP_REST_Server::CREATABLE, 'callback' => $routes->callback('create_booking'), 'args' => BookingRequestFields::args(BookingRequestField::ROUTE_STAFF))), Capabilities::MANAGE_BOOKINGS);
        $routes->register_admin_route('price-preview', array('methods' => WP_REST_Server::READABLE, 'callback' => $routes->callback('price_preview'), 'args' => \array_merge(self::price_preview_args(), BookingRequestFields::args(BookingRequestField::ROUTE_STAFF))), Capabilities::MANAGE_BOOKINGS);
        $routes->register_admin_routes('(?P<id>[\d]+)', array(array('methods' => WP_REST_Server::READABLE, 'callback' => $routes->callback('get_booking'), 'args' => self::booking_item_args()), array('methods' => WP_REST_Server::EDITABLE, 'callback' => $routes->callback('edit_booking'), 'args' => self::booking_item_args())), Capabilities::MANAGE_BOOKINGS);
        $routes->register_admin_route('(?P<id>[\d]+)/edit-preview', array('methods' => WP_REST_Server::CREATABLE, 'callback' => $routes->callback('edit_preview'), 'args' => self::booking_item_args()), Capabilities::MANAGE_BOOKINGS);
    }
    /**
     * POST /admin/bookings/{id}/edit-preview.
     *
     * @param WP_REST_Request $request REST request.
     */
    public function edit_preview(WP_REST_Request $request): WP_REST_Response
    {
        if (null === $this->edit_service) {
            return $this->error('ameliastay_internal_error', \__('Booking edit service is unavailable.', 'amelia-stay'), 500);
        }
        return $this->execute_with_error_handling(function () use ($request): WP_REST_Response {
            $this->edit_hydrator->refuse_unknown_fields($request);
            try {
                $target = $this->edit_hydrator->from_request($request);
                $preview = $this->edit_service->preview((int) $request->get_param('id'), $this->get_property_id($request), $target);
            } catch (InvalidArgumentException $exception) {
                return $this->error('ameliastay_booking_edit_invalid_payload', $exception->getMessage(), 422);
            } catch (\AmeliaStay\Domain\Exception\BookingException $exception) {
                if ($exception->get_http_status() >= 500) {
                    throw $exception;
                }
                return $this->success(array('outcome' => 'invalid', 'version_token' => null, 'target' => $target->to_array(), 'changed_fields' => array(), 'issues' => array(array('code' => $exception->get_error_code(), 'severity' => 'critical', 'message' => DomainExceptionConverter::message($exception))), 'price_change' => null, 'payment_impact' => null));
            }
            return $this->success($this->public_edit_preview($preview, $target, (int) $request->get_param('id'), $this->get_property_id($request)));
        }, 'booking');
    }
    /**
     * PATCH /admin/bookings/{id}.
     *
     * @param WP_REST_Request $request REST request.
     */
    public function edit_booking(WP_REST_Request $request): WP_REST_Response
    {
        if (null === $this->edit_service) {
            return $this->error('ameliastay_internal_error', \__('Booking edit service is unavailable.', 'amelia-stay'), 500);
        }
        return $this->execute_with_error_handling(function () use ($request): WP_REST_Response {
            $this->edit_hydrator->refuse_unknown_fields($request);
            try {
                $target = $this->edit_hydrator->from_request($request);
            } catch (InvalidArgumentException $exception) {
                return $this->error('ameliastay_booking_edit_invalid_payload', $exception->getMessage(), 422);
            }
            $params = $request->get_json_params();
            $id = (int) $request->get_param('id');
            $property_id = $this->get_property_id($request);
            $claims = BookingEditToken::verify((string) ($params['version_token'] ?? ''), $id, $property_id, $target);
            if (null === $claims) {
                return $this->error('ameliastay_booking_edit_preview_expired', \__('Booking edit preview expired or changed.', 'amelia-stay'), 409);
            }
            $result = $this->edit_service->commit($id, $property_id, $target, $claims['booking_version'], $claims['preview_fingerprint'], (int) \get_current_user_id());
            return $this->success(array('booking' => $this->format_committed_booking($result['booking']), 'warnings' => $this->translate_messages($result['warnings'])));
        }, 'booking');
    }
    /**
     * GET /admin/bookings — paginated list of bookings.
     *
     * @param WP_REST_Request $request REST request.
     *
     * @return WP_REST_Response JSON response.
     */
    public function list_bookings(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(function () use ($request) {
            $property_id = $this->get_property_id($request);
            if (0 === $property_id) {
                return $this->error('ameliastay_missing_property', \__('property_id is required.', 'amelia-stay'), 422);
            }
            $criteria = new BookingSearchCriteria($property_id, $request->get_param('guest_id') ? (int) $request->get_param('guest_id') : null, is_string($request->get_param('status')) ? \sanitize_text_field($request->get_param('status')) : null, $request->get_param('check_in_from') ? \sanitize_text_field((string) $request->get_param('check_in_from')) : null, $request->get_param('check_in_to') ? \sanitize_text_field((string) $request->get_param('check_in_to')) : null, (int) ($request->get_param('page') ?? 1), (int) ($request->get_param('per_page') ?? 20), \sanitize_text_field((string) ($request->get_param('order_by') ?? 'created_at')), \sanitize_text_field((string) ($request->get_param('order_dir') ?? 'desc')));
            $property = $this->properties->find_by_id(new EntityId($property_id));
            if (null === $property) {
                return $this->error('ameliastay_property_not_found', __('Property not found.', 'amelia-stay'), 404);
            }
            $filters = $request->get_params();
            $filters['date_from'] = $filters['date_from'] ?? $criteria->check_in_from ?? '';
            $filters['date_to'] = $filters['date_to'] ?? $criteria->check_in_to ?? '';
            try {
                $criteria->list = new \AmeliaStay\Domain\Booking\ReadModel\BookingListCriteria($property_id, $filters, (string) $property->to_api_array()['timezone']);
            } catch (InvalidArgumentException $exception) {
                return $this->error('ameliastay_booking_list_invalid', __('Check the selected dates and filters.', 'amelia-stay'), 422);
            }
            $result = $this->bookings->search($criteria);
            $items = array();
            foreach ($result->items as $booking) {
                $items[] = array_merge($this->format_booking($booking), $result->rows[$booking->id] ?? array());
            }
            return array('items' => $items, 'total' => $result->total, 'page' => $result->page, 'per_page' => $result->per_page, 'view_counts' => $result->view_counts, 'facet_counts' => $result->facet_counts);
        }, 'booking');
    }
    /**
     * GET /admin/bookings/{id} — single booking detail.
     *
     * @param WP_REST_Request $request REST request.
     *
     * @return WP_REST_Response JSON response.
     */
    public function get_booking(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(function () use ($request) {
            $id = (int) $request->get_param('id');
            $property_id = $this->get_property_id($request);
            if (0 === $property_id) {
                return $this->error('ameliastay_missing_property', \__('property_id is required.', 'amelia-stay'), 422);
            }
            $booking = $this->bookings->find_by_id($id);
            if (null === $booking) {
                return $this->error('ameliastay_booking_not_found', \__('Booking not found.', 'amelia-stay'), 404);
            }
            if ($booking->property_id !== $property_id) {
                return $this->error('ameliastay_forbidden', \__('Booking does not belong to your property.', 'amelia-stay'), 403);
            }
            return $this->format_booking($booking, \true);
        }, 'booking');
    }
    /**
     * POST /admin/bookings — create a manual staff booking.
     *
     * @param WP_REST_Request $request REST request.
     *
     * @return WP_REST_Response JSON response.
     */
    public function create_booking(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(function () use ($request) {
            BookingRequestFields::read($request, BookingRequestField::ROUTE_STAFF, \AmeliaStay\Infrastructure\WP\Rest\Booking\Admin\AdminBookingCommandHydrator::FIELDS);
            try {
                $cmd = $this->hydrate_admin_booking_command($request);
            } catch (InvalidArgumentException $exception) {
                return $this->error('ameliastay_booking_validation_failed', $exception->getMessage(), 422);
            }
            $booking = $this->admin_creation->create($cmd, (int) \get_current_user_id());
            return array('booking_id' => $booking->id, 'booking_number' => $booking->booking_number, 'status' => $booking->status->value(), 'accommodation_id' => $booking->calendar->accommodation_id, 'hold_expires_at' => null !== $booking->calendar->hold_expires_at ? $booking->calendar->hold_expires_at->format('Y-m-d\TH:i:s\Z') : null, 'warnings' => $this->admin_creation->assignment_warnings($booking));
        }, 'booking');
    }
    /**
     * GET /admin/bookings/price-preview — quote totals without persisting.
     *
     * @param WP_REST_Request $request REST request.
     *
     * @return WP_REST_Response JSON response.
     */
    public function price_preview(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(function () use ($request) {
            // The same check as the booking creation, so a preview never prices less than it was asked for.
            BookingRequestFields::read($request, BookingRequestField::ROUTE_STAFF, \array_keys(self::price_preview_args()));
            $property_id = $this->get_property_id($request);
            return $this->admin_price_preview->run($property_id, $request);
        }, 'booking');
    }
    /**
     * REST args for price preview.
     *
     * @return array<string, mixed>
     */
    private static function price_preview_args(): array
    {
        return array('property_id' => self::property_id_param_schema(\true), 'accommodation_type_id' => array('description' => \__('Accommodation type ID.', 'amelia-stay'), 'type' => 'integer', 'minimum' => 1, 'required' => \true, 'sanitize_callback' => 'absint', 'validate_callback' => array(RequestValidation::class, 'positive_int')), 'accommodation_id' => array('description' => \__('Optional physical accommodation ID.', 'amelia-stay'), 'type' => 'integer', 'minimum' => 1, 'required' => \false, 'sanitize_callback' => 'absint', 'validate_callback' => array(RequestValidation::class, 'positive_int')), 'check_in' => array('description' => \__('Arrival date (Y-m-d).', 'amelia-stay'), 'type' => 'string', 'required' => \true, 'validate_callback' => array(RequestValidation::class, 'date')), 'check_out' => array('description' => \__('Departure date (Y-m-d).', 'amelia-stay'), 'type' => 'string', 'required' => \true, 'validate_callback' => array(RequestValidation::class, 'date')), 'adults' => array('description' => \__('Adults.', 'amelia-stay'), 'type' => 'integer', 'default' => 1, 'minimum' => 1, 'sanitize_callback' => 'absint'), 'children' => array('description' => \__('Children.', 'amelia-stay'), 'type' => 'integer', 'default' => 0, 'minimum' => 0, 'sanitize_callback' => 'absint'), 'rate_plan_id' => array('description' => \__('Rate plan ID.', 'amelia-stay'), 'type' => 'integer', 'minimum' => 1, 'required' => \false, 'sanitize_callback' => 'absint'), 'nightly_rate_override_cents' => array('description' => \__('Flat nightly amount in minor units.', 'amelia-stay'), 'type' => 'integer', 'minimum' => 1, 'required' => \false, 'sanitize_callback' => 'absint'));
    }
    /**
     * Parse JSON body into an admin booking command.
     *
     * @param WP_REST_Request $request Request.
     *
     * @return AdminBookingCommand
     *
     * @throws InvalidArgumentException When payload is invalid.
     */
    private function hydrate_admin_booking_command(WP_REST_Request $request): AdminBookingCommand
    {
        return $this->admin_booking_hydrator->from_request($request);
    }
    /**
     * Response booking for an edit that is already committed.
     *
     * A failed details read (conflicts, payment summary) must not answer "save failed" for a
     * saved edit; the drawer reloads the details itself after every save.
     *
     * @param Booking $booking Committed booking.
     *
     * @return array<string, mixed>
     */
    private function format_committed_booking(Booking $booking): array
    {
        return AfterCommitRead::or_fallback(fn(): array => $this->format_booking($booking, \true), fn(): array => $this->format_booking($booking), fn(Throwable $exception) => $this->log_unexpected_exception($exception, 'booking'));
    }
    /**
     * Serialize a Booking entity for the admin API response.
     *
     * @param Booking $booking       Booking entity.
     * @param bool    $include_items Whether to include per-night items.
     *
     * @return array<string, mixed>
     */
    private function format_booking(Booking $booking, bool $include_items = \false): array
    {
        $data = array('id' => $booking->id, 'booking_number' => $booking->booking_number, 'property_id' => $booking->property_id, 'accommodation_type_id' => $booking->accommodation_type_id, 'accommodation_id' => $booking->calendar->accommodation_id, 'guest_id' => $booking->guest_id, 'rate_plan_id' => $booking->rate_plan_id, 'check_in' => $booking->stay->check_in->format('Y-m-d'), 'check_out' => $booking->stay->check_out->format('Y-m-d'), 'adults' => $booking->stay->adults, 'children' => $booking->stay->children, 'status' => $booking->status->value(), 'hold_expires_at' => null !== $booking->calendar->hold_expires_at ? $booking->calendar->hold_expires_at->format('Y-m-d\TH:i:s\Z') : null, 'cancellation_reason' => $booking->calendar->cancellation_reason, 'source' => $booking->source->value(), 'total_amount_cents' => $booking->financials->get_total_amount_cents(), 'tax_amount_cents' => $booking->financials->get_tax_amount_cents(), 'fee_amount_cents' => $booking->financials->get_fee_amount_cents(), 'extras_amount_cents' => $booking->financials->get_extras_amount_cents(), 'deposit_amount_cents' => $booking->financials->get_deposit_amount_cents(), 'currency' => $booking->financials->get_currency(), 'special_requests' => $booking->notes->special_requests(), 'admin_notes' => $booking->notes->admin_notes(), 'charge_lines' => BookingChargeLineSnapshotMapper::from_json($booking->snapshots->charge), 'confirmed_at' => null !== $booking->timestamps->confirmed_at ? $booking->timestamps->confirmed_at->format('Y-m-d\TH:i:s\Z') : null, 'cancelled_at' => null !== $booking->timestamps->cancelled_at ? $booking->timestamps->cancelled_at->format('Y-m-d\TH:i:s\Z') : null, 'created_at' => $booking->timestamps->created_at->format('Y-m-d\TH:i:s\Z'), 'updated_at' => $booking->timestamps->updated_at->format('Y-m-d\TH:i:s\Z'));
        if ($include_items) {
            $data = array_merge($data, $this->calendar_details->for_booking($booking));
            // Recording the refund is a finance action; the refund-due warning itself stays visible to booking staff.
            $data['can_record_refund'] = $data['can_record_refund'] && \current_user_can(Capabilities::MANAGE_FINANCE);
            $data['can_adjust_balance'] = $data['can_adjust_balance'] && \current_user_can(Capabilities::MANAGE_FINANCE);
            $data['edit_policy'] = $this->edit_policy->for_booking($booking);
            $data['rate_plan_name'] = $this->rate_plan_name($booking);
            $items = array();
            foreach ($booking->items as $item) {
                $items[] = array('stay_date' => $item->stay_date->format('Y-m-d'), 'rate_amount_cents' => $item->rate_amount_cents, 'rate_plan_id' => $item->rate_plan_id);
            }
            $data['items'] = $items;
        }
        return array_merge($data, RetainedStayPricingService::stored_discount_fields($booking));
    }
    /**
     * Return booking item route arguments.
     *
     * @return array<string,mixed>
     */
    private static function booking_item_args(): array
    {
        return array('id' => self::id_param_schema(), 'property_id' => self::property_id_param_schema(\true));
    }
    /**
     * Strip application-only objects and add the signed review token.
     *
     * @param array<string,mixed>                                   $preview     Preview output.
     * @param \AmeliaStay\Application\Booking\DTO\BookingEditTarget $target      Normalized target.
     * @param int                                                   $id          Booking identifier.
     * @param int                                                   $property_id Property identifier.
     *
     * @return array<string,mixed>
     */
    private function public_edit_preview(array $preview, \AmeliaStay\Application\Booking\DTO\BookingEditTarget $target, int $id, int $property_id): array
    {
        return array('outcome' => $preview['outcome'], 'version_token' => BookingEditToken::issue($id, $property_id, $target, (string) $preview['booking_version'], (string) $preview['fingerprint']), 'target' => $target->to_array(), 'changed_fields' => $preview['changed_fields'], 'issues' => $this->translate_messages($preview['issues']), 'price_change' => $preview['price_change'], 'payment_impact' => $preview['payment_impact']);
    }
    /**
     * Localize application warning and issue messages for REST output.
     *
     * @param array<int, array<string, mixed>> $items Application messages.
     * @return array<int, array<string, mixed>>
     */
    private function translate_messages(array $items): array
    {
        return \array_map(static function (array $item): array {
            if (isset($item['message'])) {
                $item['message'] = DomainExceptionConverter::message_text((string) $item['message']);
            }
            return $item;
        }, $items);
    }
    /**
     * Resolve the saved booking's rate plan name within its property.
     *
     * @param Booking $booking Booking entity.
     *
     * @return string|null
     */
    private function rate_plan_name(Booking $booking): ?string
    {
        if (null === $booking->rate_plan_id) {
            return null;
        }
        $rate_plan = $this->rate_plans->find_by_id(new EntityId($booking->rate_plan_id));
        if (null === $rate_plan || $rate_plan->get_property_id() !== $booking->property_id) {
            return null;
        }
        return $rate_plan->get_name();
    }
    /**
     * Argument schema for the list endpoint.
     *
     * @return array<string, mixed>
     */
    private static function list_args(): array
    {
        return \array_merge(array('property_id' => self::property_id_param_schema(\true), 'guest_id' => array('description' => \__('Filter by guest ID.', 'amelia-stay'), 'type' => 'integer', 'minimum' => 1, 'sanitize_callback' => 'absint', 'validate_callback' => array(RequestValidation::class, 'positive_int')), 'status' => array('description' => \__('Filter by booking status.', 'amelia-stay'), 'type' => 'string', 'enum' => array('pending', 'tentative', 'confirmed', 'checked_in', 'checked_out', 'cancelled', 'no_show')), 'check_in_from' => array('description' => \__('Earliest check_in date (inclusive, Y-m-d).', 'amelia-stay'), 'type' => 'string', 'validate_callback' => array(RequestValidation::class, 'date')), 'check_in_to' => array('description' => \__('Latest check_in date (inclusive, Y-m-d).', 'amelia-stay'), 'type' => 'string', 'validate_callback' => array(RequestValidation::class, 'date')), 'order_by' => array('description' => \__('Order column.', 'amelia-stay'), 'type' => 'string', 'default' => 'created_at', 'enum' => array('created_at', 'check_in', 'booking_number', 'status', 'total_amount_cents')), 'order_dir' => array('description' => \__('Order direction.', 'amelia-stay'), 'type' => 'string', 'default' => 'desc', 'enum' => array('asc', 'desc'))), self::pagination_params_schema(), \AmeliaStay\Infrastructure\WP\Rest\Booking\Admin\BookingListRequest::args());
    }
}
