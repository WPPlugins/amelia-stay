<?php

/**
 * Transaction detail for the Transactions drawer.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Persistence\Payment;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Payment\Service\PaymentGatewayRegistry;
use AmeliaStay\Infrastructure\Container\ContainerFactory;
use AmeliaStay\Application\Booking\Service\CalendarBookingPaymentSummaryService;
use AmeliaStay\Application\Payment\Service\BookingBalanceAdjustmentPolicy;
use AmeliaStay\Application\Payment\Service\TransactionActionPolicy;
use AmeliaStay\Domain\Booking\Entity\Booking;
use AmeliaStay\Domain\Booking\Repository\BookingAuditLogRepositoryInterface;
use AmeliaStay\Domain\Booking\Repository\BookingRepositoryInterface;
use AmeliaStay\Domain\Booking\ValueObject\BookingStatus;
use AmeliaStay\Domain\Payment\Entity\Payment;
use AmeliaStay\Domain\Payment\ReadModel\TransactionCriteria;
use AmeliaStay\Domain\Payment\ReadModel\TransactionReference;
use AmeliaStay\Domain\Payment\Repository\PaymentRepositoryInterface;
use AmeliaStay\Domain\Payment\ValueObject\PaymentKind;
use AmeliaStay\Infrastructure\Persistence\Guest\GuestMapper;
/**
 * List item plus booking context, related records, activity and allowed actions.
 */
