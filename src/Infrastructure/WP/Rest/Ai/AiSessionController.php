<?php

/**
 * AI setup chat session proxy endpoints.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Rest\Ai;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\AiSetup\Service\AiSetupApplicationService;
use AmeliaStay\Infrastructure\Logger\ChannelLoggerInterface;
use AmeliaStay\Infrastructure\WP\Access\Capabilities;
use AmeliaStay\Infrastructure\WP\Rest\RouteDefinition;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;
/**
 * Admin endpoints under /admin/ai/sessions: open or resume a session and forward chat calls to the
 * platform. The session context and the credential are added server-side; the browser never sees
 * the token, and the service drops body keys it does not allow.
 */
final class AiSessionController extends \AmeliaStay\Infrastructure\WP\Rest\Ai\AbstractAiController
{
    /**
     * @var AiSetupApplicationService
     * @readonly
     */
    private AiSetupApplicationService $setup;
    /**
     * Constructor.
     *
     * @param AiSetupApplicationService   $setup  AI setup service.
     * @param ChannelLoggerInterface|null $logger Logger.
     */
    public function __construct(AiSetupApplicationService $setup, ?ChannelLoggerInterface $logger = null)
    {
        $this->setup = $setup;
        parent::__construct(null, $logger);
    }
    /**
     * {@inheritDoc}
     *
     * @param RouteDefinition $routes Route metadata and deferred callbacks.
     */
    public static function register_route_definitions(RouteDefinition $routes): void
    {
        $routes->register_admin_route('sessions', array('methods' => WP_REST_Server::CREATABLE, 'callback' => $routes->callback('create_session')), Capabilities::MANAGE_SETTINGS);
        $routes->register_admin_route(self::SESSION_ROUTE, array('methods' => WP_REST_Server::READABLE, 'callback' => $routes->callback('get_session')), Capabilities::MANAGE_SETTINGS);
        $forwarded = array('messages' => 'send_message', 'review' => 'review_session', 'confirm' => 'confirm_session', 'reopen' => 'reopen_session');
        foreach ($forwarded as $suffix => $method) {
            $routes->register_admin_route(self::SESSION_ROUTE . '/' . $suffix, array('methods' => WP_REST_Server::CREATABLE, 'callback' => $routes->callback($method)), Capabilities::MANAGE_SETTINGS);
        }
    }
    /**
     * POST /admin/ai/sessions — body `{resume, timezone?}` (resume defaults to true; timezone is
     * the browser's, a suggestion for a site without one); optional `Idempotency-Key` header.
     *
     * @param WP_REST_Request $request Request.
     */
    public function create_session(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(function () use ($request): WP_REST_Response {
            $resume = $request->get_param('resume');
            $timezone = $request->get_param('timezone');
            $key = self::idempotency_key($request, self::json_object($request));
            return $this->platform_response($this->setup->create_session(null === $resume || \rest_sanitize_boolean($resume), $key, \is_string($timezone) ? \sanitize_text_field($timezone) : null));
        }, self::LOG_CHANNEL);
    }
    /**
     * GET /admin/ai/sessions/{id}.
     *
     * @param WP_REST_Request $request Request.
     */
    public function get_session(WP_REST_Request $request): WP_REST_Response
    {
        return $this->forward(AiSetupApplicationService::OPERATION_GET, $request);
    }
    /**
     * POST /admin/ai/sessions/{id}/messages — body `{context_version, message?, action?}`.
     *
     * @param WP_REST_Request $request Request.
     */
    public function send_message(WP_REST_Request $request): WP_REST_Response
    {
        return $this->forward(AiSetupApplicationService::OPERATION_MESSAGES, $request);
    }
    /**
     * POST /admin/ai/sessions/{id}/review.
     *
     * @param WP_REST_Request $request Request.
     */
    public function review_session(WP_REST_Request $request): WP_REST_Response
    {
        return $this->forward(AiSetupApplicationService::OPERATION_REVIEW, $request);
    }
    /**
     * POST /admin/ai/sessions/{id}/confirm — body `{context_version, snapshot_hash}`; the signed
     * plan stays server-side.
     *
     * @param WP_REST_Request $request Request.
     */
    public function confirm_session(WP_REST_Request $request): WP_REST_Response
    {
        return $this->forward(AiSetupApplicationService::OPERATION_CONFIRM, $request);
    }
    /**
     * POST /admin/ai/sessions/{id}/reopen — "Change something" on a confirmed setup: the plugin
     * drops the plan it holds (refused while it is applied, or once it was). No platform call.
     *
     * @param WP_REST_Request $request Request.
     */
    public function reopen_session(WP_REST_Request $request): WP_REST_Response
    {
        return $this->forward(AiSetupApplicationService::OPERATION_REOPEN, $request);
    }
    /**
     * Forward one session call.
     *
     * @param string          $operation AiSetupApplicationService::OPERATION_*.
     * @param WP_REST_Request $request   Request.
     */
    private function forward(string $operation, WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(function () use ($operation, $request): WP_REST_Response {
            $payload = self::json_object($request);
            return $this->platform_response($this->setup->forward($operation, $request->get_param('id'), $payload, self::idempotency_key($request, $payload)));
        }, self::LOG_CHANNEL);
    }
}
