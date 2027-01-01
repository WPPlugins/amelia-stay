<?php

/**
 * REST controller for calendar restrictions (admin, property-scoped).
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\WP\Rest\Restriction;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Shared\ValueObject\DateRange;
use AmeliaStay\Application\RatePlan\Service\PricingMutationService;
use AmeliaStay\Domain\Exception\RestrictionException;
use AmeliaStay\Domain\Property\Entity\Property;
use AmeliaStay\Domain\Property\Repository\PropertyRepositoryInterface;
use AmeliaStay\Domain\RatePlan\Entity\RatePlan;
use AmeliaStay\Domain\RatePlan\Repository\RatePlanRepositoryInterface;
use AmeliaStay\Domain\Restriction\Entity\Restriction;
use AmeliaStay\Domain\Restriction\Repository\RestrictionRepositoryInterface;
use AmeliaStay\Domain\AccommodationType\Entity\AccommodationType;
use AmeliaStay\Domain\AccommodationType\Repository\AccommodationTypeRepositoryInterface;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
use AmeliaStay\Infrastructure\Logger\ChannelLoggerInterface;
use AmeliaStay\Infrastructure\WP\Access\Capabilities;
use AmeliaStay\Infrastructure\WP\Rest\AbstractController;
use AmeliaStay\Infrastructure\WP\Rest\RouteDefinition;
use AmeliaStay\Infrastructure\WP\Rest\Middleware\RateLimiter;
use DateTimeImmutable;
use DateTimeZone;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;
/**
 * Admin restriction endpoints under /admin/properties/{property_id}/restrictions.
 */
