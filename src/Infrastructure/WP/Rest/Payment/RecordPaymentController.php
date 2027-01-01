<?php

/**
 * Staff recording of payments received outside the application.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Rest\Payment;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Payment\DTO\ManualPaymentDetails;
use AmeliaStay\Application\Payment\DTO\RecordPaymentRequest;
use AmeliaStay\Application\Payment\Service\RecordPaymentService;
use AmeliaStay\Infrastructure\WP\Access\Capabilities;
use AmeliaStay\Infrastructure\WP\Rest\AbstractController;
use AmeliaStay\Infrastructure\WP\Rest\RouteDefinition;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;
/** Records money already received, without calling a payment gateway. */
final class RecordPaymentController extends AbstractController
{
    /**
     * @var RecordPaymentService
     * @readonly
     */
    private RecordPaymentService $payments;
    /**
     * REST base.
     *
     * @var string
     */
    protected const REST_BASE = 'bookings';
    /**
     * Constructor.
     *
     * @param RecordPaymentService $payments Manual payment workflow.
     */
    public function __construct(RecordPaymentService $payments)
    {
        $this->payments = $payments;
        parent::__construct();
    }
    /**
     * {@inheritDoc}
     *
     * @param RouteDefinition $routes Route metadata and deferred callbacks.
     */
    public static function register_route_definitions(RouteDefinition $routes): void
    {
        $routes->register_admin_route('(?P<id>[\d]+)/payments/pending-transfers', array('methods' => WP_REST_Server::READABLE, 'callback' => $routes->callback('pending_transfers'), 'args' => array('id' => self::id_param_schema(), 'property_id' => self::property_id_param_schema(\true))), Capabilities::MANAGE_BOOKINGS);
        $routes->register_admin_route('(?P<id>[\d]+)/payments/record', array('methods' => WP_REST_Server::CREATABLE, 'callback' => $routes->callback('record'), 'args' => array('id' => self::id_param_schema(), 'property_id' => self::property_id_param_schema(\true), 'amount_cents' => array('type' => 'integer', 'required' => \true, 'minimum' => 1, 'maximum' => 4294967295), 'currency' => array('type' => 'string', 'required' => \true, 'pattern' => '^[A-Za-z]{3}$'), 'method' => array('type' => 'string', 'required' => \true, 'enum' => array('cash', 'external_terminal', 'bank_transfer')), 'reference' => array('type' => 'string', 'default' => '', 'maxLength' => 255, 'sanitize_callback' => 'sanitize_text_field'), 'pending_payment_id' => array('type' => 'integer', 'minimum' => 1), 'request_id' => array('type' => 'string', 'required' => \true, 'format' => 'uuid'), 'received_at' => array('type' => 'string', 'format' => 'date-time'), 'note' => array('type' => 'string', 'default' => '', 'maxLength' => 1000, 'sanitize_callback' => 'sanitize_textarea_field'))), Capabilities::MANAGE_BOOKINGS);
    }
    /**
     * List expected bank transfers for the selected booking.
     *
     * @param WP_REST_Request $request Staff request.
     */
    public function pending_transfers(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(fn(): array => array('items' => $this->payments->pending_transfers($this->get_property_id($request), (int) $request->get_param('id'))), 'rest:payment:pending-transfers');
    }
    /**
     * Record one idempotent payment submission.
     *
     * @param WP_REST_Request $request Staff request.
     */
    public function record(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(fn(): array => array('payment_id' => $this->payments->record(new RecordPaymentRequest($this->get_property_id($request), (int) $request->get_param('id'), (int) $request->get_param('amount_cents'), (string) $request->get_param('currency'), (string) $request->get_param('method'), (string) $request->get_param('reference'), (string) $request->get_param('request_id'), \get_current_user_id(), new ManualPaymentDetails(self::received_at($request), (string) $request->get_param('note'), $request->has_param('pending_payment_id') ? (int) $request->get_param('pending_payment_id') : null)))), 'rest:payment:record');
    }
    /**
     * Parse the optional received time into UTC.
     *
     * @param WP_REST_Request $request Staff request.
     */
    private static function received_at(WP_REST_Request $request): ?\DateTimeImmutable
    {
        $value = (string) $request->get_param('received_at');
        if ('' === $value) {
            return null;
        }
        return (new \DateTimeImmutable($value))->setTimezone(new \DateTimeZone('UTC'));
    }
}
