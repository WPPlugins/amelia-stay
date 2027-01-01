<?php

/**
 * Admin room timeline REST controller.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Rest\Calendar;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\DomainException;
use AmeliaStay\Infrastructure\Persistence\Calendar\CalendarTimelineQuery;
use AmeliaStay\Infrastructure\WP\Access\Capabilities;
use AmeliaStay\Infrastructure\WP\Rest\AbstractController;
use AmeliaStay\Infrastructure\WP\Rest\RouteDefinition;
use AmeliaStay\Infrastructure\WP\Rest\RequestValidation;
use DateTimeImmutable;
use DateTimeZone;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;
/**
 * Returns the complete backend projection required by the room timeline.
 */
final class CalendarTimelineController extends AbstractController
{
    /**
     * @var CalendarTimelineQuery
     */
    private CalendarTimelineQuery $timeline;
    private const MAX_RANGE_DAYS = 366;
    private const STATUSES = array('confirmed_paid', 'confirmed_balance_due', 'tentative', 'checked_in', 'checked_out', 'cancelled', 'no_show', 'out_of_order', 'out_of_service');
    /**
     * REST base path.
     *
     * @var string
     */
    protected const REST_BASE = 'calendar';
    /**
     * Constructor.
     *
     * @param CalendarTimelineQuery $timeline Timeline read model.
     */
    public function __construct(CalendarTimelineQuery $timeline)
    {
        $this->timeline = $timeline;
        parent::__construct();
    }
    /**
     * Register timeline and property-wide conflict reads.
     *
     * @param RouteDefinition $routes Route metadata and deferred callbacks.
     */
    public static function register_route_definitions(RouteDefinition $routes): void
    {
        $routes->register_admin_route('conflicts', array('methods' => WP_REST_Server::READABLE, 'callback' => $routes->callback('conflicts'), 'args' => array('property_id' => self::property_id_param_schema(\true))), Capabilities::MANAGE_BOOKINGS);
        $routes->register_admin_route('timeline', array('methods' => WP_REST_Server::READABLE, 'callback' => $routes->callback('timeline'), 'args' => array('property_id' => self::property_id_param_schema(\true), 'from' => array('type' => 'string', 'required' => \true, 'validate_callback' => array(RequestValidation::class, 'date')), 'to' => array('type' => 'string', 'required' => \true, 'validate_callback' => array(RequestValidation::class, 'date')), 'rate_plan_id' => array('type' => 'integer', 'minimum' => 1, 'required' => \false), 'statuses' => array('type' => 'array', 'required' => \false, 'items' => array('type' => 'string', 'enum' => self::STATUSES)))), Capabilities::MANAGE_BOOKINGS);
    }
    /**
     * Return conflict inputs for all dates of the authorized property.
     *
     * @param WP_REST_Request $request REST request.
     */
    public function conflicts(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(function () use ($request): array {
            $property_id = $this->get_property_id($request);
            $result = $this->timeline->conflicts($property_id);
            /**
             * Filters the calendar conflicts before they are sent.
             *
             * @param array<string,mixed> $result      Conflicts with their events.
             * @param int                 $property_id Property of the calendar.
             */
            return (array) \apply_filters('ameliastay_calendar_conflicts', $result, $property_id);
        }, 'calendar');
    }
    /**
     * Build the timeline projection.
     *
     * @param WP_REST_Request $request REST request.
     */
    public function timeline(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(function () use ($request): array {
            $property_id = $this->get_property_id($request);
            $from = $this->parse_date((string) $request->get_param('from'));
            $to = $this->parse_date((string) $request->get_param('to'));
            $range_days = (int) $from->diff($to)->format('%a');
            if ($property_id < 1 || $to <= $from || $range_days > self::MAX_RANGE_DAYS) {
                throw new DomainException(\esc_html(\__('property_id and an exclusive valid date range are required.', 'amelia-stay')), 'ameliastay_calendar_invalid_range', 422);
            }
            $raw_statuses = $request->get_param('statuses');
            $statuses = \is_array($raw_statuses) ? \array_values(\array_intersect(self::STATUSES, \array_map('sanitize_key', $raw_statuses))) : array();
            $selected_id = $request->get_param('rate_plan_id');
            $result = $this->timeline->run($property_id, $from, $to, $statuses, null === $selected_id ? null : (int) $selected_id);
            /**
             * Filters the calendar timeline before it is sent.
             *
             * @param array<string,mixed> $result      Timeline.
             * @param int                 $property_id Property of the timeline.
             */
            return (array) \apply_filters('ameliastay_calendar_timeline', $result, $property_id);
        }, 'calendar');
    }
    /**
     * Parse an exact UTC Y-m-d value.
     *
     * @param string $raw Raw date.
     *
     * @throws DomainException When date is invalid.
     */
    private function parse_date(string $raw): DateTimeImmutable
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $raw, new DateTimeZone('UTC'));
        if (\false === $date || $date->format('Y-m-d') !== $raw) {
            throw new DomainException(\esc_html(\__('Calendar dates must use Y-m-d.', 'amelia-stay')), 'ameliastay_calendar_invalid_range', 422);
        }
        return $date;
    }
}
