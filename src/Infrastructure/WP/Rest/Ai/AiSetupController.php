<?php

/**
 * AI setup status, consent and registration endpoints.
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
 * Admin endpoints under /admin/ai: status, register (consent + registration) and consent/decline.
 */
final class AiSetupController extends \AmeliaStay\Infrastructure\WP\Rest\Ai\AbstractAiController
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
        $routes->register_admin_route('status', array('methods' => WP_REST_Server::READABLE, 'callback' => $routes->callback('status')), Capabilities::MANAGE_SETTINGS);
        $routes->register_admin_route('register', array('methods' => WP_REST_Server::CREATABLE, 'callback' => $routes->callback('register')), Capabilities::MANAGE_SETTINGS);
        $routes->register_admin_route('consent/decline', array('methods' => WP_REST_Server::CREATABLE, 'callback' => $routes->callback('decline_consent')), Capabilities::MANAGE_SETTINGS);
    }
    /**
     * GET /admin/ai/status — never contacts the platform before consent.
     */
    public function status(): WP_REST_Response
    {
        return $this->execute_with_error_handling(fn(): WP_REST_Response => $this->success($this->setup->status()), self::LOG_CHANNEL);
    }
    /**
     * POST /admin/ai/register — body `{terms_version}`; data `{registered, plan, installation_id}`.
     *
     * @param WP_REST_Request $request Request.
     */
    public function register(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(fn(): WP_REST_Response => $this->platform_response($this->setup->register($request->get_param('terms_version'))), self::LOG_CHANNEL);
    }
    /**
     * POST /admin/ai/consent/decline — the welcome page stops offering the AI setup.
     */
    public function decline_consent(): WP_REST_Response
    {
        return $this->execute_with_error_handling(function (): WP_REST_Response {
            $this->setup->decline_consent();
            return $this->success(array('declined' => \true));
        }, self::LOG_CHANNEL);
    }
}
