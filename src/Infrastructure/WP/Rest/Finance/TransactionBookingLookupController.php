<?php

/**
 * Record payment booking lookup.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Rest\Finance;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Booking\ReadModel\BookingListCriteria;
use AmeliaStay\Infrastructure\Persistence\Booking\BookingListReader;
use AmeliaStay\Infrastructure\WP\Access\Capabilities;
use AmeliaStay\Infrastructure\WP\Rest\AbstractController;
use AmeliaStay\Infrastructure\WP\Rest\RouteDefinition;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;
/**
 * Handles GET /admin/transactions/bookings — bookings for Record payment step 1.
 */
final class TransactionBookingLookupController extends AbstractController
{
    /**
     * @var TransactionScope
     */
    private \AmeliaStay\Infrastructure\WP\Rest\Finance\TransactionScope $scope;
    /**
     * @var BookingListReader
     */
    private BookingListReader $bookings;
    private const LOOKUP_LIMIT = 8;
    /**
     * REST base.
     *
     * @var string
     */
    protected const REST_BASE = 'transactions';
    /**
     * Constructor.
     *
     * @param TransactionScope  $scope    Property scope from the request.
     * @param BookingListReader $bookings Booking search with payment summaries.
     */
    public function __construct(\AmeliaStay\Infrastructure\WP\Rest\Finance\TransactionScope $scope, BookingListReader $bookings)
    {
        $this->scope = $scope;
        $this->bookings = $bookings;
        parent::__construct();
    }
    /**
     * {@inheritDoc}
     *
     * @param RouteDefinition $routes Route metadata and deferred callbacks.
     */
    public static function register_route_definitions(RouteDefinition $routes): void
    {
        $routes->register_admin_route('bookings', array('methods' => WP_REST_Server::READABLE, 'callback' => $routes->callback('lookup_bookings'), 'args' => array('property_id' => self::property_id_param_schema(\true), 'search' => array('type' => 'string', 'default' => '', 'maxLength' => 200, 'sanitize_callback' => 'sanitize_text_field'))), Capabilities::MANAGE_FINANCE);
    }
    /**
     * GET /admin/transactions/bookings
     *
     * @param WP_REST_Request $request Request.
     */
    public function lookup_bookings(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(function () use ($request): array {
            $scope = $this->scope->criteria($request);
            $page = $this->bookings->page(new BookingListCriteria($scope->property_id, array('search' => (string) $request->get_param('search'), 'page' => 1, 'per_page' => 20), $scope->timezone));
            $items = \array_map(static fn(array $row): array => self::lookup_item($row), $page['items']);
            \usort($items, static fn(array $a, array $b): int => (int) $b['can_record_payment'] <=> (int) $a['can_record_payment']);
            return array('items' => \array_slice($items, 0, self::LOOKUP_LIMIT));
        }, 'rest:transactions:bookings');
    }
    /**
     * Booking lookup item from a bookings-list row.
     *
     * @param array<string,mixed> $row Bookings list item.
     * @return array<string,mixed>
     */
    private static function lookup_item(array $row): array
    {
        $balance = (int) $row['payment_summary']['balance_due_cents'];
        $eligible = \AmeliaStay\Domain\Booking\ValueObject\BookingStatus::from_string((string) $row['status'])->accepts_recorded_payment();
        $reason = $eligible ? null : 'booking_status';
        return array('id' => (int) $row['id'], 'booking_number' => (string) $row['booking_number'], 'status' => (string) $row['status'], 'check_in' => \substr((string) $row['check_in'], 0, 10), 'check_out' => \substr((string) $row['check_out'], 0, 10), 'total_amount_cents' => (int) $row['total_amount_cents'], 'balance_due_cents' => $balance, 'refund_due_cents' => (int) $row['payment_summary']['refund_due_cents'], 'currency' => \strtoupper((string) $row['currency']), 'guest_name' => $row['guest']['name'] ?? null, 'net_collected_cents' => (int) $row['payment_summary']['net_collected_cents'], 'can_record_payment' => $eligible && $balance > 0, 'unavailable_reason' => $eligible && 0 === $balance ? 'fully_paid' : $reason);
    }
}
