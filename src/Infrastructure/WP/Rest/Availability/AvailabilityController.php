<?php

/**
 * Public availability endpoints (rate-limited) and admin inventory check.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\WP\Rest\Availability;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Availability\Service\AvailabilityEngineInterface;
use AmeliaStay\Domain\Availability\ValueObject\AvailabilityQuery;
use AmeliaStay\Domain\Availability\ValueObject\AvailabilityQueryContext;
use AmeliaStay\Domain\Availability\ValueObject\AvailabilityReasons;
use AmeliaStay\Domain\Availability\ValueObject\AvailabilityResult;
use AmeliaStay\Domain\Availability\ValueObject\DateAvailabilityMap;
use AmeliaStay\Domain\Exception\PricingException;
use AmeliaStay\Domain\Exception\PropertyException;
use AmeliaStay\Domain\Exception\AccommodationTypeException;
use AmeliaStay\Domain\Property\Entity\Property;
use AmeliaStay\Domain\Property\Repository\PropertyRepositoryInterface;
use AmeliaStay\Domain\RatePlan\Repository\RatePlanRepositoryInterface;
use AmeliaStay\Domain\Restriction\ValueObject\RestrictionViolation;
use AmeliaStay\Domain\AccommodationType\Repository\AccommodationTypeRepositoryInterface;
use AmeliaStay\Domain\Shared\ValueObject\CurrencyCode;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
use AmeliaStay\Domain\Shared\ValueObject\LifecycleStatus;
use AmeliaStay\Infrastructure\Logger\ChannelLoggerInterface;
use AmeliaStay\Infrastructure\WP\Access\Capabilities;
use AmeliaStay\Infrastructure\WP\Rest\AbstractController;
use AmeliaStay\Infrastructure\WP\Rest\RouteDefinition;
use AmeliaStay\Infrastructure\WP\Rest\Middleware\RateLimiter;
use AmeliaStay\Infrastructure\WP\Rest\RequestValidation;
use DateTimeImmutable;
use DateTimeZone;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;
/**
 * GET /public/availability/search, /public/availability/check, and checkout-options.
 */
