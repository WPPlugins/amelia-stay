<?php

/**
 * Admin REST endpoints for booking auto-assignment.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Rest\Booking;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Booking\Service\BookingAutoAssignmentPlanner;
use AmeliaStay\Application\Booking\Service\BookingAutoAssignmentService;
use AmeliaStay\Domain\Booking\Service\RoomAssignmentRanker;
use AmeliaStay\Domain\Exception\BookingException;
use AmeliaStay\Infrastructure\WP\Access\Capabilities;
use AmeliaStay\Infrastructure\WP\Error\DomainExceptionConverter;
use AmeliaStay\Infrastructure\WP\Rest\AbstractController;
use AmeliaStay\Infrastructure\WP\Rest\RouteDefinition;
use AmeliaStay\Infrastructure\WP\Rest\AutoAssignmentPreviewToken;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;
/**
 * Previews and commits deterministic best-effort room assignments.
 */
final class BookingAutoAssignmentController extends AbstractController
{
    /**
     * @var BookingAutoAssignmentPlanner
     */
    private BookingAutoAssignmentPlanner $planner;
    /**
     * @var BookingAutoAssignmentService
     */
    private BookingAutoAssignmentService $service;
    /**
     * @var BookingAutoAssignmentRequestHydrator
     */
    private \AmeliaStay\Infrastructure\WP\Rest\Booking\BookingAutoAssignmentRequestHydrator $hydrator;
    /**
     * REST base path.
     *
     * @var string
     */
    protected const REST_BASE = 'bookings';
    /**
     * Constructor.
     *
     * @param BookingAutoAssignmentPlanner         $planner  Preview planner.
     * @param BookingAutoAssignmentService         $service  Commit workflow.
     * @param BookingAutoAssignmentRequestHydrator $hydrator Request normalizer.
     */
    public function __construct(BookingAutoAssignmentPlanner $planner, BookingAutoAssignmentService $service, \AmeliaStay\Infrastructure\WP\Rest\Booking\BookingAutoAssignmentRequestHydrator $hydrator)
    {
        $this->planner = $planner;
        $this->service = $service;
        $this->hydrator = $hydrator;
        parent::__construct();
    }
    /**
     * Register preview and commit routes.
     *
     * @param RouteDefinition $routes Route metadata and deferred callbacks.
     */
    public static function register_route_definitions(RouteDefinition $routes): void
    {
        $routes->register_admin_route('auto-assignment/preview', array('methods' => WP_REST_Server::CREATABLE, 'callback' => $routes->callback('preview'), 'args' => self::preview_args()), Capabilities::MANAGE_BOOKINGS);
        $routes->register_admin_route('auto-assignment/commit', array('methods' => WP_REST_Server::CREATABLE, 'callback' => $routes->callback('commit'), 'args' => self::commit_args()), Capabilities::MANAGE_BOOKINGS);
    }
    /**
     * POST /admin/bookings/auto-assignment/preview.
     *
     * @param WP_REST_Request $request REST request.
     */
    public function preview(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(function () use ($request): WP_REST_Response {
            $input = $this->hydrator->preview($request);
            $data = $this->planner->preview($input['property_id'], $input['booking_ids']);
            $data['skipped'] = $this->localize_skipped($data['skipped']);
            $data['version_token'] = array() === $data['proposals'] ? null : AutoAssignmentPreviewToken::issue($input['property_id'], RoomAssignmentRanker::STRATEGY, $data['proposals']);
            return $this->success($data);
        }, 'rest:booking:auto-assignment');
    }
    /**
     * POST /admin/bookings/auto-assignment/commit.
     *
     * @param WP_REST_Request $request REST request.
     */
    public function commit(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(function () use ($request): WP_REST_Response {
            $input = $this->hydrator->commit($request);
            if (!AutoAssignmentPreviewToken::verify($input['version_token'], $input['property_id'], RoomAssignmentRanker::STRATEGY, $input['proposals'])) {
                throw new BookingException('The auto-assignment preview expired or no longer matches this request.', 'ameliastay_auto_assignment_preview_stale', 409);
            }
            $data = $this->service->commit($input['property_id'], $input['proposals'], (int) \get_current_user_id());
            $data['skipped'] = $this->localize_skipped($data['skipped']);
            return $this->success($data);
        }, 'rest:booking:auto-assignment');
    }
    /**
     * Preview route argument schemas.
     *
     * @return array<string,array<string,mixed>>
     */
    private static function preview_args(): array
    {
        return array('property_id' => self::property_id_param_schema(\true), 'booking_ids' => array('type' => 'array', 'minItems' => 1, 'maxItems' => BookingAutoAssignmentPlanner::MAX_BOOKINGS, 'uniqueItems' => \true, 'items' => array('type' => 'integer', 'minimum' => 1)));
    }
    /**
     * Commit route argument schemas.
     *
     * @return array<string,array<string,mixed>>
     */
    private static function commit_args(): array
    {
        return array('property_id' => self::property_id_param_schema(\true), 'version_token' => array('type' => 'string', 'required' => \true), 'proposals' => array('type' => 'array', 'required' => \true, 'minItems' => 1, 'maxItems' => BookingAutoAssignmentPlanner::MAX_BOOKINGS, 'items' => array('type' => 'object', 'required' => array('booking_id', 'accommodation_id', 'expected_version'), 'additionalProperties' => \false, 'properties' => array('booking_id' => array('type' => 'integer', 'minimum' => 1), 'accommodation_id' => array('type' => 'integer', 'minimum' => 1), 'expected_version' => array('type' => 'string', 'pattern' => '^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}Z$')))));
    }
    /**
     * Localize skip messages at the WordPress boundary.
     *
     * @param array<int,array<string,mixed>> $items Raw skipped items.
     *
     * @return array<int,array<string,mixed>>
     */
    private function localize_skipped(array $items): array
    {
        return \array_map(static function (array $item): array {
            $item['message'] = DomainExceptionConverter::message_text((string) $item['message']);
            return $item;
        }, $items);
    }
}
