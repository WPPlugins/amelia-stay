<?php

/**
 * Property-scoped rate-plan setup and draft preview endpoints.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Rest\RatePlan;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\RatePlan\Service\RatePlanDraftPreview;
use AmeliaStay\Application\RatePlan\Service\RatePlanSetupService;
use AmeliaStay\Domain\RatePlan\Repository\RatePlanSetupRepositoryInterface;
use AmeliaStay\Infrastructure\WP\Rest\AbstractController;
use AmeliaStay\Infrastructure\WP\Rest\RouteDefinition;
use AmeliaStay\Infrastructure\WP\Rest\RatePlan\Support\RatePlanPayloadBuilder;
use AmeliaStay\Infrastructure\WP\Access\Capabilities;
use WP_REST_Request;
use WP_REST_Response;
/** Existing CRUD stays compatible; setup is an explicit separate resource. */
final class RatePlanSetupController extends AbstractController
{
    /**
     * @var RatePlanSetupService
     */
    private RatePlanSetupService $setups;
    /**
     * @var RatePlanSetupRepositoryInterface
     */
    private RatePlanSetupRepositoryInterface $records;
    /**
     * @var RatePlanDraftPreview
     */
    private RatePlanDraftPreview $preview;
    /**
     * @var RatePlanPayloadBuilder|null
     */
    private ?RatePlanPayloadBuilder $plans = null;
    /**
     * Constructor.
     *
     * @param RatePlanSetupService             $setups Setup workflow.
     * @param RatePlanSetupRepositoryInterface $records Setup summaries.
     * @param RatePlanDraftPreview             $preview Read-only calculator.
     * @param RatePlanPayloadBuilder|null      $plans   Plan body mapper; the core fields when omitted.
     */
    public function __construct(RatePlanSetupService $setups, RatePlanSetupRepositoryInterface $records, RatePlanDraftPreview $preview, ?RatePlanPayloadBuilder $plans = null)
    {
        $this->setups = $setups;
        $this->records = $records;
        $this->preview = $preview;
        $this->plans = $plans;
        parent::__construct();
    }
    /**
     * Register additive routes.
     *
     * @param RouteDefinition $routes Route metadata and deferred callbacks.
     */
    public static function register_route_definitions(RouteDefinition $routes): void
    {
        $base = '/admin/properties/(?P<property_id>[\d]+)/rate-plans';
        foreach (array('/setup' => 'GET,POST', '/preview' => 'POST', '/(?P<id>[\d]+)/setup' => 'GET,PUT', '/(?P<id>[\d]+)/setup/preview' => 'POST', '/(?P<id>[\d]+)/setup/commit' => 'POST') as $suffix => $methods) {
            register_rest_route($routes->namespace, $base . $suffix, array('methods' => $methods, 'callback' => $routes->callback('handle'), 'permission_callback' => fn(WP_REST_Request $request) => $routes->check_admin_permission(Capabilities::MANAGE_RATES, $request), 'args' => array_merge(array('property_id' => self::property_id_param_schema(\true)), strpos($suffix, '(?P<id>') !== \false ? array('id' => self::id_param_schema()) : array(), self::body_schema())));
        }
    }
    /**
     * Validate JSON types before the domain validates workflow semantics.
     *
     * @return array<string, array<string, mixed>>
     */
    private static function body_schema(): array
    {
        return array('plan' => array('type' => 'object'), 'coverage' => array('type' => array('object', 'null')), 'operation_id' => array('type' => 'string', 'pattern' => '^[a-zA-Z0-9_-]{8,64}$'), 'version' => array('type' => 'integer', 'minimum' => 0), 'revision' => array('type' => 'string', 'minLength' => 1), 'from' => array('type' => 'string'), 'through' => array('type' => 'string'));
    }
    /**
     * Keep all responses in the existing API envelope.
     *
     * @param WP_REST_Request $request Request.
     * @return WP_REST_Response
     */
    public function handle(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(fn(): array => $this->dispatch($request), 'rest:rate-plan-setup');
    }
    /**
     * Dispatch only registered route/method combinations.
     *
     * @param WP_REST_Request $request Request.
     * @return array<string, mixed>|list<array<string, mixed>>
     */
    private function dispatch(WP_REST_Request $request): array
    {
        $property_id = (int) $request->get_url_params()['property_id'];
        $plan_id = (int) ($request->get_url_params()['id'] ?? 0);
        $body = (array) $request->get_json_params();
        if ($plan_id > 0) {
            return $this->item($request, $property_id, $plan_id, $body);
        }
        if ('GET' === $request->get_method()) {
            return $this->records->summaries($property_id);
        }
        $payload = ($this->plans ?? new RatePlanPayloadBuilder())->build_create_payload((array) ($body['plan'] ?? array()));
        if (substr_compare($request->get_route(), '/preview', -strlen('/preview')) === 0) {
            return $this->preview->preview($property_id, $payload, $body);
        }
        return $this->setups->create($property_id, $payload, isset($body['coverage']) ? (array) $body['coverage'] : null, (string) ($body['operation_id'] ?? ''));
    }
    /**
     * Operate on one existing property-owned plan.
     *
     * @param WP_REST_Request      $request Request.
     * @param int                  $property_id Property scope.
     * @param int                  $plan_id Plan identifier.
     * @param array<string, mixed> $body Request body.
     * @return array<string, mixed>
     */
    private function item(WP_REST_Request $request, int $property_id, int $plan_id, array $body): array
    {
        if ('GET' === $request->get_method()) {
            return $this->setups->read($property_id, $plan_id);
        }
        if ('PUT' === $request->get_method()) {
            return $this->setups->update($property_id, $plan_id, $body);
        }
        if (substr_compare($request->get_route(), '/preview', -strlen('/preview')) === 0) {
            return $this->setups->preview($property_id, $plan_id);
        }
        return $this->setups->commit($property_id, $plan_id, $body);
    }
}
