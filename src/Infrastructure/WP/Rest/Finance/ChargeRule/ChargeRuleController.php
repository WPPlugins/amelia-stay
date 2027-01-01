<?php

/**
 * REST controller for property charge rules (admin).
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\WP\Rest\Finance\ChargeRule;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\FinanceException;
use AmeliaStay\Domain\Exception\PropertyException;
use AmeliaStay\Domain\Finance\Entity\ChargeRule;
use AmeliaStay\Domain\Finance\Port\ChargeCalculationResultSerializerInterface;
use AmeliaStay\Domain\Finance\Repository\ChargeRuleRepositoryInterface;
use AmeliaStay\Domain\Finance\Service\ChargeCalculator;
use AmeliaStay\Domain\Property\Entity\Property;
use AmeliaStay\Domain\Property\Repository\PropertyRepositoryInterface;
use AmeliaStay\Domain\Shared\ValueObject\CurrencyCode;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
use AmeliaStay\Infrastructure\Logger\ChannelLoggerInterface;
use AmeliaStay\Infrastructure\WP\Access\Capabilities;
use AmeliaStay\Infrastructure\WP\Rest\AbstractController;
use AmeliaStay\Infrastructure\WP\Rest\RouteDefinition;
use AmeliaStay\Infrastructure\WP\Rest\Middleware\RateLimiter;
use AmeliaStay\Infrastructure\WP\Support\RequestText;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;
/**
 * Admin charge rule endpoints under /admin/properties/{property_id}/charge-rules.
 */
