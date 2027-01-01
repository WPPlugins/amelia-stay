<?php

/**
 * Admin read endpoints for manual room assignment.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Rest\Booking;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Booking\ReadModel\UnassignedBookingCriteria;
use AmeliaStay\Domain\Booking\Repository\BookingRepositoryInterface;
use AmeliaStay\Domain\Booking\Service\BookingAssignmentPolicy;
use AmeliaStay\Domain\Booking\Service\RoomAssignmentRanker;
use AmeliaStay\Infrastructure\Persistence\Booking\BookingAssignmentReadQuery;
use AmeliaStay\Infrastructure\WP\Access\Capabilities;
use AmeliaStay\Infrastructure\WP\Error\DomainExceptionConverter;
use AmeliaStay\Infrastructure\WP\Rest\AbstractController;
use AmeliaStay\Infrastructure\WP\Rest\RouteDefinition;
use AmeliaStay\Infrastructure\WP\Rest\RequestValidation;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;
/**
 * Exposes the complete unassigned queue and room eligibility options.
 */
final class BookingAssignmentReadController extends AbstractController
{
    /**
     * @var BookingRepositoryInterface
     */
    private BookingRepositoryInterface $bookings;
    /**
     * @var BookingAssignmentReadQuery
     */
    private BookingAssignmentReadQuery $query;
    /**
     * @var BookingAssignmentPolicy
     */
    private BookingAssignmentPolicy $policy;
    /**
     * REST base path.
     *
     * @var string
     */
    protected const REST_BASE = 'bookings';
    /**
     * Constructor.
     *
     * @param BookingRepositoryInterface $bookings Booking persistence.
     * @param BookingAssignmentReadQuery $query    Assignment read models.
     * @param BookingAssignmentPolicy    $policy   Shared assignment rules.
     */
    public function __construct(BookingRepositoryInterface $bookings, BookingAssignmentReadQuery $query, BookingAssignmentPolicy $policy)
    {
        $this->bookings = $bookings;
        $this->query = $query;
        $this->policy = $policy;
        parent::__construct();
    }
    /**
     * Register assignment read routes.
     *
     * @param RouteDefinition $routes Route metadata and deferred callbacks.
     */
    public static function register_route_definitions(RouteDefinition $routes): void
    {
        $routes->register_admin_route('unassigned', array('methods' => WP_REST_Server::READABLE, 'callback' => $routes->callback('get_unassigned'), 'args' => self::unassigned_args()), Capabilities::MANAGE_BOOKINGS);
        $routes->register_admin_route('(?P<id>[\d]+)/assignment-options', array('methods' => WP_REST_Server::READABLE, 'callback' => $routes->callback('get_assignment_options'), 'args' => array('id' => self::id_param_schema(), 'property_id' => self::property_id_param_schema(\true))), Capabilities::MANAGE_BOOKINGS);
    }
    /**
     * GET /admin/bookings/unassigned.
     *
     * @param WP_REST_Request $request REST request.
     */
    public function get_unassigned(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(function () use ($request): WP_REST_Response {
            $property_id = $this->get_property_id($request);
            if ($property_id < 1) {
                return $this->missing_property_error();
            }
            $criteria = new UnassignedBookingCriteria($property_id, \sanitize_text_field((string) $request->get_param('search')), $this->optional_positive_int($request->get_param('accommodation_type_id')), $this->optional_string($request->get_param('status')), \max(1, (int) $request->get_param('page')), \max(1, \min(100, (int) $request->get_param('per_page'))), (string) $request->get_param('order_by'), \strtoupper((string) $request->get_param('order_dir')), $this->optional_string($request->get_param('check_in_date')));
            return $this->success($this->query->list_unassigned($criteria));
        }, 'rest:booking:assignment');
    }
    /**
     * GET /admin/bookings/{id}/assignment-options.
     *
     * @param WP_REST_Request $request REST request.
     */
    public function get_assignment_options(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(function () use ($request): WP_REST_Response {
            $property_id = $this->get_property_id($request);
            if ($property_id < 1) {
                return $this->missing_property_error();
            }
            $booking = $this->bookings->find_by_id((int) $request->get_param('id'));
            if (null === $booking) {
                return $this->error('ameliastay_booking_not_found', \__('Booking not found.', 'amelia-stay'), 404);
            }
            if ($booking->property_id !== $property_id) {
                return $this->error('ameliastay_forbidden', \__('Booking does not belong to your property.', 'amelia-stay'), 403);
            }
            $this->policy->assert_mutable_booking($booking);
            $options = \array_map(fn(array $option): array => $this->localize_option($option), $this->query->assignment_options($booking));
            return $this->success(array('ranking_strategy' => RoomAssignmentRanker::STRATEGY, 'booking' => array('id' => $booking->id, 'accommodation_type_id' => $booking->accommodation_type_id, 'current_accommodation_id' => $booking->calendar->accommodation_id, 'check_in' => $booking->stay->check_in->format('Y-m-d'), 'check_out' => $booking->stay->check_out->format('Y-m-d'), 'version' => $booking->timestamps->updated_at->format('Y-m-d\TH:i:s\Z')), 'options' => $options));
        }, 'rest:booking:assignment');
    }
    /**
     * Route argument schemas for the queue.
     *
     * @return array<string,array<string,mixed>>
     */
    private static function unassigned_args(): array
    {
        return \array_merge(array('property_id' => self::property_id_param_schema(\true), 'search' => array('type' => 'string', 'default' => '', 'sanitize_callback' => 'sanitize_text_field'), 'accommodation_type_id' => array('type' => 'integer', 'minimum' => 1, 'sanitize_callback' => 'absint', 'validate_callback' => array(RequestValidation::class, 'positive_int')), 'status' => array('type' => 'string', 'enum' => array('tentative', 'confirmed', 'checked_in'), 'validate_callback' => RequestValidation::enum(array('tentative', 'confirmed', 'checked_in'))), 'check_in_date' => array('type' => 'string', 'format' => 'date', 'validate_callback' => array(RequestValidation::class, 'date')), 'order_by' => array('type' => 'string', 'default' => 'check_in', 'enum' => array('check_in', 'booking_number', 'created_at'), 'validate_callback' => RequestValidation::enum(array('check_in', 'booking_number', 'created_at'))), 'order_dir' => array('type' => 'string', 'default' => 'ASC', 'enum' => array('ASC', 'DESC'), 'sanitize_callback' => static fn($value): string => \strtoupper((string) $value), 'validate_callback' => static fn($value): bool => \in_array(\strtoupper((string) $value), array('ASC', 'DESC'), \true))), self::pagination_params_schema());
    }
    /**
     * Localize option reasons and warnings at the WordPress boundary.
     *
     * @param array<string,mixed> $option Raw option.
     *
     * @return array<string,mixed>
     */
    private function localize_option(array $option): array
    {
        foreach (array('reasons', 'warnings') as $key) {
            $option[$key] = \array_map(static fn(array $issue): array => array('code' => $issue['code'], 'message' => DomainExceptionConverter::message_text($issue['message'])), $option[$key]);
        }
        return $option;
    }
    /**
     * Normalize an optional positive integer.
     *
     * @param mixed $value Request value.
     */
    private function optional_positive_int($value): ?int
    {
        return null === $value || '' === $value ? null : (int) $value;
    }
    /**
     * Normalize an optional string.
     *
     * @param mixed $value Request value.
     */
    private function optional_string($value): ?string
    {
        return null === $value || '' === $value ? null : (string) $value;
    }
    /**
     * Standard missing-property response.
     */
    private function missing_property_error(): WP_REST_Response
    {
        return $this->error('ameliastay_missing_property', \__('property_id is required.', 'amelia-stay'), 422);
    }
}
