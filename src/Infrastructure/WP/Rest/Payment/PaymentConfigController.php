<?php

/**
 * Core public payment configuration.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Rest\Payment;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\Payment\PublicPaymentConfig;
use AmeliaStay\Infrastructure\Logger\ChannelLoggerInterface;
use AmeliaStay\Infrastructure\WP\Rest\AbstractController;
use AmeliaStay\Infrastructure\WP\Rest\Middleware\RateLimiterInterface;
use AmeliaStay\Infrastructure\WP\Rest\RouteDefinition;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;
/** Available even when no online gateway is registered. */
final class PaymentConfigController extends AbstractController
{
    /**
     * @var PublicPaymentConfig
     */
    private PublicPaymentConfig $payment_config;
    /** Rate-limit bucket of the path. */
    public const RATE_LIMIT_KEY = 'payment_config';
    /**
     * Constructor.
     *
     * @param PublicPaymentConfig         $payment_config Core checkout configuration.
     * @param RateLimiterInterface|null   $rate_limiter   Rate limiter of the public routes.
     * @param ChannelLoggerInterface|null $logger         Logger.
     */
    public function __construct(PublicPaymentConfig $payment_config, ?RateLimiterInterface $rate_limiter = null, ?ChannelLoggerInterface $logger = null)
    {
        $this->payment_config = $payment_config;
        parent::__construct($rate_limiter, $logger);
    }
    /**
     * Register the core path.
     *
     * @param RouteDefinition $routes Deferred core controller.
     */
    public static function register_route_definitions(RouteDefinition $routes): void
    {
        $routes->register_public_route('payment-config', array('methods' => WP_REST_Server::READABLE, 'callback' => $routes->callback('payment_config'), 'args' => array('property_id' => array('description' => \__('Property ID.', 'amelia-stay'), 'type' => 'integer', 'required' => \true, 'validate_callback' => static fn($v) => \is_numeric($v) && (int) $v > 0))), \true, self::RATE_LIMIT_KEY);
    }
    /**
     * GET /public/payment-config — enabled payment methods and property currency.
     *
     * @param WP_REST_Request $request REST request.
     *
     * @return WP_REST_Response
     */
    public function payment_config(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(function () use ($request) {
            $config = $this->payment_config->for_property((int) $request->get_param('property_id'));
            return $config ?? $this->error('ameliastay_property_not_found', \__('Property not found.', 'amelia-stay'), 404);
        }, 'payment');
    }
}