final class TransactionDetailReader
{
    /**
     * @var TransactionLedgerQuery
     */
    private \AmeliaStay\Infrastructure\Persistence\Payment\TransactionLedgerQuery $query;
    /**
     * @var GuestMapper
     */
    private GuestMapper $guests;
    /**
     * @var PaymentRepositoryInterface
     */
    private PaymentRepositoryInterface $payments;
    /**
     * @var BookingRepositoryInterface
     */
    private BookingRepositoryInterface $bookings;
    /**
     * @var CalendarBookingPaymentSummaryService
     */
    private CalendarBookingPaymentSummaryService $balances;
    /**
     * @var BookingAuditLogRepositoryInterface
     */
    private BookingAuditLogRepositoryInterface $audit;
    /**
     * @var TransactionActionPolicy
     */
    private TransactionActionPolicy $policy;
    /**
     * @var BookingBalanceAdjustmentPolicy
     */
    private BookingBalanceAdjustmentPolicy $adjustments;
    /**
     * Registered gateway contributions.
     *
     * @var PaymentGatewayRegistry
     */
    private PaymentGatewayRegistry $gateways;
    /**
     * Constructor.
     *
     * @param TransactionLedgerQuery               $query    Ledger SQL.
     * @param GuestMapper                          $guests   Guest PII decryption.
     * @param PaymentRepositoryInterface           $payments Payment ledger.
     * @param BookingRepositoryInterface           $bookings Bookings.
     * @param CalendarBookingPaymentSummaryService $balances Booking balance rules.
     * @param BookingAuditLogRepositoryInterface   $audit       Booking audit log.
     * @param TransactionActionPolicy              $policy      Allowed actions.
     * @param BookingBalanceAdjustmentPolicy       $adjustments When the booking balance may be adjusted (AMST-159).
     * @param PaymentGatewayRegistry|null          $gateways Registered gateway contributions.
     */
    public function __construct(\AmeliaStay\Infrastructure\Persistence\Payment\TransactionLedgerQuery $query, GuestMapper $guests, PaymentRepositoryInterface $payments, BookingRepositoryInterface $bookings, CalendarBookingPaymentSummaryService $balances, BookingAuditLogRepositoryInterface $audit, TransactionActionPolicy $policy, BookingBalanceAdjustmentPolicy $adjustments, ?PaymentGatewayRegistry $gateways = null)
    {
        $this->query = $query;
        $this->guests = $guests;
        $this->payments = $payments;
        $this->bookings = $bookings;
        $this->balances = $balances;
        $this->audit = $audit;
        $this->policy = $policy;
        $this->adjustments = $adjustments;
        $this->gateways = $gateways ?? ContainerFactory::get_container()->get(PaymentGatewayRegistry::class);
    }
    /**
     * Detail of one record in the property, or null when it does not exist there.
     *
     * @param TransactionCriteria $scope Property and timezone.
     * @param int                 $id    Record id.
     * @return array<string,mixed>|null
     */
    public function detail(TransactionCriteria $scope, int $id): ?array
    {
        $row = $this->query->rows($scope->only(array($id)), 1, 0)[0] ?? null;
        $record = null !== $row ? $this->payments->find_by_id($id) : null;
        if (null === $row || null === $record) {
            return null;
        }
        $mapper = new \AmeliaStay\Infrastructure\Persistence\Payment\TransactionRowMapper($this->guests, $scope->timezone, $this->policy, $this->gateways);
        $item = $mapper->item($row);
        $booking = $this->booking($record, $scope->property_id, null !== $item['failure_reason']);
        if (null === $booking || $booking->property_id !== $scope->property_id) {
            return null;
        }
        $balance = $this->balances->for_booking($booking);
        $related = PaymentKind::Refund() === $record->kind ? $this->query->rows($scope->only(array((int) $record->parent_payment_id)), 1, 0) : $this->query->rows($scope->only(array(), $id), 100, 0);
        return \array_merge($item, array(
            'booking' => array(
                'id' => (int) $booking->id,
                'booking_number' => $booking->booking_number,
                'status' => $booking->status->value(),
                'check_in' => $booking->stay->check_in->format('Y-m-d'),
                'check_out' => $booking->stay->check_out->format('Y-m-d'),
                'total_amount_cents' => $booking->financials->get_total_amount_cents(),
                'balance_due_cents' => $balance->balance_due_cents,
                'refund_due_cents' => $balance->refund_due_cents,
                'adjustments_cents' => $balance->adjustments_cents,
                'net_collected_cents' => $balance->net_collected_cents,
                // A refund on a finished stay may settle the balance it reopens (AMST-159).
                'stay_finished' => $this->adjustments->stay_finished($booking),
                'currency' => \strtoupper($booking->financials->get_currency()),
            ),
            'reference' => TransactionReference::visible($record->method->value, $record->entry->reference),
            // The stored reason key is not a staff note; failure_reason carries it.
            'note' => null === $item['failure_reason'] ? $record->entry->note : null,
            'recorded_by' => self::party($record->recorded_by),
            'created_at' => $mapper->date($record->created_at->format('Y-m-d H:i:s')),
            'received_at' => $mapper->date(($nullsafeVariable1 = $record->entry->received_at) ? $nullsafeVariable1->format('Y-m-d H:i:s') : null),
            'failure_reason' => $item['failure_reason'],
            'gateway_reference_url' => $this->query->gateway_url($item, $scope->property_id),
            'voided_at' => $mapper->date(($nullsafeVariable2 = $record->void) ? $nullsafeVariable2->at->format('Y-m-d H:i:s') : null),
            'voided_by' => self::party(($nullsafeVariable3 = $record->void) ? $nullsafeVariable3->by : null),
            'void_reason' => ($nullsafeVariable4 = $record->void) ? $nullsafeVariable4->reason : null,
            'related' => \array_map(array($mapper, 'item'), $related),
            'activity' => (new \AmeliaStay\Infrastructure\Persistence\Payment\TransactionActivity($mapper))->for_record($record, $this->audit->find_by_booking($scope->property_id, (int) $booking->id)),
            'allowed_actions' => $this->policy->for_record($record, (int) $row['active_refunds'], $balance, $this->adjustments->unavailable_reason($booking, $balance), $this->gateways->has($record->gateway)),
        ));
    }
    /**
     * Booking of a record; a payment that could not be verified may belong to a discarded
     * booking, which reads as cancelled, the state a late capture restores it to.
     *
     * @param Payment $record      Payment or refund.
     * @param int     $property_id Property scope.
     * @param bool    $unverified  The record could not be verified because its gateway was not available.
     */
    private function booking(Payment $record, int $property_id, bool $unverified): ?Booking
    {
        $booking = $this->bookings->find_by_id($record->booking_id);
        if (null !== $booking || !$unverified) {
            return $booking;
        }
        $discarded = $this->bookings->find_discarded($property_id, $record->booking_id);
        if (null !== $discarded && $discarded->status->equals(BookingStatus::pending())) {
            $discarded->cancel();
        }
        return $discarded;
    }
    /**
     * Staff member by WordPress user id.
     *
     * @param int|null $user_id User id.
     * @return array{id:int,name:string}|null
     */
    private static function party(?int $user_id): ?array
    {
        $user = null !== $user_id && $user_id > 0 ? \get_userdata($user_id) : \false;
        return \false !== $user ? array('id' => (int) $user_id, 'name' => (string) $user->display_name) : null;
    }
}
