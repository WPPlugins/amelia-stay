<?php

/**
 * AI setup apply endpoint.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Rest\Ai;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\AiSetup\Service\AiPlanApplyService;
use AmeliaStay\Infrastructure\Logger\ChannelLoggerInterface;
use AmeliaStay\Infrastructure\WP\Access\Capabilities;
use AmeliaStay\Infrastructure\WP\Rest\RouteDefinition;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;
/**
 * POST /admin/ai/sessions/{id}/apply — applies the confirmed plan stored server-side for this
 * session; the browser only names it by `plan_id`.
 */
final class AiApplyController extends \AmeliaStay\Infrastructure\WP\Rest\Ai\AbstractAiController
{
    /**
     * @var AiPlanApplyService
     * @readonly
     */
    private AiPlanApplyService $apply;
    /**
     * Constructor.
     *
     * @param AiPlanApplyService          $apply  Apply service.
     * @param ChannelLoggerInterface|null $logger Logger.
     */
    public function __construct(AiPlanApplyService $apply, ?ChannelLoggerInterface $logger = null)
    {
        $this->apply = $apply;
        parent::__construct(null, $logger);
    }
    /**
     * {@inheritDoc}
     *
     * @param RouteDefinition $routes Route metadata and deferred callbacks.
     */
    public static function register_route_definitions(RouteDefinition $routes): void
    {
        $routes->register_admin_route(self::SESSION_ROUTE . '/apply', array('methods' => WP_REST_Server::CREATABLE, 'callback' => $routes->callback('apply_plan')), Capabilities::MANAGE_SETTINGS);
    }
    /**
     * POST /admin/ai/sessions/{id}/apply — body `{plan_id}`; data is the apply receipt.
     *
     * @param WP_REST_Request $request Request.
     */
    public function apply_plan(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(fn(): WP_REST_Response => $this->platform_response($this->apply->apply($request->get_param('id'), $request->get_param('plan_id'))), self::LOG_CHANNEL);
    }
}
