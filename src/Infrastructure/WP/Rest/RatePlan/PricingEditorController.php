<?php

/**
 * Explicit pricing preview and commit routes.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Rest\RatePlan;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\RatePlan\Service\PricingEditorService;
use AmeliaStay\Infrastructure\WP\Rest\AbstractController;
use AmeliaStay\Infrastructure\WP\Rest\RouteDefinition;
use AmeliaStay\Infrastructure\WP\Rest\RatePlan\Support\PricingEditRequest;
use AmeliaStay\Infrastructure\WP\Access\Capabilities;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;
/**
 * Previews and saves an edit of the rate calendar: the price and availability rules of the named dates and
 * accommodation types (`rates/date`), or the price a derived rate plan has on one date (`rates/override`).
 *
 * A preview never writes, while a commit requires an explicit precondition.
 */
final class PricingEditorController extends AbstractController
{
    /**
     * @var PricingEditorService
     */
    private PricingEditorService $editor;
    /**
     * Constructor.
     *
     * @param PricingEditorService $editor Application editor.
     */
    public function __construct(PricingEditorService $editor)
    {
        $this->editor = $editor;
        parent::__construct();
    }
    /**
     * Register the date and derived override routes.
     *
     * @param RouteDefinition $routes Route metadata and deferred callbacks.
     */
    public static function register_route_definitions(RouteDefinition $routes): void
    {
        foreach (array('override', 'date') as $mode) {
            foreach (array('preview', 'commit') as $action) {
                register_rest_route($routes->namespace, '/admin/properties/(?P<property_id>[\d]+)/rates/' . $mode . '/' . $action, array('methods' => WP_REST_Server::CREATABLE, 'callback' => $routes->callback($action), 'permission_callback' => fn(WP_REST_Request $request) => $routes->check_admin_permission(Capabilities::MANAGE_RATES, $request), 'args' => array('property_id' => self::property_id_param_schema(\true))));
            }
        }
    }
    /**
     * Preview a price and rule edit, an explicit override or a restore.
     *
     * @param WP_REST_Request $request Request.
     * @return WP_REST_Response
     */
    public function preview(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(fn() => $this->editor->preview((int) $request->get_param('property_id'), $this->command($request)), 'rest:pricing:preview');
    }
    /**
     * Commit the user-confirmed preview.
     *
     * @param WP_REST_Request $request Request.
     * @return WP_REST_Response
     */
    public function commit(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(function () use ($request): array {
            $body = (array) $request->get_json_params();
            return $this->editor->commit((int) $request->get_param('property_id'), $this->command($request), is_string($body['revision'] ?? null) ? $body['revision'] : '', is_string($body['operation_id'] ?? null) ? $body['operation_id'] : '');
        }, 'rest:pricing:commit');
    }
    /**
     * Normalize by the registered route, never by client-supplied operation mode.
     *
     * @param WP_REST_Request $request Request.
     * @return array<string, mixed>
     */
    private function command(WP_REST_Request $request): array
    {
        $body = (array) $request->get_json_params();
        return strpos($request->get_route(), '/rates/date/') !== \false ? (new PricingEditRequest())->date($body) : (new PricingEditRequest())->override($body);
    }
}
