<?php

/**
 * Public AI platform verification endpoint.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Rest\Ai;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\AiSetup\Service\AiSetupApplicationService;
use AmeliaStay\Infrastructure\Logger\ChannelLoggerInterface;
use AmeliaStay\Infrastructure\WP\Rest\Middleware\RateLimiterInterface;
use AmeliaStay\Infrastructure\WP\Rest\RouteDefinition;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;
/**
 * GET /public/ai/verify?nonce=… — PUBLIC and rate limited: fetched by the Melograno AI Platform
 * while this site registers.
 *
 * Answers the bare `{nonce, installation_id}` document the platform reads (no envelope), and only
 * for this site's own pending, unexpired challenge; anything else is a 404.
 */
final class AiVerificationController extends \AmeliaStay\Infrastructure\WP\Rest\Ai\AbstractAiController
{
    /**
     * @var AiSetupApplicationService
     * @readonly
     */
    private AiSetupApplicationService $setup;
    private const RATE_LIMIT_KEY = 'ai_verify';
    /**
     * Constructor.
     *
     * @param AiSetupApplicationService   $setup        AI setup service.
     * @param RateLimiterInterface|null   $rate_limiter Rate limiter.
     * @param ChannelLoggerInterface|null $logger       Logger.
     */
    public function __construct(AiSetupApplicationService $setup, ?RateLimiterInterface $rate_limiter = null, ?ChannelLoggerInterface $logger = null)
    {
        $this->setup = $setup;
        parent::__construct($rate_limiter, $logger);
    }
    /**
     * {@inheritDoc}
     *
     * @param RouteDefinition $routes Route metadata and deferred callbacks.
     */
    public static function register_route_definitions(RouteDefinition $routes): void
    {
        $routes->register_public_route('verify', array('methods' => WP_REST_Server::READABLE, 'callback' => $routes->callback('verify')), \true, self::RATE_LIMIT_KEY);
    }
    /**
     * The verification document, or 404. Never cached.
     *
     * @param WP_REST_Request $request Request.
     */
    public function verify(WP_REST_Request $request): WP_REST_Response
    {
        $response = $this->execute_with_error_handling(function () use ($request): WP_REST_Response {
            $query = $request->get_query_params();
            $document = $this->setup->verification_document($query['nonce'] ?? null);
            if (null === $document) {
                return $this->error('ameliastay_not_found', \__('Not found.', 'amelia-stay'), 404);
            }
            return new WP_REST_Response($document, 200);
        }, self::LOG_CHANNEL);
        $response->header('Cache-Control', 'no-store');
        return $response;
    }
}
