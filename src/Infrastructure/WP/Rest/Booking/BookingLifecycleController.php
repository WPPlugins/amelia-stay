<?php

/**
 * Admin booking lifecycle mutations (AMST-41).
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Rest\Booking;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\WP\Rest\Booking\Support\CheckInGuestDocument;
use AmeliaStay\Application\Guest\Service\GuestIdDocumentService;
use AmeliaStay\Application\Booking\Service\BookingCancellationService;
use AmeliaStay\Application\Booking\Service\BookingAssignmentService;
use AmeliaStay\Application\Booking\Service\BookingModificationService;
use AmeliaStay\Application\Booking\Service\BookingNoShowService;
use AmeliaStay\Application\Booking\Service\BookingStatusTransitionService;
use AmeliaStay\Domain\Booking\Entity\Booking;
use AmeliaStay\Domain\Booking\Repository\BookingAuditLogRepositoryInterface;
use AmeliaStay\Domain\Booking\Repository\BookingRepositoryInterface;
use AmeliaStay\Domain\Exception\BookingException;
use AmeliaStay\Infrastructure\Logger\ChannelLoggerInterface;
use AmeliaStay\Infrastructure\WP\Error\DomainExceptionConverter;
use AmeliaStay\Infrastructure\WP\Access\Capabilities;
use AmeliaStay\Infrastructure\WP\Rest\AbstractController;
use AmeliaStay\Infrastructure\WP\Rest\RouteDefinition;
use AmeliaStay\Infrastructure\WP\Rest\CalendarChangeToken;
use AmeliaStay\Infrastructure\WP\Rest\Middleware\RateLimiter;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;
/**
 * Admin routes under `/admin/bookings/...` for modify, cancel, no-show, check-in/out, audit log.
 */
