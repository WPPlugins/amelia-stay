<?php

/**
 * Admin payment REST endpoints.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Rest\Payment;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\PaymentException;
use AmeliaStay\Infrastructure\Logger\ChannelLoggerInterface;
use AmeliaStay\Infrastructure\Payment\Connect\ConnectAdministration;
use AmeliaStay\Infrastructure\Payment\Settings\GatewaySettingsService;
use AmeliaStay\Infrastructure\Payment\Square\ApplePay\ApplePayDomains;
use AmeliaStay\Infrastructure\Payment\Square\Connect\SquareConnectService;
use AmeliaStay\Infrastructure\Payment\Square\Connect\SquareTokens;
use AmeliaStay\Infrastructure\WP\Access\Capabilities;
use AmeliaStay\Infrastructure\WP\Rest\AbstractController;
use AmeliaStay\Infrastructure\WP\Rest\RouteDefinition;
use AmeliaStay\Infrastructure\WP\Rest\Middleware\RateLimiter;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;
/**
 * Handles:
 *  GET|PUT|DELETE /admin/payment/properties/{id}/square-settings — Square settings per property; DELETE disconnects the seller.
 *  GET     /admin/payment/properties/{id}/square-connect-url — URL that connects a Square seller through the middleware.
 *  GET     /admin/payment/properties/{id}/square-locations   — the seller's locations that can take card payments.
 *  POST    /admin/payment/properties/{id}/square-apple-pay   — register this site's domain for Apple Pay with the seller.
 *  POST    /admin/bookings/{id}/payments/refund    — manual admin refund.
 *  POST    /admin/payments/{id}/refund             — refund one payment row.
 *
 * Refunds are scoped to the request's property and require the finance capability.
 */
