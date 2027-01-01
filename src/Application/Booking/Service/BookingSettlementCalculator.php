<?php

/**
 * Settlement math for cancellations and no-shows from the frozen booking policy.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Booking\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Booking\DTO\BookingSettlement;
use AmeliaStay\Application\Payment\Service\PaymentGatewayRegistry;
use AmeliaStay\Application\Booking\DTO\SettlementAction;
use AmeliaStay\Domain\Booking\Entity\Booking;
use AmeliaStay\Domain\Exception\BookingException;
use AmeliaStay\Domain\Exception\FinanceException;
use AmeliaStay\Domain\Finance\Port\CancellationPolicySnapshotSerializerInterface;
use AmeliaStay\Domain\Finance\ValueObject\BookingPolicySnapshot;
use AmeliaStay\Domain\Finance\ValueObject\RefundResult;
use AmeliaStay\Domain\Payment\Repository\PaymentRepositoryInterface;
use AmeliaStay\Domain\Shared\ValueObject\CurrencyCode;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
use AmeliaStay\Domain\Shared\ValueObject\Money;
/**
 * Reads only the booking snapshot (policy + basis) and the net paid amount; never live
 * policies or live rates. A missing snapshot is never treated as free cancellation, except
 * for pending bookings (unchanged behaviour).
 *
 * The settlement preview and the cancel / no-show commit both go through {@see self::for_action()},
 * so the admin sees exactly the amounts the commit records.
 */