final class ChargeRuleController extends AbstractController
{
    /**
     * Charge rules repository.
     *
     * @var ChargeRuleRepositoryInterface
     */
    private ChargeRuleRepositoryInterface $charge_rules;
    /**
     * Properties repository.
     *
     * @var PropertyRepositoryInterface
     */
    private PropertyRepositoryInterface $properties;
    /**
     * Charge rule response mapper.
     *
     * @var ChargeRuleResponseMapper
     */
    private \AmeliaStay\Infrastructure\WP\Rest\Finance\ChargeRule\ChargeRuleResponseMapper $response_mapper;
    /**
     * Charge calculator.
     *
     * @var ChargeCalculator
     */
    private ChargeCalculator $calculator;
    /**
     * Result serializer.
     *
     * @var ChargeCalculationResultSerializerInterface
     */
    private ChargeCalculationResultSerializerInterface $charge_result_serializer;
    /**
     * Constructor.
     *
     * @param ChargeRuleRepositoryInterface              $charge_rules             Rules.
     * @param PropertyRepositoryInterface                $properties            Properties.
     * @param ChargeRuleResponseMapper                   $response_mapper       Response mapper.
     * @param ChargeCalculator                           $calculator            Calculator.
     * @param ChargeCalculationResultSerializerInterface $charge_result_serializer Serializer.
     * @param RateLimiter|null                           $rate_limiter          Optional limiter.
     * @param ChannelLoggerInterface|null                $logger                Optional logger.
     */
    public function __construct(ChargeRuleRepositoryInterface $charge_rules, PropertyRepositoryInterface $properties, \AmeliaStay\Infrastructure\WP\Rest\Finance\ChargeRule\ChargeRuleResponseMapper $response_mapper, ChargeCalculator $calculator, ChargeCalculationResultSerializerInterface $charge_result_serializer, ?RateLimiter $rate_limiter = null, ?ChannelLoggerInterface $logger = null)
    {
        parent::__construct($rate_limiter, $logger);
        $this->charge_rules = $charge_rules;
        $this->properties = $properties;
        $this->response_mapper = $response_mapper;
        $this->calculator = $calculator;
        $this->charge_result_serializer = $charge_result_serializer;
    }
    /**
     * Register routes.
     *
     * @param RouteDefinition $routes Route metadata and deferred callbacks.
     */
    public static function register_route_definitions(RouteDefinition $routes): void
    {
        $cap = Capabilities::MANAGE_CHARGES;
        $ns = $routes->namespace;
        $base = '/admin/properties/(?P<property_id>[\d]+)/charge-rules';
        self::register_charge_rules_collection_routes($routes, $ns, $base, $cap);
        self::register_charge_rules_item_routes($routes, $ns, $base, $cap);
        self::register_charge_rules_reorder_route($routes, $ns, $base, $cap);
        self::register_charge_rules_preview_route($routes, $ns, $base, $cap);
    }
    /**
     * Register GET/POST collection routes.
     *
     * @param RouteDefinition $routes Route metadata and deferred callbacks.
     * @param string          $ns   REST namespace.
     * @param string          $base Route base pattern.
     * @param string          $cap  Capability required.
     */
    private static function register_charge_rules_collection_routes(RouteDefinition $routes, string $ns, string $base, string $cap): void
    {
        \register_rest_route($ns, $base, array(array('methods' => WP_REST_Server::READABLE, 'callback' => $routes->callback('list_rules'), 'permission_callback' => function (WP_REST_Request $request) use ($cap, $routes) {
            return $routes->check_admin_permission($cap, $request);
        }, 'args' => array('property_id' => self::property_id_param_schema(\true))), array('methods' => WP_REST_Server::CREATABLE, 'callback' => $routes->callback('create_rule'), 'permission_callback' => function (WP_REST_Request $request) use ($cap, $routes) {
            return $routes->check_admin_permission($cap, $request);
        }, 'args' => array('property_id' => self::property_id_param_schema(\true)))));
    }
    /**
     * Register single-item routes.
     *
     * @param RouteDefinition $routes Route metadata and deferred callbacks.
     * @param string          $ns   REST namespace.
     * @param string          $base Route base pattern.
     * @param string          $cap  Capability required.
     */
    private static function register_charge_rules_item_routes(RouteDefinition $routes, string $ns, string $base, string $cap): void
    {
        \register_rest_route($ns, $base . '/(?P<id>[\d]+)', array(array('methods' => WP_REST_Server::READABLE, 'callback' => $routes->callback('get_rule'), 'permission_callback' => function (WP_REST_Request $request) use ($cap, $routes) {
            return $routes->check_admin_permission($cap, $request);
        }, 'args' => array('property_id' => self::property_id_param_schema(\true), 'id' => array('type' => 'integer', 'required' => \true))), array('methods' => WP_REST_Server::EDITABLE, 'callback' => $routes->callback('update_rule'), 'permission_callback' => function (WP_REST_Request $request) use ($cap, $routes) {
            return $routes->check_admin_permission($cap, $request);
        }, 'args' => array('property_id' => self::property_id_param_schema(\true), 'id' => array('type' => 'integer', 'required' => \true))), array('methods' => WP_REST_Server::DELETABLE, 'callback' => $routes->callback('delete_rule'), 'permission_callback' => function (WP_REST_Request $request) use ($cap, $routes) {
            return $routes->check_admin_permission($cap, $request);
        }, 'args' => array('property_id' => self::property_id_param_schema(\true), 'id' => array('type' => 'integer', 'required' => \true)))));
    }
    /**
     * Register bulk reorder route.
     *
     * @param RouteDefinition $routes Route metadata and deferred callbacks.
     * @param string          $ns   REST namespace.
     * @param string          $base Route base pattern.
     * @param string          $cap  Capability required.
     */
    private static function register_charge_rules_reorder_route(RouteDefinition $routes, string $ns, string $base, string $cap): void
    {
        \register_rest_route($ns, $base . '/reorder', array(array('methods' => WP_REST_Server::EDITABLE, 'callback' => $routes->callback('reorder_rules'), 'permission_callback' => function (WP_REST_Request $request) use ($cap, $routes) {
            return $routes->check_admin_permission($cap, $request);
        }, 'args' => array('property_id' => self::property_id_param_schema(\true)))));
    }
    /**
     * Register tax preview route.
     *
     * @param RouteDefinition $routes Route metadata and deferred callbacks.
     * @param string          $ns   REST namespace.
     * @param string          $base Route base pattern.
     * @param string          $cap  Capability required.
     */
    private static function register_charge_rules_preview_route(RouteDefinition $routes, string $ns, string $base, string $cap): void
    {
        \register_rest_route($ns, $base . '/preview', array(array('methods' => WP_REST_Server::CREATABLE, 'callback' => $routes->callback('preview_rules'), 'permission_callback' => function (WP_REST_Request $request) use ($cap, $routes) {
            return $routes->check_admin_permission($cap, $request);
        }, 'args' => array('property_id' => self::property_id_param_schema(\true)))));
    }
    /**
     * GET collection.
     *
     * @param WP_REST_Request $request Request.
     */
    public function list_rules(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(function () use ($request) {
            $property_id = $this->require_property_id($request);
            $this->require_property_exists($property_id);
            $list = $this->charge_rules->find_by_property(new EntityId($property_id), \false);
            $list = \AmeliaStay\Infrastructure\WP\Rest\Finance\ChargeRule\ChargeRuleListQuery::apply($list, $request);
            return $this->response_mapper->to_list($property_id, $list);
        }, 'rest');
    }
    /**
     * GET single.
     *
     * @param WP_REST_Request $request Request.
     */
    public function get_rule(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(function () use ($request) {
            $property_id = $this->require_property_id($request);
            $this->require_property_exists($property_id);
            $id = (int) $request->get_param('id');
            $rule = $this->charge_rules->find_by_id(new EntityId($property_id), new EntityId($id));
            if (null === $rule) {
                throw new FinanceException(\esc_html__('Charge rule not found.', 'amelia-stay'), 'ameliastay_finance_charge_rule_not_found', 404, array('rule_id' => \absint($id)));
            }
            return $this->response_mapper->to_array($property_id, $rule);
        }, 'rest');
    }
    /**
     * POST create.
     *
     * @param WP_REST_Request $request Request.
     */
    public function create_rule(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(function () use ($request) {
            $property_id = $this->require_property_id($request);
            $this->require_property_exists($property_id);
            $params = $request->get_json_params();
            $this->normalize_charge_rule_names($params);
            $this->assert_charge_rule_name($params);
            $next_sort = $this->next_sort_order($property_id);
            if (!isset($params['sort_order'])) {
                $params['sort_order'] = $next_sort;
            }
            $scope = array('id' => null, 'property_id' => $property_id);
            $rule = ChargeRule::from_array(\array_merge($params, $scope));
            $saved = $this->charge_rules->save($rule);
            return $this->success($this->response_mapper->to_array($property_id, $saved), 201);
        }, 'rest');
    }
    /**
     * PUT update.
     *
     * @param WP_REST_Request $request Request.
     */
    public function update_rule(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(function () use ($request) {
            $property_id = $this->require_property_id($request);
            $this->require_property_exists($property_id);
            $id = (int) $request->get_param('id');
            $existing = $this->charge_rules->find_by_id(new EntityId($property_id), new EntityId($id));
            if (null === $existing) {
                throw new FinanceException(\esc_html__('Charge rule not found.', 'amelia-stay'), 'ameliastay_finance_charge_rule_not_found', 404, array('rule_id' => \absint($id)));
            }
            $params = $request->get_json_params();
            $this->normalize_charge_rule_names($params);
            $this->assert_charge_rule_name($params, \false);
            $updated = $existing->with_updates($params);
            $saved = $this->charge_rules->save($updated);
            return $this->success($this->response_mapper->to_array($property_id, $saved), 200);
        }, 'rest');
    }
    /**
     * DELETE.
     *
     * @param WP_REST_Request $request Request.
     */
    public function delete_rule(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(function () use ($request) {
            $property_id = $this->require_property_id($request);
            $this->require_property_exists($property_id);
            $id = (int) $request->get_param('id');
            $existing = $this->charge_rules->find_by_id(new EntityId($property_id), new EntityId($id));
            if (null === $existing) {
                throw new FinanceException(\esc_html__('Charge rule not found.', 'amelia-stay'), 'ameliastay_finance_charge_rule_not_found', 404, array('rule_id' => \absint($id)));
            }
            $this->charge_rules->delete(new EntityId($property_id), new EntityId($id));
            return $this->success(array('deleted' => \true), 200);
        }, 'rest');
    }
    /**
     * PUT reorder.
     *
     * @param WP_REST_Request $request Request.
     */
    public function reorder_rules(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(function () use ($request) {
            $property_id = $this->require_property_id($request);
            $this->require_property_exists($property_id);
            $params = $request->get_json_params();
            if (!isset($params['ordered_ids']) || !\is_array($params['ordered_ids'])) {
                throw new FinanceException(\esc_html__('ordered_ids array is required.', 'amelia-stay'), 'ameliastay_finance_charge_reorder_mismatch', 422, array());
            }
            $this->charge_rules->reorder(new EntityId($property_id), $params['ordered_ids']);
            return $this->success(array('reordered' => \true), 200);
        }, 'rest');
    }
    /**
     * POST preview calculation.
     *
     * @param WP_REST_Request $request Request.
     */
    public function preview_rules(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(function () use ($request) {
            $property_id = $this->require_property_id($request);
            $property = $this->require_property_exists($property_id);
            $currency = $this->property_currency($property);
            $preview = \AmeliaStay\Infrastructure\WP\Rest\Finance\ChargeRule\ChargeRulePreviewRequest::from_request($request, $currency);
            $rules = $this->charge_rules->find_by_property(new EntityId($property_id), \true);
            $result = $this->calculator->calculate($preview->accommodation_subtotal, $rules, $preview->nights, $preview->adult_count, $preview->child_count, $preview->accommodation_type_id, $preview->check_in, $preview->check_out);
            return $this->charge_result_serializer->to_array($result);
        }, 'rest');
    }
    /**
     * Require non-empty trimmed name in payload.
     *
     * @param array<string, mixed> $params Body.
     * @param bool                 $required Whether fields are required.
     *
     * @throws FinanceException When name is empty.
     */
    private function assert_charge_rule_name(array $params, bool $required = \true): void
    {
        $internal = isset($params['internal_name']) ? \trim((string) $params['internal_name']) : '';
        $public = isset($params['public_title']) ? \trim((string) $params['public_title']) : '';
        if (!$required && '' === $internal && '' === $public) {
            return;
        }
        if ('' === $internal || '' === $public) {
            throw new FinanceException(\esc_html__('Internal name and public title are required.', 'amelia-stay'), 'ameliastay_finance_charge_invalid_type', 422, array('field' => '' === $internal ? 'internal_name' : 'public_title'));
        }
    }
    /**
     * Sanitize the names and the code, and accept legacy `name` payloads by mapping them to both new names.
     *
     * @param array<string, mixed> $params Body.
     */
    private function normalize_charge_rule_names(array &$params): void
    {
        $params = RequestText::sanitize($params, array('name', 'internal_name', 'public_title', 'code'));
        if (isset($params['name'])) {
            $params['internal_name'] = $params['internal_name'] ?? $params['name'];
            $params['public_title'] = $params['public_title'] ?? $params['name'];
        }
    }
    /**
     * Next available sort_order for new rules.
     *
     * @param int $property_id Property id.
     */
    private function next_sort_order(int $property_id): int
    {
        $list = $this->charge_rules->find_by_property(new EntityId($property_id), \false);
        $max = -1;
        foreach ($list as $r) {
            if ($r->sort_order() > $max) {
                $max = $r->sort_order();
            }
        }
        return $max + 1;
    }
    /**
     * Resolve base currency for a property.
     *
     * @param Property $property Property aggregate.
     */
    private function property_currency(Property $property): CurrencyCode
    {
        $data = $property->to_api_array();
        $code = isset($data['base_currency']) ? (string) $data['base_currency'] : CurrencyCode::DEFAULT_CURRENCY;
        return new CurrencyCode($code);
    }
    /**
     * Load property or throw 404.
     *
     * @param int $property_id Property id.
     *
     * @return Property
     *
     * @throws PropertyException When property is missing.
     */
    private function require_property_exists(int $property_id): Property
    {
        $prop = $this->properties->find_by_id(new EntityId($property_id));
        if (null === $prop) {
            throw new PropertyException(\esc_html__('Property not found.', 'amelia-stay'), 'ameliastay_property_not_found', 404, array('property_id' => \absint($property_id)));
        }
        return $prop;
    }
    /**
     * Read property id from route or fail validation.
     *
     * @param WP_REST_Request $request Request.
     *
     * @return int
     *
     * @throws PropertyException When property_id is missing or invalid.
     */
    private function require_property_id(WP_REST_Request $request): int
    {
        $pid = $this->get_property_id($request);
        if ($pid < 1) {
            throw new PropertyException(\esc_html__('Invalid property id.', 'amelia-stay'), 'ameliastay_property_invalid_field', 422, array('field' => 'property_id'));
        }
        return $pid;
    }
}
