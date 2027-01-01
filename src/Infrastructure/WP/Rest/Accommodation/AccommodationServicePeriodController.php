<?php

/**
 * Admin REST API for accommodation OOO/OOS periods.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Rest\Accommodation;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Accommodation\Service\AccommodationServicePeriodService;
use AmeliaStay\Domain\Accommodation\Repository\AccommodationServicePeriodRepositoryInterface;
use AmeliaStay\Domain\Exception\AccommodationException;
use AmeliaStay\Infrastructure\WP\Access\Capabilities;
use AmeliaStay\Infrastructure\WP\Rest\AbstractController;
use AmeliaStay\Infrastructure\WP\Rest\RouteDefinition;
use AmeliaStay\Infrastructure\WP\Rest\CalendarChangeToken;
use AmeliaStay\Infrastructure\WP\Rest\RequestValidation;
use DateTimeImmutable;
use DateTimeZone;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;
/**
 * Property-scoped CRUD for date-ranged operational room conditions.
 */
final class AccommodationServicePeriodController extends AbstractController
{
    /**
     * @var AccommodationServicePeriodService
     */
    private AccommodationServicePeriodService $service;
    /**
     * @var AccommodationServicePeriodRepositoryInterface
     */
    private AccommodationServicePeriodRepositoryInterface $periods;
    /**
     * REST base path.
     *
     * @var string
     */
    protected const REST_BASE = 'accommodation-service-periods';
    /**
     * Constructor.
     *
     * @param AccommodationServicePeriodService             $service Service-period workflow.
     * @param AccommodationServicePeriodRepositoryInterface $periods Persistence.
     */
    public function __construct(AccommodationServicePeriodService $service, AccommodationServicePeriodRepositoryInterface $periods)
    {
        $this->service = $service;
        $this->periods = $periods;
        parent::__construct();
    }
    /**
     * Register list/create and item mutation routes.
     *
     * @param RouteDefinition $routes Route metadata and deferred callbacks.
     */
    public static function register_route_definitions(RouteDefinition $routes): void
    {
        $routes->register_admin_routes('', array(array('methods' => WP_REST_Server::READABLE, 'callback' => $routes->callback('list_periods'), 'args' => self::list_args()), array('methods' => WP_REST_Server::CREATABLE, 'callback' => $routes->callback('create_period'), 'args' => array())), Capabilities::MANAGE_ACCOMMODATIONS);
        $routes->register_admin_routes('(?P<id>[\d]+)', array(array('methods' => WP_REST_Server::READABLE, 'callback' => $routes->callback('get_period'), 'args' => array('id' => self::id_param_schema(), 'property_id' => self::property_id_param_schema(\true))), array('methods' => WP_REST_Server::EDITABLE, 'callback' => $routes->callback('update_period'), 'args' => array('id' => self::id_param_schema(), 'property_id' => self::property_id_param_schema(\true))), array('methods' => WP_REST_Server::DELETABLE, 'callback' => $routes->callback('delete_period'), 'args' => array('id' => self::id_param_schema(), 'property_id' => self::property_id_param_schema(\true)))), Capabilities::MANAGE_ACCOMMODATIONS);
        $routes->register_admin_routes('(?P<id>[\d]+)/calendar-change/preview', array(array('methods' => WP_REST_Server::CREATABLE, 'callback' => $routes->callback('preview_calendar_change'), 'args' => array('id' => self::id_param_schema(), 'property_id' => self::property_id_param_schema(\true)))), Capabilities::MANAGE_ACCOMMODATIONS);
        $routes->register_admin_routes('(?P<id>[\d]+)/calendar-change/commit', array(array('methods' => WP_REST_Server::CREATABLE, 'callback' => $routes->callback('commit_calendar_change'), 'args' => array('id' => self::id_param_schema(), 'property_id' => self::property_id_param_schema(\true)))), Capabilities::MANAGE_ACCOMMODATIONS);
    }
    /**
     * Return one service period with drawer metadata and affected bookings.
     *
     * @param WP_REST_Request $request REST request.
     */
    public function get_period(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(function () use ($request): array {
            $period = $this->periods->find_by_id($this->require_property_id($request), (int) $request->get_param('id'));
            if (null === $period) {
                throw new AccommodationException(\esc_html__('Service period not found.', 'amelia-stay'), 'ameliastay_service_period_not_found', 404);
            }
            $user = $period->created_by > 0 ? \get_userdata($period->created_by) : \false;
            $period_data = $period->to_array();
            $period_data['created_by_name'] = \false !== $user && '' !== \trim((string) $user->display_name) ? (string) $user->display_name : \esc_html__('System', 'amelia-stay');
            return array('period' => $period_data, 'conflicts' => $this->periods->find_booking_conflicts($period));
        }, 'accommodation');
    }
    /**
     * Preview a service-period calendar change.
     *
     * @param WP_REST_Request $request REST request.
     */
    public function preview_calendar_change(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(function () use ($request): WP_REST_Response {
            $target = $this->calendar_change_target($request);
            try {
                $result = $this->service->preview_change($this->require_property_id($request), (int) $request->get_param('id'), $target['accommodation_id'], $this->parse_date($target['start_date'], 'start_date'), $this->optional_date($target['end_date'], 'end_date'));
            } catch (AccommodationException $exception) {
                if ($exception->get_http_status() >= 500) {
                    throw $exception;
                }
                return $this->invalid_calendar_preview($target, $exception);
            }
            $issues = array_map(static fn(array $conflict): array => array('code' => (string) ($conflict['code'] ?? 'ameliastay_service_period_booking_conflict'), 'severity' => 'out_of_service' === $result['period']->service_status->value ? 'warning' : 'critical', 'message' => \esc_html__('This room status overlaps an assigned booking.', 'amelia-stay'), 'affected_booking_ids' => array((int) $conflict['id'])), $result['conflicts']);
            return $this->success(array('outcome' => array() === $issues ? 'valid' : 'confirmation_required', 'version_token' => CalendarChangeToken::issue('service_period', (int) $request->get_param('id'), $target, $result['version']), 'target' => $target, 'issues' => $issues, 'price_change' => null));
        }, 'accommodation');
    }
    /**
     * Return a non-persisting invalid preview contract.
     *
     * @param array<string,mixed>    $target Requested target.
     * @param AccommodationException $exception Validation failure.
     */
    private function invalid_calendar_preview(array $target, AccommodationException $exception): WP_REST_Response
    {
        return $this->success(array('outcome' => 'invalid', 'version_token' => null, 'target' => $target, 'issues' => array(array('code' => $exception->get_error_code(), 'severity' => 'critical', 'message' => $exception->getMessage())), 'price_change' => null));
    }
    /**
     * Commit a service-period calendar change.
     *
     * @param WP_REST_Request $request REST request.
     */
    public function commit_calendar_change(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(function () use ($request): WP_REST_Response {
            $params = $this->json_params($request);
            $target = $this->calendar_change_target($request);
            $id = (int) $request->get_param('id');
            $version = CalendarChangeToken::verify((string) ($params['version_token'] ?? ''), 'service_period', $id, $target);
            if (null === $version) {
                throw new AccommodationException(\esc_html__('Calendar preview expired or changed.', 'amelia-stay'), 'ameliastay_calendar_preview_expired', 409);
            }
            $period = $this->periods->find_by_id($this->require_property_id($request), $id);
            if (null === $period) {
                throw new AccommodationException(\esc_html__('Service period not found.', 'amelia-stay'), 'ameliastay_service_period_not_found', 404);
            }
            $result = $this->service->update($period->property_id, $id, $period->service_status->value, $period->reason->value, $period->notes, $this->parse_date($target['start_date'], 'start_date'), $this->optional_date($target['end_date'], 'end_date'), $target['accommodation_id'], $version);
            $formatted = $this->format_result($result);
            $warnings = array_map(static fn(array $warning): array => array('code' => $warning['code'], 'severity' => 'warning', 'message' => $warning['message']), $result->warnings);
            $conflicts = array_map(static fn(array $conflict): array => array('code' => (string) ($conflict['code'] ?? 'ameliastay_service_period_booking_conflict'), 'severity' => 'critical', 'message' => \esc_html__('This room status overlaps an assigned booking.', 'amelia-stay'), 'affected_booking_ids' => array((int) $conflict['id'])), $result->conflicts);
            return $this->success(array('event' => $formatted['period'], 'warnings' => $warnings, 'conflicts' => $conflicts));
        }, 'accommodation');
    }
    /**
     * Read the normalized calendar target.
     *
     * @param WP_REST_Request $request REST request.
     *
     * @return array{accommodation_id:int,accommodation_type_id?:int,start_date:string,end_date:string|null}
     */
    private function calendar_change_target(WP_REST_Request $request): array
    {
        $params = $this->json_params($request);
        $target = is_array($params['target'] ?? null) ? $params['target'] : array();
        return array('accommodation_id' => (int) ($target['accommodation_id'] ?? 0), 'start_date' => \sanitize_text_field((string) ($target['start_date'] ?? '')), 'end_date' => isset($target['end_date']) ? \sanitize_text_field((string) $target['end_date']) : null, 'accommodation_type_id' => (int) ($target['accommodation_type_id'] ?? 0));
    }
    /**
     * List periods overlapping an exclusive date window.
     *
     * @param WP_REST_Request $request REST request.
     */
    public function list_periods(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(function () use ($request): array {
            $property_id = $this->require_property_id($request);
            $from = $this->parse_date((string) $request->get_param('from'), 'from');
            $to = $this->parse_date((string) $request->get_param('to'), 'to');
            if ($to <= $from) {
                throw $this->invalid_dates();
            }
            $items = array();
            $periods = $this->periods->find_for_range($property_id, $from, $to);
            $conflicts = $this->periods->find_booking_conflicts_for_periods($periods);
            foreach ($periods as $period) {
                $item = $period->to_array();
                $item['booking_conflicts'] = $conflicts[(int) $period->id] ?? array();
                $items[] = $item;
            }
            return array('items' => $items);
        }, 'accommodation');
    }
    /**
     * Create an OOO/OOS period.
     *
     * @param WP_REST_Request $request REST request.
     */
    public function create_period(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(function () use ($request): WP_REST_Response {
            $params = $this->json_params($request);
            $result = $this->service->create($this->required_positive_int($params, 'property_id'), $this->required_positive_int($params, 'accommodation_id'), \sanitize_key((string) ($params['service_status'] ?? '')), \sanitize_key((string) ($params['reason'] ?? '')), $this->optional_notes($params), $this->parse_date((string) ($params['start_date'] ?? ''), 'start_date'), $this->optional_date($params['end_date'] ?? null, 'end_date'), \get_current_user_id());
            return $this->success($this->format_result($result), 201);
        }, 'accommodation');
    }
    /**
     * Replace editable fields on a period.
     *
     * @param WP_REST_Request $request REST request.
     */
    public function update_period(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(function () use ($request): array {
            $params = $this->json_params($request);
            $property_id = $this->get_property_id($request);
            if ($property_id < 1) {
                $property_id = $this->required_positive_int($params, 'property_id');
            }
            $result = $this->service->update($property_id, (int) $request->get_param('id'), \sanitize_key((string) ($params['service_status'] ?? '')), \sanitize_key((string) ($params['reason'] ?? '')), $this->optional_notes($params), $this->parse_date((string) ($params['start_date'] ?? ''), 'start_date'), $this->optional_date($params['end_date'] ?? null, 'end_date'));
            return $this->format_result($result);
        }, 'accommodation');
    }
    /**
     * Soft-delete a period.
     *
     * @param WP_REST_Request $request REST request.
     */
    public function delete_period(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(function () use ($request): array {
            $this->service->delete($this->require_property_id($request), (int) $request->get_param('id'));
            return array('deleted' => \true);
        }, 'accommodation');
    }
    /**
     * List route schema.
     *
     * @return array<string, mixed>
     */
    private static function list_args(): array
    {
        return array('property_id' => self::property_id_param_schema(\true), 'from' => array('type' => 'string', 'required' => \true, 'validate_callback' => array(RequestValidation::class, 'date')), 'to' => array('type' => 'string', 'required' => \true, 'validate_callback' => array(RequestValidation::class, 'date')));
    }
    /**
     * Standard result payload.
     *
     * @param \AmeliaStay\Application\Accommodation\DTO\ServicePeriodResult $result Mutation result.
     *
     * @return array<string, mixed>
     */
    private function format_result(\AmeliaStay\Application\Accommodation\DTO\ServicePeriodResult $result): array
    {
        return array('period' => $result->period->to_array(), 'conflicts' => $result->conflicts, 'warnings' => $result->warnings);
    }
    /**
     * Require property id from query/path args.
     *
     * @param WP_REST_Request $request REST request.
     *
     * @throws AccommodationException When property id is absent.
     */
    private function require_property_id(WP_REST_Request $request): int
    {
        $property_id = $this->get_property_id($request);
        if ($property_id < 1) {
            throw new AccommodationException(\esc_html(\__('property_id is required.', 'amelia-stay')), 'ameliastay_missing_property', 422);
        }
        return $property_id;
    }
    /**
     * Read and validate a JSON object.
     *
     * @param WP_REST_Request $request REST request.
     *
     * @return array<string, mixed>
     *
     * @throws AccommodationException When body is not an object.
     */
    private function json_params(WP_REST_Request $request): array
    {
        $params = $request->get_json_params();
        if (!\is_array($params)) {
            throw new AccommodationException(\esc_html(\__('JSON request body is required.', 'amelia-stay')), 'ameliastay_service_period_invalid_payload', 422);
        }
        return $params;
    }
    /**
     * Require a positive integer JSON field.
     *
     * @param array<string, mixed> $params Input.
     * @param string               $field  Field name.
     *
     * @throws AccommodationException When value is absent or invalid.
     */
    private function required_positive_int(array $params, string $field): int
    {
        $raw = $params[$field] ?? null;
        $value = \is_int($raw) ? $raw : 0;
        if ($value < 1) {
            throw new AccommodationException(\esc_html(\sprintf(
                // translators: %s is a JSON request field name.
                \__('%s is required.', 'amelia-stay'),
                $field
            )), 'ameliastay_service_period_invalid_field', 422, array('field' => \esc_html($field)));
        }
        return $value;
    }
    /**
     * Parse an exact Y-m-d date.
     *
     * @param string $raw   Raw date.
     * @param string $field Field name.
     *
     * @throws AccommodationException When the date is invalid.
     */
    private function parse_date(string $raw, string $field): DateTimeImmutable
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $raw, new DateTimeZone('UTC'));
        if (\false === $date || $date->format('Y-m-d') !== $raw) {
            throw new AccommodationException(\esc_html(\sprintf(
                // translators: %s is a date field name.
                \__('%s must use Y-m-d.', 'amelia-stay'),
                $field
            )), 'ameliastay_service_period_invalid_dates', 422, array('field' => \esc_html($field)));
        }
        return $date;
    }
    /**
     * Parse nullable date.
     *
     * @param mixed  $raw Raw value.
     * @param string $field Field name.
     */
    private function optional_date($raw, string $field): ?DateTimeImmutable
    {
        if (null === $raw || '' === \trim((string) $raw)) {
            return null;
        }
        return $this->parse_date((string) $raw, $field);
    }
    /**
     * Sanitize optional staff notes.
     *
     * @param array<string, mixed> $params Input.
     */
    private function optional_notes(array $params): ?string
    {
        if (!isset($params['notes'])) {
            return null;
        }
        $value = \sanitize_textarea_field((string) $params['notes']);
        return '' !== $value ? $value : null;
    }
    /**
     * Build a typed date-range exception.
     */
    private function invalid_dates(): AccommodationException
    {
        return new AccommodationException(\esc_html(\__('to must be after from.', 'amelia-stay')), 'ameliastay_service_period_invalid_dates', 422);
    }
}