final class AvailabilityController extends AbstractController
{
    /**
     * REST base segment.
     *
     * @var string
     */
    protected const REST_BASE = 'availability';
    /**
     * Availability engine.
     *
     * @var AvailabilityEngineInterface
     */
    private AvailabilityEngineInterface $engine;
    /**
     * Property lookup (currency + existence).
     *
     * @var PropertyRepositoryInterface
     */
    private PropertyRepositoryInterface $properties;
    /**
     * Accommodation type existence.
     *
     * @var AccommodationTypeRepositoryInterface
     */
    private AccommodationTypeRepositoryInterface $accommodation_types;
    /**
     * Checkout-options request resolver.
     *
     * @var CheckoutOptionsRequestResolver
     */
    private \AmeliaStay\Infrastructure\WP\Rest\Availability\CheckoutOptionsRequestResolver $checkout_options_resolver;
    /**
     * Constructor.
     *
     * @param AvailabilityEngineInterface          $engine       Engine.
     * @param PropertyRepositoryInterface          $properties   Properties.
     * @param AccommodationTypeRepositoryInterface $accommodation_types   Accommodation types.
     * @param RatePlanRepositoryInterface          $rate_plans   Rate plans.
     * @param RateLimiter|null                     $rate_limiter Rate limiter.
     * @param ChannelLoggerInterface|null          $logger       Logger.
     */
    public function __construct(AvailabilityEngineInterface $engine, PropertyRepositoryInterface $properties, AccommodationTypeRepositoryInterface $accommodation_types, RatePlanRepositoryInterface $rate_plans, ?RateLimiter $rate_limiter = null, ?ChannelLoggerInterface $logger = null)
    {
        parent::__construct($rate_limiter, $logger);
        $this->engine = $engine;
        $this->properties = $properties;
        $this->accommodation_types = $accommodation_types;
        $this->checkout_options_resolver = new \AmeliaStay\Infrastructure\WP\Rest\Availability\CheckoutOptionsRequestResolver($engine, $rate_plans);
    }
    /**
     * Register routes.
     *
     * @param RouteDefinition $routes Route metadata and deferred callbacks.
     */
    public static function register_route_definitions(RouteDefinition $routes): void
    {
        $routes->register_public_route('search', \AmeliaStay\Infrastructure\WP\Rest\Availability\AvailabilityRouteDefinitions::search_endpoint($routes->callback('search')), \true, 'availability_search');
        $routes->register_public_route('check', \AmeliaStay\Infrastructure\WP\Rest\Availability\AvailabilityRouteDefinitions::check_endpoint($routes->callback('check')), \true, 'availability_check');
        $routes->register_public_route('checkout-options', \AmeliaStay\Infrastructure\WP\Rest\Availability\AvailabilityRouteDefinitions::checkout_options_endpoint($routes->callback('checkout_options')), \true, 'availability_checkout_options');
        $routes->register_admin_route('check', array('methods' => WP_REST_Server::READABLE, 'callback' => $routes->callback('admin_check_availability'), 'args' => self::admin_check_args()), Capabilities::MANAGE_BOOKINGS);
    }
    /**
     * GET /admin/availability/check — inventory-only availability for a stay.
     *
     * @param WP_REST_Request $request Request.
     */
    public function admin_check_availability(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(function () use ($request): WP_REST_Response {
            $property_id = $this->get_property_id($request);
            $accommodation_type_id = (int) $request->get_param('accommodation_type_id');
            $this->assert_property_exists($property_id);
            $this->assert_active_accommodation_type($property_id, $accommodation_type_id);
            $property = $this->load_property_or_404($property_id);
            $check_in = $this->parse_ymd((string) $request->get_param('check_in'));
            $check_out = $this->parse_ymd((string) $request->get_param('check_out'));
            $prop_row = $property->to_array();
            $tz_id = (string) ($prop_row['timezone'] ?? 'UTC');
            try {
                $prop_tz = new DateTimeZone($tz_id);
            } catch (\Exception $e) {
                $prop_tz = new DateTimeZone('UTC');
            }
            $today_local = (new DateTimeImmutable('now', $prop_tz))->setTime(0, 0, 0);
            if ($check_in->format('Y-m-d') < $today_local->format('Y-m-d')) {
                return $this->availability_validation_error(AvailabilityReasons::INVALID_DATES, \__('Check-in date cannot be in the past.', 'amelia-stay'));
            }
            $adults = (int) ($request->get_param('adults') ?? 1);
            $children = (int) ($request->get_param('children') ?? 0);
            $query = new AvailabilityQuery($property_id, $accommodation_type_id, 0, $check_in, $check_out, $adults, $children, new AvailabilityQueryContext(\false, null, \true, \true));
            $result = $this->engine->check_single($query);
            return $this->success(array('available' => $result->is_available(), 'available_count' => $result->available_units()));
        }, 'rest:availability:admin_check');
    }
    /**
     * Query args for admin inventory check.
     *
     * @return array<string, mixed>
     */
    private static function admin_check_args(): array
    {
        return array('property_id' => self::property_id_param_schema(\true), 'accommodation_type_id' => array('description' => \__('Accommodation type ID.', 'amelia-stay'), 'type' => 'integer', 'minimum' => 1, 'required' => \true, 'sanitize_callback' => 'absint', 'validate_callback' => array(RequestValidation::class, 'positive_int')), 'check_in' => array('description' => \__('Arrival date (Y-m-d).', 'amelia-stay'), 'type' => 'string', 'required' => \true, 'validate_callback' => array(RequestValidation::class, 'date')), 'check_out' => array('description' => \__('Departure date (Y-m-d).', 'amelia-stay'), 'type' => 'string', 'required' => \true, 'validate_callback' => array(RequestValidation::class, 'date')), 'adults' => array('description' => \__('Adults.', 'amelia-stay'), 'type' => 'integer', 'default' => 1, 'minimum' => 1, 'sanitize_callback' => 'absint'), 'children' => array('description' => \__('Children.', 'amelia-stay'), 'type' => 'integer', 'default' => 0, 'minimum' => 0, 'sanitize_callback' => 'absint'));
    }
    /**
     * GET search — per-day inventory map.
     *
     * @param WP_REST_Request $request Request.
     */
    public function search(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(function () use ($request): WP_REST_Response {
            $property_id = $this->get_property_id($request);
            $accommodation_type_id = (int) $request->get_param('accommodation_type_id');
            $rate_plan_id = $request->get_param('rate_plan_id');
            $rate_plan_id = null !== $rate_plan_id ? (int) $rate_plan_id : null;
            $from_s = (string) $request->get_param('from');
            $to_s = (string) $request->get_param('to');
            $this->assert_property_exists($property_id);
            $this->assert_active_accommodation_type($property_id, $accommodation_type_id);
            $from = $this->parse_ymd($from_s);
            $to = $this->parse_ymd($to_s);
            if ($from > $to) {
                return $this->availability_validation_error(AvailabilityReasons::INVALID_DATES, \__('End date must be on or after start date.', 'amelia-stay'));
            }
            $span = (int) $from->diff($to)->days + 1;
            if ($span > 90) {
                return $this->availability_validation_error(AvailabilityReasons::RANGE_TOO_LARGE, \__('Search window must not exceed 90 days.', 'amelia-stay'));
            }
            $map = $this->engine->check_range($property_id, $accommodation_type_id, $rate_plan_id, $from, $to);
            return $this->success($this->serialize_date_map($map, $accommodation_type_id, $rate_plan_id));
        }, 'rest:availability:search');
    }
    /**
     * GET check — single stay.
     *
     * @param WP_REST_Request $request Request.
     */
    public function check(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(function () use ($request): WP_REST_Response {
            $property_id = $this->get_property_id($request);
            $accommodation_type_id = (int) $request->get_param('accommodation_type_id');
            $rate_plan_id = (int) $request->get_param('rate_plan_id');
            $adults = (int) $request->get_param('adults');
            $children = (int) $request->get_param('children');
            $property = $this->load_property_or_404($property_id);
            $this->assert_active_accommodation_type($property_id, $accommodation_type_id);
            $check_in = $this->parse_ymd((string) $request->get_param('check_in'));
            $check_out = $this->parse_ymd((string) $request->get_param('check_out'));
            $prop_row = $property->to_array();
            $tz_id = (string) ($prop_row['timezone'] ?? 'UTC');
            try {
                $prop_tz = new DateTimeZone($tz_id);
            } catch (\Exception $e) {
                $prop_tz = new DateTimeZone('UTC');
            }
            $today_local = (new DateTimeImmutable('now', $prop_tz))->setTime(0, 0, 0);
            if ($check_in->format('Y-m-d') < $today_local->format('Y-m-d')) {
                return $this->availability_validation_error(AvailabilityReasons::INVALID_DATES, \__('Check-in date cannot be in the past.', 'amelia-stay'));
            }
            $query = new AvailabilityQuery($property_id, $accommodation_type_id, $rate_plan_id, $check_in, $check_out, $adults, $children);
            $result = $this->engine->check_single($query);
            $validation = $this->maybe_map_engine_to_422($result);
            if (null !== $validation) {
                return $validation;
            }
            return $this->success($this->serialize_check_result($result, $property));
        }, 'rest:availability:check');
    }
    /**
     * GET checkout-options — valid exclusive check-out dates for a fixed check-in.
     *
     * @param WP_REST_Request $request Request.
     */
    public function checkout_options(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(function () use ($request): WP_REST_Response {
            $property_id = $this->get_property_id($request);
            $property = $this->load_property_or_404($property_id);
            $resolved = $this->checkout_options_resolver->resolve($request, $property_id, $property, fn(string $v): \DateTimeImmutable => $this->parse_ymd($v), fn(string $code, string $msg, array $extra = array()): \WP_REST_Response => $this->availability_validation_error($code, $msg, $extra), function (int $pid, int $rid): void {
                $this->assert_active_accommodation_type($pid, $rid);
            });
            if ($resolved instanceof WP_REST_Response) {
                return $resolved;
            }
            return $this->success($resolved);
        }, 'rest:availability:checkout_options');
    }
    /**
     * When the engine rejects input-style problems, return 422.
     *
     * @param AvailabilityResult $result Engine outcome.
     */
    private function maybe_map_engine_to_422(AvailabilityResult $result): ?WP_REST_Response
    {
        if ($result->is_available()) {
            return null;
        }
        $reason = (string) ($result->unavailable_reason() ?? '');
        $codes = array(AvailabilityReasons::INVALID_DATES, AvailabilityReasons::INVALID_ROOM_TYPE, AvailabilityReasons::INVALID_RATE_PLAN, AvailabilityReasons::INVALID_OCCUPANCY, AvailabilityReasons::MISSING_NIGHTLY_RATES);
        if (!\in_array($reason, $codes, \true)) {
            return null;
        }
        $messages = array(AvailabilityReasons::INVALID_DATES => \__('Invalid stay dates.', 'amelia-stay'), AvailabilityReasons::INVALID_ROOM_TYPE => \__('Accommodation type is not available.', 'amelia-stay'), AvailabilityReasons::INVALID_RATE_PLAN => \__('Rate plan is not available.', 'amelia-stay'), AvailabilityReasons::INVALID_OCCUPANCY => \__('Guest count is not allowed for this accommodation type.', 'amelia-stay'), AvailabilityReasons::MISSING_NIGHTLY_RATES => \__('Rates are not configured for this stay.', 'amelia-stay'));
        return $this->availability_validation_error($reason, $messages[$reason], $result->violations());
    }
    /**
     * Build a 422 response for client-side validation failures.
     *
     * @param string $code        Machine code.
     * @param string $message     Human-readable message.
     * @param array  $violations  Optional RestrictionViolation rows.
     */
    private function availability_validation_error(string $code, string $message, array $violations = array()): WP_REST_Response
    {
        $data = array('code' => $code, 'message' => $message);
        if (array() !== $violations) {
            $data['violations'] = $this->serialize_violations($violations);
        }
        return $this->error($code, $message, 422, array(), $data);
    }
    /**
     * Shape `/check` response data (availability, rates, currency).
     *
     * @param AvailabilityResult $result   Engine outcome.
     * @param Property           $property Property (currency).
     *
     * @return array<string, mixed>
     */
    private function serialize_check_result(AvailabilityResult $result, Property $property): array
    {
        $api = $property->to_api_array();
        $currency = isset($api['base_currency']) ? (string) $api['base_currency'] : CurrencyCode::DEFAULT_CURRENCY;
        $base = array('available' => $result->is_available(), 'available_units' => $result->available_units());
        if (!$result->is_available()) {
            $base['unavailable_reason'] = $result->unavailable_reason();
            $base['violations'] = $this->serialize_violations($result->violations());
            return $base;
        }
        $nightly = array();
        foreach ($result->nightly_rates() as $line) {
            $nightly[] = array('date' => $line->date(), 'amount_cents' => $line->amount_cents());
        }
        $base['total_amount_cents'] = $result->total_amount_cents();
        $base['currency'] = $currency;
        $base['nightly_rates'] = $nightly;
        return $base;
    }
    /**
     * API list of restriction-style violations.
     *
     * @param array $violations Domain violations.
     *
     * @return array<int, array<string, mixed>>
     */
    private function serialize_violations(array $violations): array
    {
        $out = array();
        foreach ($violations as $v) {
            if (!$v instanceof RestrictionViolation) {
                continue;
            }
            $stay = $v->get_stay_date();
            $out[] = array('code' => $v->get_code(), 'stay_date' => null !== $stay ? $stay->format('Y-m-d') : null, 'detail' => $v->get_detail());
        }
        return $out;
    }
    /**
     * Shape `/search` response payload.
     *
     * @param DateAvailabilityMap $map           Per-day map.
     * @param int                 $accommodation_type_id  Accommodation type id.
     * @param int|null            $rate_plan_id Optional plan filter.
     *
     * @return array<string, mixed>
     */
    private function serialize_date_map(DateAvailabilityMap $map, int $accommodation_type_id, ?int $rate_plan_id): array
    {
        $dates = array();
        foreach ($map->entries() as $d => $entry) {
            $dates[$d] = array('available' => $entry->available(), 'remaining_units' => $entry->remaining_units());
        }
        return array('accommodation_type_id' => $accommodation_type_id, 'rate_plan_id' => $rate_plan_id, 'dates' => $dates);
    }
    /**
     * Parse a Y-m-d string at UTC midnight or throw.
     *
     * @param string $value Raw date string.
     *
     * @return DateTimeImmutable
     *
     * @throws PricingException When invalid.
     */
    private function parse_ymd(string $value): DateTimeImmutable
    {
        $value = \trim($value);
        $dt = DateTimeImmutable::createFromFormat('Y-m-d', $value, new DateTimeZone('UTC'));
        if (\false === $dt || $dt->format('Y-m-d') !== $value) {
            throw new PricingException(\esc_html__('Invalid date format, expected Y-m-d.', 'amelia-stay'), 'ameliastay_availability_invalid_dates', 422, array('field' => 'date'));
        }
        return $dt->setTime(0, 0, 0);
    }
    /**
     * Fail when the property id is missing or unknown.
     *
     * @param int $property_id Property id.
     *
     * @throws PropertyException When not found.
     */
    private function assert_property_exists(int $property_id): void
    {
        if ($property_id < 1) {
            throw new PropertyException(\esc_html__('Property not found.', 'amelia-stay'), 'ameliastay_property_not_found', 404);
        }
        $p = $this->properties->find_by_id(new EntityId($property_id));
        if (null === $p) {
            throw new PropertyException(\esc_html__('Property not found.', 'amelia-stay'), 'ameliastay_property_not_found', 404);
        }
    }
    /**
     * Load property or throw 404.
     *
     * @param int $property_id Property id.
     *
     * @return Property Loaded entity.
     *
     * @throws PropertyException When missing.
     */
    private function load_property_or_404(int $property_id): Property
    {
        if ($property_id < 1) {
            throw new PropertyException(\esc_html__('Property not found.', 'amelia-stay'), 'ameliastay_property_not_found', 404);
        }
        $p = $this->properties->find_by_id(new EntityId($property_id));
        if (null === $p) {
            throw new PropertyException(\esc_html__('Property not found.', 'amelia-stay'), 'ameliastay_property_not_found', 404);
        }
        return $p;
    }
    /**
     * Ensure accommodation type exists, matches property, and is active.
     *
     * @param int $property_id  Property id.
     * @param int $accommodation_type_id Accommodation type id.
     *
     * @throws AccommodationTypeException When invalid.
     */
    private function assert_active_accommodation_type(int $property_id, int $accommodation_type_id): void
    {
        $rt = $this->accommodation_types->find_by_id(new EntityId($property_id), new EntityId($accommodation_type_id));
        if (null === $rt) {
            throw new AccommodationTypeException(\esc_html__('Accommodation type not found or not available for this property.', 'amelia-stay'), 'ameliastay_availability_invalid_accommodation_type', 422);
        }
        $row = $rt->to_array();
        if (LifecycleStatus::Active()->value !== (string) ($row['status'] ?? '')) {
            throw new AccommodationTypeException(\esc_html__('Accommodation type not found or not available for this property.', 'amelia-stay'), 'ameliastay_availability_invalid_accommodation_type', 422);
        }
    }
}