final class BookingLifecycleController extends AbstractController
{
    /**
     * REST base path.
     *
     * @var string
     */
    protected const REST_BASE = 'bookings';
    /**
     * Booking persistence.
     *
     * @var BookingRepositoryInterface
     */
    private BookingRepositoryInterface $bookings;
    /**
     * Date/accommodation modification service.
     *
     * @var BookingModificationService
     */
    private BookingModificationService $modify_svc;
    /**
     * Cancellation + refund math service.
     *
     * @var BookingCancellationService
     */
    private BookingCancellationService $cancel_svc;
    /**
     * No-show marking service.
     *
     * @var BookingNoShowService
     */
    private BookingNoShowService $no_show_svc;
    /**
     * Check-in / check-out transitions.
     *
     * @var BookingStatusTransitionService
     */
    private BookingStatusTransitionService $transition_svc;
    /**
     * Physical-room assignment workflow.
     *
     * @var BookingAssignmentService
     */
    private BookingAssignmentService $assignment_svc;
    /**
     * Audit log reader/writer.
     *
     * @var BookingAuditLogRepositoryInterface
     */
    private BookingAuditLogRepositoryInterface $audit_logs;
    /**
     * Assignment request validator.
     *
     * @var BookingAssignmentRequestHydrator
     */
    private \AmeliaStay\Infrastructure\WP\Rest\Booking\BookingAssignmentRequestHydrator $assignment_hydrator;
    /**
     * Optional guest registration at check-in.
     *
     * @var CheckInGuestDocument|null
     */
    private ?CheckInGuestDocument $registration = null;
    /**
     * Attach the guest registration service.
     *
     * @param GuestIdDocumentService $documents Document writes.
     */
    public function set_id_documents(GuestIdDocumentService $documents): void
    {
        $this->registration = new CheckInGuestDocument($this->bookings, $documents);
    }
    /**
     * Constructor.
     *
     * @param BookingRepositoryInterface         $bookings       Bookings.
     * @param BookingModificationService         $modify_svc    Modify flow.
     * @param BookingCancellationService         $cancel_svc    Cancel flow.
     * @param BookingNoShowService               $no_show_svc   No-show flow.
     * @param BookingStatusTransitionService     $transition_svc Check-in/out.
     * @param BookingAssignmentService           $assignment_svc Physical-room assignment.
     * @param BookingAuditLogRepositoryInterface $audit_logs    Audit trail.
     * @param RateLimiter|null                   $rate_limiter Optional limiter.
     * @param ChannelLoggerInterface|null        $logger        Optional logger.
     */
    public function __construct(BookingRepositoryInterface $bookings, BookingModificationService $modify_svc, BookingCancellationService $cancel_svc, BookingNoShowService $no_show_svc, BookingStatusTransitionService $transition_svc, BookingAssignmentService $assignment_svc, BookingAuditLogRepositoryInterface $audit_logs, ?RateLimiter $rate_limiter = null, ?ChannelLoggerInterface $logger = null)
    {
        parent::__construct($rate_limiter, $logger);
        $this->bookings = $bookings;
        $this->modify_svc = $modify_svc;
        $this->cancel_svc = $cancel_svc;
        $this->no_show_svc = $no_show_svc;
        $this->transition_svc = $transition_svc;
        $this->assignment_svc = $assignment_svc;
        $this->audit_logs = $audit_logs;
        $this->assignment_hydrator = new \AmeliaStay\Infrastructure\WP\Rest\Booking\BookingAssignmentRequestHydrator();
    }
    /**
     * {@inheritDoc}
     *
     * @param RouteDefinition $routes Route metadata and deferred callbacks.
     */
    public static function register_route_definitions(RouteDefinition $routes): void
    {
        $routes->register_admin_route('(?P<id>[\d]+)/modify', array('methods' => WP_REST_Server::EDITABLE, 'callback' => $routes->callback('modify_booking'), 'args' => array('id' => self::id_param_schema(), 'property_id' => self::property_id_param_schema(\true))), Capabilities::MANAGE_BOOKINGS);
        $routes->register_admin_route('(?P<id>[\d]+)/cancel', array('methods' => WP_REST_Server::CREATABLE, 'callback' => $routes->callback('cancel_booking'), 'args' => array('id' => self::id_param_schema(), 'property_id' => self::property_id_param_schema(\true))), Capabilities::MANAGE_BOOKINGS);
        $routes->register_admin_route('(?P<id>[\d]+)/no-show', array('methods' => WP_REST_Server::CREATABLE, 'callback' => $routes->callback('no_show'), 'args' => array('id' => self::id_param_schema(), 'property_id' => self::property_id_param_schema(\true))), Capabilities::MANAGE_BOOKINGS);
        $routes->register_admin_route('(?P<id>[\d]+)/check-in', array('methods' => WP_REST_Server::CREATABLE, 'callback' => $routes->callback('check_in'), 'args' => array('id' => self::id_param_schema(), 'property_id' => self::property_id_param_schema(\true), 'guest_id_document' => CheckInGuestDocument::schema(), 'confirm_warnings' => array('type' => 'boolean', 'default' => \false, 'sanitize_callback' => 'rest_sanitize_boolean'))), Capabilities::MANAGE_BOOKINGS);
        $routes->register_admin_route('(?P<id>[\d]+)/check-out', array('methods' => WP_REST_Server::CREATABLE, 'callback' => $routes->callback('check_out'), 'args' => array('id' => self::id_param_schema(), 'property_id' => self::property_id_param_schema(\true), 'confirm_warnings' => array('type' => 'boolean', 'default' => \false, 'sanitize_callback' => 'rest_sanitize_boolean'))), Capabilities::MANAGE_BOOKINGS);
        self::register_calendar_status_routes($routes);
        self::register_calendar_change_routes($routes);
        $routes->register_admin_route('(?P<id>[\d]+)/audit-log', array('methods' => WP_REST_Server::READABLE, 'callback' => $routes->callback('get_audit_log'), 'args' => array('id' => self::id_param_schema(), 'property_id' => self::property_id_param_schema(\true))), Capabilities::MANAGE_BOOKINGS);
    }
    /**
     * Register atomic calendar preview and commit endpoints.
     *
     * @param RouteDefinition $routes Route metadata and deferred callbacks.
     */
    private static function register_calendar_change_routes(RouteDefinition $routes): void
    {
        $args = array('id' => self::id_param_schema(), 'property_id' => self::property_id_param_schema(\true));
        $routes->register_admin_route('(?P<id>[\d]+)/calendar-change/preview', array('methods' => WP_REST_Server::CREATABLE, 'callback' => $routes->defer(static fn(self $controller, WP_REST_Request $request): WP_REST_Response => $controller->preview_calendar_change($request)), 'args' => $args), Capabilities::MANAGE_BOOKINGS);
        $routes->register_admin_route('(?P<id>[\d]+)/calendar-change/commit', array('methods' => WP_REST_Server::CREATABLE, 'callback' => $routes->defer(static fn(self $controller, WP_REST_Request $request): WP_REST_Response => $controller->commit_calendar_change($request)), 'args' => $args), Capabilities::MANAGE_BOOKINGS);
    }
    /**
     * Preview an atomic calendar booking change.
     *
     * @param WP_REST_Request $request REST request.
     */
    protected function preview_calendar_change(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(function () use ($request): WP_REST_Response {
            $property_id = $this->get_property_id($request);
            $target = $this->calendar_change_target($request);
            try {
                $preview = $this->modify_svc->preview_calendar_change((int) $request->get_param('id'), $property_id, $target['start_date'], (string) $target['end_date'], $target['accommodation_type_id'], $target['accommodation_id']);
            } catch (BookingException $exception) {
                if ($exception->get_http_status() >= 500) {
                    throw $exception;
                }
                return $this->invalid_calendar_preview($target, $exception);
            }
            $issues = array_map(static fn(array $warning): array => array('code' => $warning['code'], 'severity' => 'warning', 'message' => $warning['message']), $preview['warnings']);
            return $this->success(array('outcome' => $preview['outcome'], 'version_token' => CalendarChangeToken::issue('booking', (int) $request->get_param('id'), $target, $preview['version']), 'target' => $target, 'issues' => $issues, 'price_change' => $preview['price_change']));
        }, 'rest:booking:lifecycle');
    }
    /**
     * Return a non-persisting invalid preview contract.
     *
     * @param array<string,mixed> $target Requested target.
     * @param BookingException    $exception Validation failure.
     */
    private function invalid_calendar_preview(array $target, BookingException $exception): WP_REST_Response
    {
        return $this->success(array('outcome' => 'invalid', 'version_token' => null, 'target' => $target, 'issues' => array(array('code' => $exception->get_error_code(), 'severity' => 'critical', 'message' => DomainExceptionConverter::message($exception))), 'price_change' => null));
    }
    /**
     * Commit an atomic calendar booking change.
     *
     * @param WP_REST_Request $request REST request.
     */
    protected function commit_calendar_change(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(function () use ($request): WP_REST_Response {
            $params = $request->get_json_params();
            $target = $this->calendar_change_target($request);
            $id = (int) $request->get_param('id');
            $version = CalendarChangeToken::verify((string) ($params['version_token'] ?? ''), 'booking', $id, $target);
            if (null === $version) {
                throw new \AmeliaStay\Domain\Exception\BookingException(\esc_html__('Calendar preview expired or changed.', 'amelia-stay'), 'ameliastay_calendar_preview_expired', 409);
            }
            $result = $this->modify_svc->modify($id, $this->get_property_id($request), $target['start_date'], (string) $target['end_date'], $target['accommodation_type_id'], (int) \get_current_user_id(), $target['accommodation_id'], $version);
            $warnings = array_map(static fn(array $warning): array => array('code' => $warning['code'], 'severity' => 'warning', 'message' => DomainExceptionConverter::message_text($warning['message'])), $result['warnings']);
            return $this->success(array('event' => $this->serialize_booking_summary($result['booking']), 'warnings' => $warnings, 'conflicts' => array()));
        }, 'rest:booking:lifecycle');
    }
    /**
     * Read the normalized calendar target.
     *
     * @param WP_REST_Request $request REST request.
     *
     * @return array{accommodation_id:int|null,accommodation_type_id:int,start_date:string,end_date:string}
     * @throws BookingException When the accommodation type is missing or invalid.
     */
    private function calendar_change_target(WP_REST_Request $request): array
    {
        $params = $request->get_json_params();
        $target = is_array($params['target'] ?? null) ? $params['target'] : array();
        $type = $target['accommodation_type_id'] ?? null;
        if (!is_int($type) || $type < 1) {
            throw new BookingException(\esc_html__('accommodation_type_id must be a positive integer.', 'amelia-stay'), 'ameliastay_booking_invalid_field', 422, array('field' => 'target.accommodation_type_id'));
        }
        return array('accommodation_id' => null === ($target['accommodation_id'] ?? null) ? null : (int) $target['accommodation_id'], 'accommodation_type_id' => $type, 'start_date' => \sanitize_text_field((string) ($target['start_date'] ?? '')), 'end_date' => \sanitize_text_field((string) ($target['end_date'] ?? '')));
    }
    /**
     * Register tentative confirmation and physical-room assignment routes.
     *
     * @param RouteDefinition $routes Route metadata and deferred callbacks.
     */
    private static function register_calendar_status_routes(RouteDefinition $routes): void
    {
        $args = array('id' => self::id_param_schema(), 'property_id' => self::property_id_param_schema(\true));
        $routes->register_admin_route('(?P<id>[\d]+)/confirm', array('methods' => WP_REST_Server::CREATABLE, 'callback' => $routes->callback('confirm'), 'args' => $args), Capabilities::MANAGE_BOOKINGS);
        $routes->register_admin_route('(?P<id>[\d]+)/assignment', array('methods' => WP_REST_Server::EDITABLE, 'callback' => $routes->callback('assign_accommodation'), 'args' => $args), Capabilities::MANAGE_BOOKINGS);
    }
    /**
     * POST /admin/bookings/{id}/confirm — confirm a tentative hold.
     *
     * @param WP_REST_Request $request REST request.
     *
     * @return WP_REST_Response JSON response.
     */
    public function confirm(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(function () use ($request): WP_REST_Response {
            $property_id = $this->get_property_id($request);
            if ($property_id < 1) {
                return $this->missing_property_error();
            }
            $booking = $this->transition_svc->confirm((int) $request->get_param('id'), $property_id, (int) \get_current_user_id());
            return $this->success(array('booking' => $this->serialize_booking_summary($booking)));
        }, 'rest:booking:lifecycle');
    }
    /**
     * PATCH /admin/bookings/{id}/assignment — assign or unassign a physical room.
     *
     * @param WP_REST_Request $request REST request.
     *
     * @return WP_REST_Response JSON response.
     */
    public function assign_accommodation(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(function () use ($request): WP_REST_Response {
            $property_id = $this->get_property_id($request);
            if ($property_id < 1) {
                return $this->missing_property_error();
            }
            $assignment = $this->assignment_hydrator->hydrate($request->get_json_params());
            $result = $this->assignment_svc->assign($property_id, (int) $request->get_param('id'), $assignment['accommodation_id'], (int) \get_current_user_id(), $assignment['expected_version']);
            $warnings = \array_map(static fn(array $warning): array => array('code' => $warning['code'], 'message' => DomainExceptionConverter::message_text($warning['message'])), $result->warnings);
            return $this->success(array('booking' => $this->serialize_booking_summary($result->booking), 'warnings' => $warnings));
        }, 'rest:booking:lifecycle');
    }
    /**
     * PATCH /admin/bookings/{id}/modify — change dates and/or accommodation type.
     *
     * @param WP_REST_Request $request REST request.
     *
     * @return WP_REST_Response JSON response.
     */
    public function modify_booking(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(function () use ($request): WP_REST_Response {
            $id = (int) $request->get_param('id');
            $property_id = $this->get_property_id($request);
            if ($property_id < 1) {
                return $this->error('ameliastay_missing_property', \__('property_id is required.', 'amelia-stay'), 422);
            }
            $params = $request->get_json_params();
            $check_in = isset($params['check_in']) ? \sanitize_text_field((string) $params['check_in']) : null;
            $check_out = isset($params['check_out']) ? \sanitize_text_field((string) $params['check_out']) : null;
            $accommodation_type_id = isset($params['accommodation_type_id']) ? (int) $params['accommodation_type_id'] : null;
            if (null !== $accommodation_type_id && $accommodation_type_id < 1) {
                return $this->error('ameliastay_booking_invalid_field', \__('accommodation_type_id must be a positive integer.', 'amelia-stay'), 422, array(array('field' => 'accommodation_type_id')));
            }
            $actor = (int) \get_current_user_id();
            $out = $this->modify_svc->modify($id, $property_id, $check_in, $check_out, $accommodation_type_id, $actor);
            return $this->success(array('booking' => $this->serialize_booking_summary($out['booking']), 'diff' => array('old_total_cents' => $out['result']->old_total_cents, 'new_total_cents' => $out['result']->new_total_cents, 'diff_cents' => $out['result']->diff_cents)));
        }, 'rest:booking:lifecycle');
    }
    /**
     * POST /admin/bookings/{id}/cancel — cancel with optional fee waiver.
     *
     * Requires `expected_settlement` (the previewed amounts); a changed settlement returns 409 and commits nothing.
     *
     * @param WP_REST_Request $request REST request.
     *
     * @return WP_REST_Response JSON response.
     */
    public function cancel_booking(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(function () use ($request): WP_REST_Response {
            $id = (int) $request->get_param('id');
            $property_id = $this->get_property_id($request);
            if ($property_id < 1) {
                return $this->error('ameliastay_missing_property', \__('property_id is required.', 'amelia-stay'), 422);
            }
            $params = $request->get_json_params();
            $reason = isset($params['reason']) ? \sanitize_text_field((string) $params['reason']) : null;
            $waive_fee = self::waive_fee_from($params);
            $expected = \AmeliaStay\Infrastructure\WP\Rest\Booking\BookingSettlementRequestParser::expectation($params);
            $actor = (int) \get_current_user_id();
            $res = $this->cancel_svc->cancel($id, $property_id, $reason, $waive_fee, $actor, $expected);
            return $this->success(array('booking' => $this->serialize_booking_summary($res->booking), 'settlement' => $res->settlement->to_array(), 'fee' => ($nullsafeVariable1 = $res->fee) ? $nullsafeVariable1->to_array() : null));
        }, 'rest:booking:lifecycle');
    }
    /**
     * Strict boolean parsing of the optional waive_fee flag.
     *
     * Only true, 1, "1", "true", "yes" and "on" waive the fee; "false", "0" and unknown strings do not.
     *
     * @param mixed $params Decoded JSON body.
     */
    private static function waive_fee_from($params): bool
    {
        if (!\is_array($params) || !isset($params['waive_fee'])) {
            return \false;
        }
        return \true === \filter_var($params['waive_fee'], \FILTER_VALIDATE_BOOLEAN, \FILTER_NULL_ON_FAILURE);
    }
    /**
     * POST /admin/bookings/{id}/no-show — mark confirmed stay as no-show.
     *
     * Requires `expected_settlement` (the previewed amounts); a changed settlement returns 409 and commits nothing.
     *
     * @param WP_REST_Request $request REST request.
     *
     * @return WP_REST_Response JSON response.
     */
    public function no_show(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(function () use ($request): WP_REST_Response {
            $id = (int) $request->get_param('id');
            $property_id = $this->get_property_id($request);
            if ($property_id < 1) {
                return $this->error('ameliastay_missing_property', \__('property_id is required.', 'amelia-stay'), 422);
            }
            $params = $request->get_json_params();
            $waive_fee = self::waive_fee_from($params);
            $expected = \AmeliaStay\Infrastructure\WP\Rest\Booking\BookingSettlementRequestParser::expectation($params);
            $actor = (int) \get_current_user_id();
            $res = $this->no_show_svc->mark_no_show($id, $property_id, $actor, $waive_fee, $expected);
            return $this->success(array('booking' => $this->serialize_booking_summary($res->booking), 'settlement' => $res->settlement->to_array(), 'fee' => ($nullsafeVariable2 = $res->fee) ? $nullsafeVariable2->to_array() : null));
        }, 'rest:booking:lifecycle');
    }
    /**
     * POST /admin/bookings/{id}/check-in.
     *
     * @param WP_REST_Request $request REST request.
     *
     * @return WP_REST_Response JSON response.
     */
    public function check_in(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(function () use ($request): WP_REST_Response {
            $id = (int) $request->get_param('id');
            $property_id = $this->get_property_id($request);
            if ($property_id < 1) {
                return $this->error('ameliastay_missing_property', \__('property_id is required.', 'amelia-stay'), 422);
            }
            $actor = (int) \get_current_user_id();
            ($nullsafeVariable3 = $this->registration) ? $nullsafeVariable3->save($id, $property_id, $request->get_param('guest_id_document')) : null;
            $booking = $this->transition_svc->check_in($id, $property_id, $actor, (bool) $request->get_param('confirm_warnings'));
            return $this->success(array('booking' => $this->serialize_booking_summary($booking)));
        }, 'rest:booking:lifecycle');
    }
    /**
     * POST /admin/bookings/{id}/check-out.
     *
     * @param WP_REST_Request $request REST request.
     *
     * @return WP_REST_Response JSON response.
     */
    public function check_out(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(function () use ($request): WP_REST_Response {
            $id = (int) $request->get_param('id');
            $property_id = $this->get_property_id($request);
            if ($property_id < 1) {
                return $this->error('ameliastay_missing_property', \__('property_id is required.', 'amelia-stay'), 422);
            }
            $actor = (int) \get_current_user_id();
            $booking = $this->transition_svc->check_out($id, $property_id, $actor, (bool) $request->get_param('confirm_warnings'));
            return $this->success(array('booking' => $this->serialize_booking_summary($booking)));
        }, 'rest:booking:lifecycle');
    }
    /**
     * GET /admin/bookings/{id}/audit-log — append-only history for a booking.
     *
     * @param WP_REST_Request $request REST request.
     *
     * @return WP_REST_Response JSON response.
     */
    public function get_audit_log(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(function () use ($request): WP_REST_Response {
            $id = (int) $request->get_param('id');
            $property_id = $this->get_property_id($request);
            if ($property_id < 1) {
                return $this->error('ameliastay_missing_property', \__('property_id is required.', 'amelia-stay'), 422);
            }
            $booking = $this->bookings->find_by_id($id);
            if (null === $booking) {
                return $this->error('ameliastay_booking_not_found', \__('Booking not found.', 'amelia-stay'), 404);
            }
            if ($booking->property_id !== $property_id) {
                return $this->error('ameliastay_forbidden', \__('Booking does not belong to your property.', 'amelia-stay'), 403);
            }
            $rows = $this->audit_logs->find_by_booking($property_id, $id);
            return $this->success(array('items' => $rows));
        }, 'rest:booking:lifecycle');
    }
    /**
     * Shape a booking for REST summaries.
     *
     * @param Booking $booking Aggregate.
     *
     * @return array<string, mixed>
     */
    private function serialize_booking_summary(Booking $booking): array
    {
        return array('id' => $booking->id, 'booking_number' => $booking->booking_number, 'property_id' => $booking->property_id, 'accommodation_type_id' => $booking->accommodation_type_id, 'accommodation_id' => $booking->calendar->accommodation_id, 'status' => $booking->status->value(), 'hold_expires_at' => null !== $booking->calendar->hold_expires_at ? $booking->calendar->hold_expires_at->format('Y-m-d\TH:i:s\Z') : null, 'check_in' => $booking->stay->check_in->format('Y-m-d'), 'check_out' => $booking->stay->check_out->format('Y-m-d'), 'total_amount_cents' => $booking->financials->get_total_amount_cents(), 'tax_amount_cents' => $booking->financials->get_tax_amount_cents(), 'fee_amount_cents' => $booking->financials->get_fee_amount_cents(), 'extras_amount_cents' => $booking->financials->get_extras_amount_cents(), 'currency' => $booking->financials->get_currency(), 'cancelled_at' => null !== $booking->timestamps->cancelled_at ? $booking->timestamps->cancelled_at->format('Y-m-d\TH:i:s\Z') : null, 'version' => $booking->timestamps->updated_at->format('Y-m-d\TH:i:s\Z'));
    }
    /**
     * Standard missing-property response.
     */
    private function missing_property_error(): WP_REST_Response
    {
        return $this->error('ameliastay_missing_property', \__('property_id is required.', 'amelia-stay'), 422);
    }
}