final class BookingSettlementCalculator
{
    /**
     * @var PaymentRepositoryInterface
     * @readonly
     */
    private PaymentRepositoryInterface $payments;
    /**
     * @var CancellationPolicySnapshotSerializerInterface
     * @readonly
     */
    private CancellationPolicySnapshotSerializerInterface $serializer;
    /**
     * @var PropertyDayCounter
     * @readonly
     */
    private \AmeliaStay\Application\Booking\Service\PropertyDayCounter $days;
    /**
     * Automatic vs manual refund split.
     *
     * @var SettlementRefundSplitter
     */
    private \AmeliaStay\Application\Booking\Service\SettlementRefundSplitter $refunds;
    /**
     * Constructor.
     *
     * @param PaymentRepositoryInterface                    $payments   Captured payments.
     * @param CancellationPolicySnapshotSerializerInterface $serializer Snapshot decoder.
     * @param PropertyDayCounter                            $days       Days before check-in in property time.
     * @param PaymentGatewayRegistry|null                   $gateways   Registered gateways; optional for previous-minor callers.
     */
    public function __construct(PaymentRepositoryInterface $payments, CancellationPolicySnapshotSerializerInterface $serializer, \AmeliaStay\Application\Booking\Service\PropertyDayCounter $days, ?PaymentGatewayRegistry $gateways = null)
    {
        $this->payments = $payments;
        $this->serializer = $serializer;
        $this->days = $days;
        $this->refunds = new \AmeliaStay\Application\Booking\Service\SettlementRefundSplitter($payments, $gateways);
    }
    /**
     * Settlement of a cancellation or no-show, after the same status check the commit makes.
     *
     * @param Booking          $booking   Booking (before the action).
     * @param SettlementAction $action    Cancel or no-show.
     * @param bool             $waive_fee Explicit admin fee waiver.
     *
     * @throws BookingException On an invalid transition, an early no-show, or a missing snapshot without a waiver.
     * @throws FinanceException When the settlement cannot be calculated.
     */
    public function for_action(Booking $booking, SettlementAction $action, bool $waive_fee): BookingSettlement
    {
        $booking->status->assert_can_transition_to($action->target_status());
        $settlement = SettlementAction::Cancel() === $action ? $this->for_cancellation($booking, $waive_fee) : $this->for_no_show($booking, $waive_fee);
        return $settlement->with_refund_split($this->refunds->split($booking, $settlement->result));
    }
    /**
     * Cancellation settlement for the current day in the property timezone.
     *
     * @param Booking $booking   Booking (pre-cancel).
     * @param bool    $waive_fee Explicit admin fee waiver.
     *
     * @throws BookingException When a non-pending booking has no usable snapshot and the fee is not waived.
     * @throws FinanceException When the settlement cannot be calculated.
     */
    private function for_cancellation(Booking $booking, bool $waive_fee): BookingSettlement
    {
        $paid = $this->net_paid($booking);
        $snapshot = $this->snapshot_or_null($booking);
        if ($waive_fee) {
            return self::waived($paid, $snapshot);
        }
        if (null === $snapshot) {
            return $this->without_snapshot($booking, $paid);
        }
        $days = $this->days->whole_days_before_checkin($booking->property_id, $booking->stay->check_in);
        return new BookingSettlement($snapshot->policy()->calculate_settlement($snapshot->basis(), $paid, $days), BookingSettlement::REASON_POLICY, $days);
    }
    /**
     * No-show settlement: the frozen policy's rule at 0 days before check-in.
     *
     * Rejected before the property-local check-in date, also when the fee is waived.
     *
     * @param Booking $booking   Booking (pre no-show).
     * @param bool    $waive_fee Explicit admin fee waiver.
     *
     * @throws BookingException When check-in has not been reached, or the booking has no usable snapshot and the fee is not waived.
     * @throws FinanceException When the settlement cannot be calculated.
     */
    private function for_no_show(Booking $booking, bool $waive_fee): BookingSettlement
    {
        if ($this->days->whole_days_before_checkin($booking->property_id, $booking->stay->check_in) > 0) {
            $exception = new BookingException(\__('Cannot mark no-show before the check-in date.', 'amelia-stay'), 'ameliastay_booking_no_show_too_early', 422);
            throw $exception;
        }
        $paid = $this->net_paid($booking);
        $snapshot = $this->snapshot_or_null($booking);
        if ($waive_fee) {
            return self::waived($paid, $snapshot);
        }
        if (null === $snapshot) {
            $exception = $this->snapshot_required($booking);
            throw $exception;
        }
        return new BookingSettlement($snapshot->policy()->calculate_no_show($snapshot->basis(), $paid), BookingSettlement::REASON_POLICY, 0);
    }
    /**
     * Net captured money still held for the booking.
     *
     * @param Booking $booking Booking.
     */
    private function net_paid(Booking $booking): Money
    {
        $summary = $this->payments->summarize_for_booking($booking->property_id, (int) $booking->id);
        return Money::from_minor_units(\max(0, $summary->paid_amount_cents - $summary->refunded_amount_cents), new CurrencyCode($booking->financials->get_currency()));
    }
    /**
     * Decoded schema-2 snapshot, or null when missing, malformed or an older schema.
     *
     * @param Booking $booking Booking.
     */
    private function snapshot_or_null(Booking $booking): ?BookingPolicySnapshot
    {
        $stored = $booking->snapshots->cancellation_policy;
        if (null === $stored || '' === \trim($stored)) {
            return null;
        }
        try {
            return $this->serializer->deserialize($stored, new EntityId($booking->property_id));
        } catch (FinanceException $e) {
            unset($e);
            return null;
        }
    }
    /**
     * Explicit waiver: full refund of what was paid, nothing due.
     *
     * @param Money                      $paid     Net paid amount.
     * @param BookingPolicySnapshot|null $snapshot Frozen snapshot when usable.
     */
    private static function waived(Money $paid, ?BookingPolicySnapshot $snapshot): BookingSettlement
    {
        return new BookingSettlement(RefundResult::without_penalty($paid, null !== $snapshot ? $snapshot->basis()->booking_total() : null, \true, 'Admin fee waived.'), BookingSettlement::REASON_WAIVED);
    }
    /**
     * Cancellation without a usable snapshot: pending stays free, anything else needs a waiver.
     *
     * @param Booking $booking Booking.
     * @param Money   $paid    Net paid amount.
     *
     * @throws BookingException When the booking is not pending.
     */
    private function without_snapshot(Booking $booking, Money $paid): BookingSettlement
    {
        if ('pending' !== $booking->status->value()) {
            $exception = $this->snapshot_required($booking);
            throw $exception;
        }
        return new BookingSettlement(RefundResult::without_penalty($paid, null, \false, 'Pending cancellation (no policy snapshot stored).'), BookingSettlement::REASON_PENDING_WITHOUT_SNAPSHOT);
    }
    /**
     * Error asking for an explicit fee waiver.
     *
     * @param Booking $booking Booking.
     */
    private function snapshot_required(Booking $booking): BookingException
    {
        $stored = $booking->snapshots->cancellation_policy;
        $missing = null === $stored || '' === \trim($stored);
        return new BookingException($missing ? \esc_html__('This booking has no booking policy snapshot, so no fee can be calculated. Confirm the action without a fee (waive_fee) to continue.', 'amelia-stay') : \esc_html__('This booking has an unusable booking policy snapshot, so no fee can be calculated. Confirm the action without a fee (waive_fee) to continue.', 'amelia-stay'), $missing ? 'ameliastay_booking_missing_policy_snapshot' : 'ameliastay_booking_invalid_policy_snapshot', 422, array('requires' => 'waive_fee'));
    }
}
