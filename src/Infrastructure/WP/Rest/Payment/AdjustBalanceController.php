<?php

/**
 * Staff write-off of what a booking owes.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Rest\Payment;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Payment\DTO\AdjustBalanceRequest;
use AmeliaStay\Application\Payment\Service\AdjustBalanceService;
use AmeliaStay\Infrastructure\WP\Access\Capabilities;
use AmeliaStay\Infrastructure\WP\Rest\AbstractController;
use AmeliaStay\Infrastructure\WP\Rest\RouteDefinition;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;
/**
 * Booking-drawer entry point of AMST-159 (the Transactions page uses /admin/transactions/{id}/adjust-balance):
 *  POST /admin/bookings/{id}/adjust-balance — reduce the balance due with a required reason.
 */
final class AdjustBalanceController extends AbstractController
{
    /**
     * @var AdjustBalanceService
     * @readonly
     */
    private AdjustBalanceService $adjustments;
    /**
     * REST base.
     *
     * @var string
     */
    protected const REST_BASE = 'bookings';
    /**
     * Constructor.
     *
     * @param AdjustBalanceService $adjustments Balance adjustment workflow.
     */
    public function __construct(AdjustBalanceService $adjustments)
    {
        $this->adjustments = $adjustments;
        parent::__construct();
    }
    /**
     * {@inheritDoc}
     *
     * @param RouteDefinition $routes Route metadata and deferred callbacks.
     */
    public static function register_route_definitions(RouteDefinition $routes): void
    {
        $routes->register_admin_route('(?P<id>[\d]+)/adjust-balance', array('methods' => WP_REST_Server::CREATABLE, 'callback' => $routes->callback('adjust'), 'args' => array('id' => self::id_param_schema(), 'property_id' => self::property_id_param_schema(\true), 'amount_cents' => array('type' => 'integer', 'required' => \true, 'minimum' => 1, 'maximum' => 4294967295), 'reason' => array('type' => 'string', 'required' => \true, 'minLength' => 1, 'maxLength' => 1000, 'sanitize_callback' => 'sanitize_textarea_field'), 'payment_id' => array('type' => 'integer', 'minimum' => 1), 'request_id' => array('type' => 'string', 'required' => \true, 'format' => 'uuid'))), Capabilities::MANAGE_FINANCE);
    }
    /**
     * Record one idempotent adjustment submission.
     *
     * @param WP_REST_Request $request Staff request.
     */
    public function adjust(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(function () use ($request): array {
            $payment_id = $request->get_param('payment_id');
            $adjustment = $this->adjustments->adjust(new AdjustBalanceRequest($this->get_property_id($request), (int) $request->get_param('id'), (int) $request->get_param('amount_cents'), \trim((string) $request->get_param('reason')), (string) $request->get_param('request_id'), \get_current_user_id(), null !== $payment_id ? (int) $payment_id : null));
            return array('adjustment' => $adjustment->to_array());
        }, 'rest:payment:adjust-balance');
    }
}
