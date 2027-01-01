<?php

/**
 * REST controller for booking policies (admin, property-scoped).
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\WP\Rest\Finance\BookingPolicy;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Finance\Service\BookingPolicyAdminService;
use AmeliaStay\Domain\Exception\FinanceException;
use AmeliaStay\Domain\Exception\PropertyException;
use AmeliaStay\Domain\Finance\Entity\CancellationPolicy;
use AmeliaStay\Domain\Finance\Repository\CancellationPolicyRepositoryInterface;
use AmeliaStay\Domain\Property\Entity\Property;
use AmeliaStay\Domain\Property\Repository\PropertyRepositoryInterface;
use AmeliaStay\Domain\Shared\ValueObject\CurrencyCode;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
use AmeliaStay\Infrastructure\Logger\ChannelLoggerInterface;
use AmeliaStay\Infrastructure\WP\Access\Capabilities;
use AmeliaStay\Infrastructure\WP\Rest\AbstractController;
use AmeliaStay\Infrastructure\WP\Rest\RouteDefinition;
use AmeliaStay\Infrastructure\WP\Rest\Middleware\RateLimiter;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;
/**
 * Admin booking policy endpoints.
 */
final class BookingPolicyController extends AbstractController
{
    /**
     * REST base segment (property-scoped routes add property_id in path).
     *
     * @var string
     */
    protected const REST_BASE = 'booking-policies';
    /**
     * Policies repository.
     *
     * @var CancellationPolicyRepositoryInterface
     */
    private CancellationPolicyRepositoryInterface $policies;
    /**
     * Properties repository.
     *
     * @var PropertyRepositoryInterface
     */
    private PropertyRepositoryInterface $properties;
    /**
     * Default-aware delete and set-default operations.
     *
     * @var BookingPolicyAdminService
     */
    private BookingPolicyAdminService $admin;
    /**
     * Constructor.
     *
     * @param CancellationPolicyRepositoryInterface $policies     Policies.
     * @param PropertyRepositoryInterface           $properties   Properties.
     * @param BookingPolicyAdminService|null        $admin        Default-aware admin operations.
     * @param RateLimiter|null                      $rate_limiter Optional limiter.
     * @param ChannelLoggerInterface|null           $logger       Optional logger.
     */
    public function __construct(CancellationPolicyRepositoryInterface $policies, PropertyRepositoryInterface $properties, ?BookingPolicyAdminService $admin = null, ?RateLimiter $rate_limiter = null, ?ChannelLoggerInterface $logger = null)
    {
        parent::__construct($rate_limiter, $logger);
        $this->policies = $policies;
        $this->properties = $properties;
        $this->admin = $admin ?? new BookingPolicyAdminService($policies);
    }
    /**
     * Register routes under /admin/properties/{property_id}/booking-policies.
     *
     * @param RouteDefinition $routes Route metadata and deferred callbacks.
     */
    public static function register_route_definitions(RouteDefinition $routes): void
    {
        $cap = Capabilities::MANAGE_SETTINGS;
        $ns = $routes->namespace;
        $base = '/admin/properties/(?P<property_id>[\d]+)/booking-policies';
        \register_rest_route($ns, $base, array(array('methods' => WP_REST_Server::READABLE, 'callback' => $routes->callback('list_policies'), 'permission_callback' => function (WP_REST_Request $request) use ($cap, $routes) {
            return $routes->check_admin_permission(current_user_can(Capabilities::MANAGE_RATES) ? Capabilities::MANAGE_RATES : $cap, $request);
        }, 'args' => array('property_id' => self::property_id_param_schema(\true))), array('methods' => WP_REST_Server::CREATABLE, 'callback' => $routes->callback('create_policy'), 'permission_callback' => function (WP_REST_Request $request) use ($cap, $routes) {
            return $routes->check_admin_permission($cap, $request);
        }, 'args' => array('property_id' => self::property_id_param_schema(\true)))));
        \register_rest_route($ns, $base . '/(?P<id>[\d]+)', array(array('methods' => WP_REST_Server::READABLE, 'callback' => $routes->callback('get_policy'), 'permission_callback' => function (WP_REST_Request $request) use ($cap, $routes) {
            return $routes->check_admin_permission($cap, $request);
        }, 'args' => array('property_id' => self::property_id_param_schema(\true), 'id' => array('description' => \__('Cancellation policy id.', 'amelia-stay'), 'type' => 'integer', 'required' => \true))), array('methods' => WP_REST_Server::EDITABLE, 'callback' => $routes->callback('update_policy'), 'permission_callback' => function (WP_REST_Request $request) use ($cap, $routes) {
            return $routes->check_admin_permission($cap, $request);
        }, 'args' => array('property_id' => self::property_id_param_schema(\true), 'id' => array('type' => 'integer', 'required' => \true))), array('methods' => WP_REST_Server::DELETABLE, 'callback' => $routes->callback('delete_policy'), 'permission_callback' => function (WP_REST_Request $request) use ($cap, $routes) {
            return $routes->check_admin_permission($cap, $request);
        }, 'args' => array('property_id' => self::property_id_param_schema(\true), 'id' => array('type' => 'integer', 'required' => \true)))));
        self::register_action_routes($routes, $ns, $base, $cap);
    }
    /**
     * Register set-default and preview-refund action routes.
     *
     * @param RouteDefinition $routes Route metadata and deferred callbacks.
     * @param string          $ns     REST namespace.
     * @param string          $base   Collection route base.
     * @param string          $cap    Required capability.
     */
    private static function register_action_routes(RouteDefinition $routes, string $ns, string $base, string $cap): void
    {
        \register_rest_route($ns, $base . '/(?P<id>[\d]+)/default', array(array('methods' => WP_REST_Server::CREATABLE, 'callback' => $routes->callback('set_default_policy'), 'permission_callback' => function (WP_REST_Request $request) use ($cap, $routes) {
            return $routes->check_admin_permission($cap, $request);
        }, 'args' => array('property_id' => self::property_id_param_schema(\true), 'id' => array('type' => 'integer', 'required' => \true)))));
        \register_rest_route($ns, $base . '/preview-refund', array(array('methods' => WP_REST_Server::CREATABLE, 'callback' => $routes->callback('preview_refund'), 'permission_callback' => function (WP_REST_Request $request) use ($cap, $routes) {
            return $routes->check_admin_permission($cap, $request);
        }, 'args' => array('property_id' => self::property_id_param_schema(\true)))));
    }
    /**
     * GET collection.
     *
     * @param WP_REST_Request $request Request with property_id route arg.
     */
    public function list_policies(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(function () use ($request) {
            $property_id = $this->require_property_id($request);
            $this->require_property_exists($property_id);
            $list = $this->policies->find_by_property(new EntityId($property_id));
            $out = array();
            foreach ($list as $p) {
                $out[] = $p->to_array();
            }
            return $out;
        }, 'rest');
    }
    /**
     * GET single.
     *
     * @param WP_REST_Request $request Request with property_id and id route args.
     */
    public function get_policy(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(function () use ($request) {
            $property_id = $this->require_property_id($request);
            $this->require_property_exists($property_id);
            $id = (int) $request->get_param('id');
            $policy = $this->policies->find_by_id(new EntityId($property_id), new EntityId($id));
            if (null === $policy) {
                throw new FinanceException(\esc_html__('Cancellation policy not found.', 'amelia-stay'), 'ameliastay_finance_policy_not_found', 404, array('policy_id' => \absint($id)));
            }
            return $policy->to_array();
        }, 'rest');
    }
    /**
     * POST create.
     *
     * @param WP_REST_Request $request Request with JSON body and property_id route arg.
     */
    public function create_policy(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(function () use ($request) {
            $property_id = $this->require_property_id($request);
            $this->require_property_exists($property_id);
            $params = $request->get_json_params();
            $aggregate = \AmeliaStay\Infrastructure\WP\Rest\Finance\BookingPolicy\BookingPolicyPayloadParser::policy_from_body($params, new EntityId($property_id), null);
            $saved = $this->policies->create_with_default($aggregate);
            return $this->success($saved->to_array(), 201);
        }, 'rest');
    }
    /**
     * PUT update.
     *
     * @param WP_REST_Request $request Request with JSON body, property_id, and id route args.
     */
    public function update_policy(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(function () use ($request) {
            $property_id = $this->require_property_id($request);
            $this->require_property_exists($property_id);
            $id = (int) $request->get_param('id');
            $existing = $this->policies->find_by_id(new EntityId($property_id), new EntityId($id));
            if (null === $existing) {
                throw new FinanceException(\esc_html__('Cancellation policy not found.', 'amelia-stay'), 'ameliastay_finance_policy_not_found', 404, array('policy_id' => \absint($id)));
            }
            $params = $request->get_json_params();
            $aggregate = \AmeliaStay\Infrastructure\WP\Rest\Finance\BookingPolicy\BookingPolicyPayloadParser::policy_from_body($params, new EntityId($property_id), new EntityId($id));
            $saved = $this->policies->save($aggregate);
            return $this->success($saved->to_array(), 200);
        }, 'rest');
    }
    /**
     * DELETE.
     *
     * @param WP_REST_Request $request Request with property_id and id route args.
     */
    public function delete_policy(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(function () use ($request) {
            $property_id = $this->require_property_id($request);
            $this->require_property_exists($property_id);
            $this->admin->delete($property_id, (int) $request->get_param('id'));
            return $this->success(array('deleted' => \true), 200);
        }, 'rest');
    }
    /**
     * POST {id}/default — make the policy the property default; returns the updated list.
     *
     * @param WP_REST_Request $request Request with property_id and id route args.
     */
    public function set_default_policy(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(function () use ($request) {
            $property_id = $this->require_property_id($request);
            $this->require_property_exists($property_id);
            $out = array();
            foreach ($this->admin->set_default($property_id, (int) $request->get_param('id')) as $policy) {
                $out[] = $policy->to_array();
            }
            return $out;
        }, 'rest');
    }
    /**
     * POST preview-refund (mode id or inline).
     *
     * @param WP_REST_Request $request Request with JSON body and property_id route arg.
     */
    public function preview_refund(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(function () use ($request) {
            $property_id = $this->require_property_id($request);
            $property = $this->require_property_exists($property_id);
            $currency = $this->property_currency($property);
            $params = $request->get_json_params();
            $params = \is_array($params) ? $params : array();
            $policy = $this->preview_policy_from_params($property_id, $params);
            $input = \AmeliaStay\Infrastructure\WP\Rest\Finance\BookingPolicy\CancellationPreviewRequestParser::parse($params, $currency);
            return $policy->calculate_settlement($input['basis'], $input['paid'], $input['days'])->to_array();
        }, 'rest');
    }
    /**
     * Resolve policy aggregate for preview from mode id or inline.
     *
     * @param int                  $property_id Property id.
     * @param array<string, mixed> $params      JSON body.
     *
     * @throws FinanceException When mode or payload is invalid or policy is missing.
     */
    private function preview_policy_from_params(int $property_id, array $params): CancellationPolicy
    {
        $mode = isset($params['mode']) ? (string) $params['mode'] : '';
        if ('' === $mode) {
            throw new FinanceException(\esc_html__('Preview mode is required.', 'amelia-stay'), 'ameliastay_finance_invalid_field', 422, array('field' => 'mode'));
        }
        if ('id' === $mode) {
            return $this->preview_policy_from_saved_id($property_id, $params);
        }
        if ('inline' === $mode) {
            return $this->preview_policy_from_inline_body($property_id, $params);
        }
        throw new FinanceException(\esc_html__('Invalid preview mode.', 'amelia-stay'), 'ameliastay_finance_invalid_field', 422, array('field' => 'mode'));
    }
    /**
     * Preview using persisted policy id.
     *
     * @param int                  $property_id Property id.
     * @param array<string, mixed> $params      JSON body.
     *
     * @throws FinanceException When arguments are invalid or policy is missing.
     */
    private function preview_policy_from_saved_id(int $property_id, array $params): CancellationPolicy
    {
        $has_policy_id = isset($params['policy_id']) && '' !== (string) $params['policy_id'];
        $has_inline = isset($params['policy']) && \is_array($params['policy']);
        if ($has_inline) {
            throw new FinanceException(\esc_html__('Cannot combine policy_id with inline policy payload.', 'amelia-stay'), 'ameliastay_finance_invalid_field', 422, array('field' => 'policy'));
        }
        if (!$has_policy_id) {
            throw new FinanceException(\esc_html__('policy_id is required for mode id.', 'amelia-stay'), 'ameliastay_finance_invalid_field', 422, array('field' => 'policy_id'));
        }
        $pid = \AmeliaStay\Infrastructure\WP\Rest\Finance\BookingPolicy\BookingPolicyPreviewIdValidator::assert_positive_policy_id($params['policy_id']);
        $pol = $this->policies->find_by_id(new EntityId($property_id), new EntityId($pid));
        if (null === $pol) {
            throw new FinanceException(\esc_html__('Cancellation policy not found.', 'amelia-stay'), 'ameliastay_finance_policy_not_found', 404, array('policy_id' => \absint($pid)));
        }
        return $pol;
    }
    /**
     * Preview using unsaved inline policy object.
     *
     * @param int                  $property_id Property id.
     * @param array<string, mixed> $params      JSON body.
     *
     * @throws FinanceException When arguments are invalid.
     */
    private function preview_policy_from_inline_body(int $property_id, array $params): CancellationPolicy
    {
        $has_policy_id = isset($params['policy_id']) && '' !== (string) $params['policy_id'];
        $has_inline = isset($params['policy']) && \is_array($params['policy']);
        if ($has_policy_id) {
            throw new FinanceException(\esc_html__('Cannot combine policy_id with inline policy payload.', 'amelia-stay'), 'ameliastay_finance_invalid_field', 422, array('field' => 'policy_id'));
        }
        if (!$has_inline) {
            throw new FinanceException(\esc_html__('policy object is required for mode inline.', 'amelia-stay'), 'ameliastay_finance_invalid_field', 422, array('field' => 'policy'));
        }
        return \AmeliaStay\Infrastructure\WP\Rest\Finance\BookingPolicy\BookingPolicyPayloadParser::policy_from_inline_preview($params['policy'], new EntityId($property_id));
    }
    /**
     * Resolve base currency for a property.
     *
     * @param Property $property Property aggregate.
     */
    private function property_currency(Property $property): CurrencyCode
    {
        $data = $property->to_api_array();
        $code = isset($data['base_currency']) ? (string) $data['base_currency'] : 'USD';
        return new CurrencyCode($code);
    }
    /**
     * Load property or throw 404.
     *
     * @param int $property_id Property id.
     *
     * @return Property Property entity.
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