final class RestrictionController extends AbstractController
{
    /**
     * @var PricingMutationService|null
     */
    private ?PricingMutationService $mutations = null;
    /**
     * REST base segment (unused for nested routes; kept for AbstractController parity).
     *
     * @var string
     */
    protected const REST_BASE = 'restrictions';
    /**
     * Restriction persistence.
     *
     * @var RestrictionRepositoryInterface
     */
    private RestrictionRepositoryInterface $restrictions;
    /**
     * Property lookup.
     *
     * @var PropertyRepositoryInterface
     */
    private PropertyRepositoryInterface $properties;
    /**
     * Accommodation type lookup.
     *
     * @var AccommodationTypeRepositoryInterface
     */
    private AccommodationTypeRepositoryInterface $accommodation_types;
    /**
     * Rate plan lookup.
     *
     * @var RatePlanRepositoryInterface
     */
    private RatePlanRepositoryInterface $rate_plans;
    /**
     * PUT bulk write flow (extracted for PHPMD class complexity).
     *
     * @var PutRestrictionsAction
     */
    private \AmeliaStay\Infrastructure\WP\Rest\Restriction\PutRestrictionsAction $put_restrictions_action;
    /**
     * Builds the controller with repositories and optional middleware.
     *
     * @param RestrictionRepositoryInterface       $restrictions            Restriction repository.
     * @param PropertyRepositoryInterface          $properties              Property repository.
     * @param AccommodationTypeRepositoryInterface $accommodation_types              Accommodation type repository.
     * @param RatePlanRepositoryInterface          $rate_plans              Rate plan repository.
     * @param PutRestrictionsAction                $put_restrictions_action PUT body handler.
     * @param RateLimiter|null                     $rate_limiter            Optional limiter.
     * @param ChannelLoggerInterface|null          $logger                  Optional logger.
     * @param PricingMutationService|null          $mutations Pricing boundary.
     */
    public function __construct(RestrictionRepositoryInterface $restrictions, PropertyRepositoryInterface $properties, AccommodationTypeRepositoryInterface $accommodation_types, RatePlanRepositoryInterface $rate_plans, \AmeliaStay\Infrastructure\WP\Rest\Restriction\PutRestrictionsAction $put_restrictions_action, ?RateLimiter $rate_limiter = null, ?ChannelLoggerInterface $logger = null, ?PricingMutationService $mutations = null)
    {
        $this->mutations = $mutations;
        parent::__construct($rate_limiter, $logger);
        $this->restrictions = $restrictions;
        $this->properties = $properties;
        $this->accommodation_types = $accommodation_types;
        $this->rate_plans = $rate_plans;
        $this->put_restrictions_action = $put_restrictions_action;
    }
    /**
     * Register GET, PUT, DELETE routes for property-scoped restrictions.
     *
     * @param RouteDefinition $routes Route metadata and deferred callbacks.
     */
    public static function register_route_definitions(RouteDefinition $routes): void
    {
        $cap = Capabilities::MANAGE_RATES;
        $ns = $routes->namespace;
        $base = '/admin/properties/(?P<property_id>[\d]+)/restrictions';
        \register_rest_route($ns, $base, array(array('methods' => WP_REST_Server::READABLE, 'callback' => $routes->callback('get_restrictions'), 'permission_callback' => function (WP_REST_Request $request) use ($cap, $routes) {
            return $routes->check_admin_permission($cap, $request);
        }, 'args' => array('property_id' => self::property_id_param_schema(\true), 'accommodation_type_id' => array('required' => \true, 'type' => 'integer', 'minimum' => 1, 'sanitize_callback' => 'absint'), 'rate_plan_id' => array('required' => \false, 'type' => 'integer', 'minimum' => 1, 'sanitize_callback' => 'absint'), 'from' => array('required' => \true, 'type' => 'string', 'format' => 'date'), 'to' => array('required' => \true, 'type' => 'string', 'format' => 'date'))), array('methods' => WP_REST_Server::EDITABLE, 'callback' => $routes->callback('put_restrictions'), 'permission_callback' => function (WP_REST_Request $request) use ($cap, $routes) {
            return $routes->check_admin_permission($cap, $request);
        }, 'args' => array('property_id' => self::property_id_param_schema(\true))), array('methods' => WP_REST_Server::DELETABLE, 'callback' => $routes->callback('delete_restrictions'), 'permission_callback' => function (WP_REST_Request $request) use ($cap, $routes) {
            return $routes->check_admin_permission($cap, $request);
        }, 'args' => array('property_id' => self::property_id_param_schema(\true), 'accommodation_type_id' => array('required' => \true, 'type' => 'integer', 'minimum' => 1, 'sanitize_callback' => 'absint'), 'rate_plan_id' => array('required' => \false, 'type' => 'integer', 'minimum' => 1, 'sanitize_callback' => 'absint'), 'from' => array('required' => \true, 'type' => 'string', 'format' => 'date'), 'to' => array('required' => \true, 'type' => 'string', 'format' => 'date')))));
    }
    /**
     * GET restrictions for accommodation type + optional plan + date range.
     *
     * @param WP_REST_Request $request Request with query params.
     *
     * @return WP_REST_Response Success payload or error envelope.
     */
    public function get_restrictions(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(function () use ($request) {
            $property_id = $this->resolve_property_id($request);
            $this->load_non_deleted_property($property_id);
            $accommodation_type_id = (int) $request->get_param('accommodation_type_id');
            $this->load_accommodation_type_for_property($property_id, $accommodation_type_id);
            $rate_plan_param = $request->get_param('rate_plan_id');
            $rate_plan_id = null;
            if (null !== $rate_plan_param && '' !== $rate_plan_param && (int) $rate_plan_param > 0) {
                $rate_plan_id = (int) $rate_plan_param;
                $this->load_rate_plan_for_property($property_id, $rate_plan_id);
            }
            $from = $this->parse_date_param((string) $request->get_param('from'));
            $to = $this->parse_date_param((string) $request->get_param('to'));
            $this->assert_inclusive_range_allowed($from, $to);
            $list = $this->restrictions->find_by_property_accommodation_type_and_date_range($property_id, $accommodation_type_id, $from, $to, $rate_plan_id);
            $api_restrictions = array();
            foreach ($list as $item) {
                $api_restrictions[] = $this->restriction_to_api_array($item);
            }
            return $this->success(array('restrictions' => $api_restrictions));
        }, 'rest:restrictions:get');
    }
    /**
     * Bulk upsert restrictions over an inclusive date range.
     *
     * @param WP_REST_Request $request Request with JSON body.
     *
     * @return WP_REST_Response Rows written count or error envelope.
     */
    public function put_restrictions(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(function () use ($request) {
            $property_id = $this->resolve_property_id($request);
            $this->load_non_deleted_property($property_id);
            $body = $request->get_json_params() ?? array();
            $rows = $this->put_restrictions_action->persist_edit_from_body($property_id, $body);
            return $this->success(array('rows_written' => $rows));
        }, 'rest:restrictions:put');
    }
    /**
     * DELETE restrictions in range.
     *
     * @param WP_REST_Request $request Request with query params.
     *
     * @return WP_REST_Response Deleted row count or error envelope.
     */
    public function delete_restrictions(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(function () use ($request) {
            $property_id = $this->resolve_property_id($request);
            $this->load_non_deleted_property($property_id);
            $accommodation_type_id = (int) $request->get_param('accommodation_type_id');
            $this->load_accommodation_type_for_property($property_id, $accommodation_type_id);
            $rate_plan_param = $request->get_param('rate_plan_id');
            $rate_plan_id = null;
            if (null !== $rate_plan_param && '' !== $rate_plan_param && (int) $rate_plan_param > 0) {
                $rate_plan_id = (int) $rate_plan_param;
                $this->load_rate_plan_for_property($property_id, $rate_plan_id);
            }
            $from = $this->parse_date_param((string) $request->get_param('from'));
            $to = $this->parse_date_param((string) $request->get_param('to'));
            $this->assert_inclusive_range_allowed($from, $to);
            $write = fn() => $this->restrictions->delete_for_range($property_id, $accommodation_type_id, $rate_plan_id, $from, $to);
            $deleted = null === $this->mutations ? $write() : $this->mutations->run($property_id, 'restriction.delete', $write, array(), new DateRange($from, $to, 366));
            return $this->success(array('rows_deleted' => $deleted));
        }, 'rest:restrictions:delete');
    }
    /**
     * Parse Y-m-d date param in UTC.
     *
     * @param string $value Raw date string.
     *
     * @return DateTimeImmutable Midnight UTC.
     *
     * @throws RestrictionException When the string is not a valid Y-m-d date.
     */
    private function parse_date_param(string $value): DateTimeImmutable
    {
        $value = \trim($value);
        if ('' === $value) {
            throw new RestrictionException('Invalid date; value is empty.', 'ameliastay_restriction_validation_failed', 422);
        }
        $d = DateTimeImmutable::createFromFormat('Y-m-d', $value, new DateTimeZone('UTC'));
        if (!$d instanceof DateTimeImmutable || $d->format('Y-m-d') !== $value) {
            throw new RestrictionException('Invalid date; use Y-m-d format.', 'ameliastay_restriction_validation_failed', 422);
        }
        return $d->setTime(0, 0, 0);
    }
    /**
     * Ensure from <= to and span at most 366 days.
     *
     * @param DateTimeImmutable $from Inclusive start.
     * @param DateTimeImmutable $to   Inclusive end.
     *
     * @throws RestrictionException When the range is invalid or too long.
     */
    private function assert_inclusive_range_allowed(DateTimeImmutable $from, DateTimeImmutable $to): void
    {
        if ($from > $to) {
            throw new RestrictionException('from must be on or before to.', 'ameliastay_restriction_validation_failed', 422);
        }
        $days = (int) $from->diff($to)->format('%a') + 1;
        if ($days > 366) {
            throw new RestrictionException('Date range cannot exceed 366 days.', 'ameliastay_restriction_date_range_too_large', 422);
        }
    }
    /**
     * Property id from route or 0.
     *
     * @param WP_REST_Request $request Request.
     *
     * @return int Property id.
     *
     * @throws RestrictionException When the route property id is missing.
     */
    private function resolve_property_id(WP_REST_Request $request): int
    {
        $id = $this->get_property_id($request);
        if ($id < 1) {
            throw new RestrictionException('Property not found.', 'ameliastay_restriction_not_found', 404);
        }
        return $id;
    }
    /**
     * Load property or throw 404.
     *
     * @param int $id Property id.
     *
     * @return Property Loaded property.
     *
     * @throws RestrictionException When the property does not exist.
     */
    private function load_non_deleted_property(int $id): Property
    {
        $property = $this->properties->find_by_id(new EntityId($id));
        if (null === $property) {
            throw new RestrictionException('Property not found.', 'ameliastay_restriction_not_found', 404);
        }
        return $property;
    }
    /**
     * Load accommodation type and ensure it belongs to the property.
     *
     * @param int $property_id  Property id.
     * @param int $accommodation_type_id Accommodation type id.
     *
     * @return AccommodationType Loaded accommodation type.
     *
     * @throws RestrictionException When missing or not in property scope.
     */
    private function load_accommodation_type_for_property(int $property_id, int $accommodation_type_id): AccommodationType
    {
        $rt = $this->accommodation_types->find_by_id(new EntityId($property_id), new EntityId($accommodation_type_id));
        if (null === $rt) {
            throw new RestrictionException('Accommodation type not found.', 'ameliastay_restriction_not_found', 404);
        }
        return $rt;
    }
    /**
     * Load rate plan and ensure it belongs to the property.
     *
     * @param int $property_id   Property id.
     * @param int $rate_plan_id  Rate plan id.
     *
     * @return RatePlan Loaded rate plan.
     *
     * @throws RestrictionException When missing or not in property scope.
     */
    private function load_rate_plan_for_property(int $property_id, int $rate_plan_id): RatePlan
    {
        $plan = $this->rate_plans->find_by_id(new EntityId($rate_plan_id));
        if (null === $plan) {
            throw new RestrictionException('Rate plan not found.', 'ameliastay_restriction_not_found', 404);
        }
        if ($plan->get_property_id() !== $property_id) {
            throw new RestrictionException('Rate plan does not belong to this property.', 'ameliastay_restriction_not_found', 404);
        }
        return $plan;
    }
    /**
     * Serialize one restriction for the REST payload.
     *
     * @param Restriction $r Entity.
     *
     * @return array<string, mixed> API shape.
     */
    private function restriction_to_api_array(Restriction $r): array
    {
        return array('stay_date' => $r->get_stay_date()->format('Y-m-d'), 'accommodation_type_id' => $r->get_accommodation_type_id(), 'rate_plan_id' => $r->get_rate_plan_id(), 'min_los' => $r->get_min_los(), 'max_los' => $r->get_max_los(), 'cta' => $r->is_cta(), 'ctd' => $r->is_ctd(), 'stop_sell' => $r->is_stop_sell());
    }
}
