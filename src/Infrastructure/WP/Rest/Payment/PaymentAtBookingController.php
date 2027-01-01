<?php

/**
 * Core payment-at-booking settings read endpoint.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Rest\Payment;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\WP\Access\Capabilities;
use AmeliaStay\Infrastructure\WP\Rest\AbstractController;
use AmeliaStay\Infrastructure\WP\Rest\RouteDefinition;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;
/** Reads core policies and contributed checkout options without a gateway controller. */
final class PaymentAtBookingController extends AbstractController
{
    /**
     * @var PaymentAtBookingReader
     */
    private \AmeliaStay\Infrastructure\WP\Rest\Payment\PaymentAtBookingReader $payment_at_booking;
    /**
     * Existing gateway-neutral REST base, retained permanently; no alias needed.
     *
     * @var string
     */
    protected const REST_BASE = 'payment';
    /**
     * Constructor.
     *
     * @param PaymentAtBookingReader $payment_at_booking Core payment settings reader.
     */
    public function __construct(\AmeliaStay\Infrastructure\WP\Rest\Payment\PaymentAtBookingReader $payment_at_booking)
    {
        $this->payment_at_booking = $payment_at_booking;
        parent::__construct();
    }
    /**
     * Register the unchanged admin path, permissions and arguments.
     *
     * @param RouteDefinition $routes Deferred core controller.
     */
    public static function register_route_definitions(RouteDefinition $routes): void
    {
        $routes->register_admin_route('properties/(?P<property_id>[0-9]+)/payment-at-booking', array('methods' => WP_REST_Server::READABLE, 'callback' => $routes->callback('get_payment_at_booking'), 'args' => array('property_id' => self::property_id_param_schema(\true))), Capabilities::MANAGE_SETTINGS);
    }
    /**
     * GET the effective payment methods and whether an in-use policy takes payment.
     *
     * @param WP_REST_Request $request Property-scoped request.
     */
    public function get_payment_at_booking(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(function () use ($request) {
            global $wpdb;
            $answer = $this->payment_at_booking->read($wpdb, (int) $request->get_param('property_id'));
            if (null === $answer) {
                return $this->error('ameliastay_property_not_found', \__('Property not found.', 'amelia-stay'), 404);
            }
            return $answer;
        }, 'payment');
    }
}