final class PaymentAdminController extends AbstractController
{
    /**
     * @var PaymentRefundAdminHandler
     */
    private \AmeliaStay\Infrastructure\WP\Rest\Payment\PaymentRefundAdminHandler $refund_handler;
    /**
     * @var GatewaySettingsService
     */
    protected GatewaySettingsService $gateway_settings;
    /**
     * @var PaymentAtBookingReader
     */
    private \AmeliaStay\Infrastructure\WP\Rest\Payment\PaymentAtBookingReader $payment_at_booking;
    /**
     * @var SquareConnectService|null
     */
    private ?SquareConnectService $square_connect = null;
    /**
     * @var ApplePayDomains|null
     */
    private ?ApplePayDomains $apple_pay = null;
    use \AmeliaStay\Infrastructure\WP\Rest\Payment\GatewaySettingsActions;
    /**
     * REST base path.
     *
     * @var string
     */
    protected const REST_BASE = 'payment';
    /**
     * Constructor.
     *
     * @param PaymentRefundAdminHandler   $refund_handler     Refund actions.
     * @param GatewaySettingsService      $gateway_settings   Gateway settings reads and writes.
     * @param PaymentAtBookingReader      $payment_at_booking Enabled methods and whether a policy takes payment.
     * @param RateLimiter|null            $rate_limiter       Rate limiter.
     * @param ChannelLoggerInterface|null $logger             Logger.
     * @param SquareConnectService|null   $square_connect     Connects and disconnects Square sellers.
     * @param ApplePayDomains|null        $apple_pay          Apple Pay domain registration of Square sellers.
     */
    public function __construct(\AmeliaStay\Infrastructure\WP\Rest\Payment\PaymentRefundAdminHandler $refund_handler, GatewaySettingsService $gateway_settings, \AmeliaStay\Infrastructure\WP\Rest\Payment\PaymentAtBookingReader $payment_at_booking, ?RateLimiter $rate_limiter = null, ?ChannelLoggerInterface $logger = null, ?SquareConnectService $square_connect = null, ?ApplePayDomains $apple_pay = null)
    {
        $this->refund_handler = $refund_handler;
        $this->gateway_settings = $gateway_settings;
        $this->payment_at_booking = $payment_at_booking;
        $this->square_connect = $square_connect;
        $this->apple_pay = $apple_pay;
        parent::__construct($rate_limiter, $logger);
    }
    /**
     * {@inheritDoc}
     *
     * @param RouteDefinition $routes Route metadata and deferred callbacks.
     */
    public static function register_route_definitions(RouteDefinition $routes): void
    {
        self::register_square_routes($routes);
        $routes->register_admin_route('bookings/(?P<booking_id>[0-9]+)/payments/refund', array('methods' => WP_REST_Server::CREATABLE, 'callback' => $routes->callback('issue_refund'), 'args' => array('booking_id' => array('description' => \__('Booking ID.', 'amelia-stay'), 'type' => 'integer', 'required' => \true, 'validate_callback' => static fn($v) => \is_numeric($v) && (int) $v > 0), 'property_id' => self::property_id_param_schema(\true))), Capabilities::MANAGE_FINANCE);
        $routes->register_admin_route('payments/(?P<payment_id>[0-9]+)/refund', array('methods' => WP_REST_Server::CREATABLE, 'callback' => $routes->callback('issue_payment_refund'), 'args' => array('payment_id' => array('description' => \__('Payment ID.', 'amelia-stay'), 'type' => 'integer', 'required' => \true, 'validate_callback' => static fn($v) => \is_numeric($v) && (int) $v > 0), 'property_id' => self::property_id_param_schema(\true))), Capabilities::MANAGE_FINANCE);
    }
    /**
     * Square settings, the Square connect URL and the seller's locations of a property.
     *
     * @param RouteDefinition $routes Route metadata and deferred callbacks.
     */
    private static function register_square_routes(RouteDefinition $routes): void
    {
        $routes->register_admin_routes('properties/(?P<property_id>[0-9]+)/square-settings', array(array('methods' => WP_REST_Server::READABLE, 'callback' => $routes->callback('get_square_settings')), array('methods' => WP_REST_Server::EDITABLE, 'callback' => $routes->callback('save_square_settings'), 'args' => self::square_settings_args()), array('methods' => WP_REST_Server::DELETABLE, 'callback' => $routes->callback('delete_square_settings'))));
        $routes->register_admin_route('properties/(?P<property_id>[0-9]+)/square-connect-url', array('methods' => WP_REST_Server::READABLE, 'callback' => $routes->callback('get_square_connect_url'), 'args' => array('property_id' => self::property_id_param_schema(\true), 'test_mode' => array('description' => \__('Connect a Square sandbox seller.', 'amelia-stay'), 'type' => 'boolean', 'required' => \true))), Capabilities::MANAGE_SETTINGS);
        $routes->register_admin_route('properties/(?P<property_id>[0-9]+)/square-apple-pay', array('methods' => WP_REST_Server::CREATABLE, 'callback' => $routes->callback('register_square_apple_pay'), 'args' => array('property_id' => self::property_id_param_schema(\true))), Capabilities::MANAGE_SETTINGS);
        $routes->register_admin_route('properties/(?P<property_id>[0-9]+)/square-locations', array('methods' => WP_REST_Server::READABLE, 'callback' => $routes->callback('get_square_locations'), 'args' => array('property_id' => self::property_id_param_schema(\true))), Capabilities::MANAGE_SETTINGS);
    }
    /**
     * Compatibility delegate for modules within the D20 previous-minor window.
     *
     * @param WP_REST_Request $request REST request.
     */
    public function get_payment_at_booking(WP_REST_Request $request): WP_REST_Response
    {
        return (new \AmeliaStay\Infrastructure\WP\Rest\Payment\PaymentAtBookingController($this->payment_at_booking))->get_payment_at_booking($request);
    }
    /**
     * GET /admin/payment/properties/{id}/square-connect-url — middleware URL the admin's browser opens.
     *
     * @param WP_REST_Request $request REST request.
     */
    public function get_square_connect_url(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(fn(): array => array('url' => $this->square()->start_url((int) $request->get_param('property_id'), \true === \filter_var($request->get_param('test_mode'), \FILTER_VALIDATE_BOOLEAN), \get_current_user_id())), 'payment');
    }
    /**
     * GET /admin/payment/properties/{id}/square-locations — locations payments can be taken for.
     *
     * @param WP_REST_Request $request REST request.
     */
    public function get_square_locations(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(function () use ($request) {
            $locations = $this->square()->locations((int) $request->get_param('property_id'));
            if (null === $locations) {
                return $this->error('ameliastay_property_not_found', \__('Property not found.', 'amelia-stay'), 404);
            }
            return array('locations' => $locations);
        }, 'payment');
    }
    /**
     * POST /admin/payment/properties/{id}/square-apple-pay — register the domain again; answers `{apple_pay}`.
     *
     * @param WP_REST_Request $request REST request.
     */
    public function register_square_apple_pay(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(function () use ($request) {
            if (null === $this->apple_pay) {
                return $this->error('ameliastay_square_no_config', \__('Square is not configured.', 'amelia-stay'), 422);
            }
            $status = $this->apple_pay->register_for_property((int) $request->get_param('property_id'));
            if (null === $status) {
                return $this->error('ameliastay_property_not_found', \__('Property not found.', 'amelia-stay'), 404);
            }
            return array('apple_pay' => $status);
        }, 'payment');
    }
    /**
     * GET /admin/payment/properties/{id}/square-settings — settings and the connected seller.
     *
     * @param WP_REST_Request $request REST request.
     */
    public function get_square_settings(WP_REST_Request $request): WP_REST_Response
    {
        return $this->read_gateway_settings('square', $request);
    }
    /**
     * PUT /admin/payment/properties/{id}/square-settings — partial save of `enabled` and `location_id`.
     *
     * @param WP_REST_Request $request REST request.
     */
    public function save_square_settings(WP_REST_Request $request): WP_REST_Response
    {
        $unknown = self::unknown_square_field($request);
        if (null !== $unknown) {
            return $this->error(
                'ameliastay_unsupported_field',
                /* translators: %s: request field name. */
                \sprintf(\__('This request contains a field that is not supported: %s.', 'amelia-stay'), $unknown),
                400,
                array(),
                array('field' => $unknown)
            );
        }
        return $this->save_gateway_settings('square', $request);
    }
    /**
     * First body field, JSON or form, that is no Square setting.
     *
     * @param WP_REST_Request $request REST request.
     */
    private static function unknown_square_field(WP_REST_Request $request): ?string
    {
        $known = \array_merge(array('property_id'), \array_keys(self::square_settings_args()));
        $sent = \array_merge(\array_keys((array) $request->get_json_params()), \array_keys($request->get_body_params()));
        foreach (\array_diff(\array_map('strval', $sent), $known) as $name) {
            // A form post may carry WordPress's own `_wpnonce` and `_method`.
            if (strncmp($name, '_', strlen('_')) !== 0) {
                return \sanitize_key($name);
            }
        }
        return null;
    }
    /**
     * DELETE /admin/payment/properties/{id}/square-settings — disconnect the Square seller and switch Square off.
     *
     * The answer carries the settings and `disconnect`: `disconnected`, or `not_bound` when
     * Square did not confirm the revoke and the seller may still have to remove the app in
     * the Square dashboard.
     *
     * @param WP_REST_Request $request REST request.
     */
    public function delete_square_settings(WP_REST_Request $request): WP_REST_Response
    {
        return $this->disconnect_gateway('square', $request, fn(int $property_id): ?string => $this->square()->disconnect($property_id), SquareTokens::FAILED, 'ameliastay_square_disconnect_failed', \__('Square could not be disconnected right now. Try again in a minute.', 'amelia-stay'));
    }
    /**
     * The Square connect service.
     *
     * @throws PaymentException When Square is not wired.
     */
    private function square(): SquareConnectService
    {
        if (null === $this->square_connect) {
            throw new PaymentException(\esc_html__('Square is not configured.', 'amelia-stay'), 'ameliastay_square_no_config', 422);
        }
        return $this->square_connect;
    }
    /**
     * POST /admin/payment/bookings/{id}/payments/refund — admin-initiated refund.
     *
     * @param WP_REST_Request $request REST request.
     *
     * @return WP_REST_Response
     */
    public function issue_refund(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(function () use ($request) {
            return $this->refund_handler->refund_booking($this->get_property_id($request), (int) $request->get_param('booking_id'));
        }, 'payment');
    }
    /**
     * POST /admin/payment/payments/{id}/refund — refund one payment row.
     *
     * @param WP_REST_Request $request REST request.
     */
    public function issue_payment_refund(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(function () use ($request) {
            return $this->refund_handler->refund_payment($this->get_property_id($request), (int) $request->get_param('payment_id'));
        }, 'payment');
    }
    /**
     * Body fields of the Square settings PUT endpoint.
     *
     * @return array<string,mixed>
     */
    private static function square_settings_args(): array
    {
        return array('enabled' => self::settings_arg(\__('Enable Square for new bookings; requires a connected seller and a location in the property currency. Omit to keep the saved flag.', 'amelia-stay')), 'location_id' => self::settings_arg(\__('Square location payments are taken for. Omit to keep the saved location.', 'amelia-stay')));
    }
}
