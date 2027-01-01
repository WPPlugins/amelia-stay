<?php

/**
 * Builds calendar booking payment summaries.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Booking\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Finance\Service\BalanceDueDateCalculator;
use AmeliaStay\Application\Booking\DTO\CalendarBookingPaymentAmounts;
use AmeliaStay\Application\Booking\DTO\CalendarBookingPaymentSummary;
use AmeliaStay\Domain\Booking\Entity\Booking;
use AmeliaStay\Domain\Booking\ValueObject\BookingAmountOwed;
use AmeliaStay\Domain\Payment\ReadModel\BookingPaymentSummary;
use AmeliaStay\Domain\Payment\Repository\BookingObligationRepositoryInterface;
use AmeliaStay\Domain\Payment\Repository\PaymentRepositoryInterface;
use AmeliaStay\Domain\Payment\ValueObject\PaymentKind;
use AmeliaStay\Domain\Payment\ValueObject\PaymentStatus;
use AmeliaStay\Domain\Property\Repository\PropertyRepositoryInterface;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
use DateTimeZone;
/**
 * Centralizes payment presentation rules shared by calendar clients.
 */
final class CalendarBookingPaymentSummaryService
{
    /**
     * @var PaymentRepositoryInterface
     * @readonly
     */
    private PaymentRepositoryInterface $payments;
    /**
     * @var BookingObligationRepositoryInterface
     * @readonly
     */
    private BookingObligationRepositoryInterface $obligations;
    /**
     * @var PropertyRepositoryInterface|null
     * @readonly
     */
    private ?PropertyRepositoryInterface $properties = null;
    /**
     * Timezones already read, by property id, so a list of bookings reads each property once.
     *
     * @var array<int, DateTimeZone>
     */
    private array $timezones = array();
    /**
     * Constructor.
     *
     * @param PaymentRepositoryInterface           $payments    Payment persistence.
     * @param BookingObligationRepositoryInterface $obligations Fees owed on cancelled and no-show bookings.
     * @param PropertyRepositoryInterface|null     $properties  Property timezone of the booking day; without it the day is taken in UTC.
     */
    public function __construct(PaymentRepositoryInterface $payments, BookingObligationRepositoryInterface $obligations, ?PropertyRepositoryInterface $properties = null)
    {
        $this->payments = $payments;
        $this->obligations = $obligations;
        $this->properties = $properties;
    }
    /**
     * Build the summary for one property-scoped booking.
     *
     * @param Booking $booking Booking aggregate.
     *
     * @return CalendarBookingPaymentSummary
     */
    public function for_booking(Booking $booking): CalendarBookingPaymentSummary
    {
        $fees = $this->is_settlement($booking) ? $this->obligations->sum_fees_for_booking($booking->property_id, (int) $booking->id) : 0;
        $adjustments = $this->obligations->sum_adjustments_for_booking($booking->property_id, (int) $booking->id);
        return $this->from_payment($booking, $this->payments->summarize_for_booking($booking->property_id, $booking->id), $fees, $adjustments);
    }
    /**
     * Apply the shared payment policy to an already batched summary.
     *
     * The obligation is the stay price, or the fees of a cancelled or no-show booking,
     * less the balance adjustments staff recorded (AMST-159). Balance due and refund due
     * compare net collected money with that obligation.
     *
     * @param Booking               $booking          Booking aggregate.
     * @param BookingPaymentSummary $payment          Payment totals.
     * @param int                   $fee_cents        Fees owed on a cancelled or no-show booking (obligation ledger).
     * @param int                   $adjustment_cents Balance adjustments recorded on the booking (obligation ledger).
     */
    public function from_payment(Booking $booking, BookingPaymentSummary $payment, int $fee_cents = 0, int $adjustment_cents = 0): CalendarBookingPaymentSummary
    {
        $adjustments = max(0, $adjustment_cents);
        $total = (new BookingAmountOwed($booking->status, $booking->financials->get_total_amount_cents(), $fee_cents, $adjustment_cents))->amount_cents;
        $deposit = $this->is_settlement($booking) ? 0 : min($total, $booking->financials->get_deposit_amount_cents());
        $paid = max(0, $payment->paid_amount_cents);
        $refunds = max(0, $payment->refunded_amount_cents);
        $net = max(0, $paid - $refunds);
        $balance_due = max(0, $total - $net);
        $refund_due = max(0, $net - $total);
        $deposit_due = max(0, $deposit - $net);
        $amounts = new CalendarBookingPaymentAmounts($paid, $refunds, $net, $deposit, $deposit_due, $balance_due, $refund_due, $adjustments);
        return new CalendarBookingPaymentSummary($this->resolve_state($payment, $total, $amounts, $this->is_settlement($booking)), $amounts, $this->balance_due_date($booking, $balance_due), $this->collection_percentage($total, $net));
    }
    /**
     * Manual payment methods (cash, terminal, bank transfer) that still hold money the guest can get back.
     *
     * @param Booking $booking Booking aggregate.
     * @return list<string> Distinct method keys in first-seen order.
     */
    public function manual_refund_methods(Booking $booking): array
    {
        $methods = array();
        foreach ($this->payments->find_all_by_booking_id($booking->property_id, (int) $booking->id) as $payment) {
            if (PaymentKind::Payment() === $payment->kind && PaymentStatus::Succeeded() === $payment->status && $payment->method->is_manual() && $payment->refundable_balance() > 0) {
                $methods[] = $payment->method->value;
            }
        }
        return array_values(array_unique($methods));
    }
    /**
     * Cancelled and no-show bookings owe their recorded fees rather than the stay price.
     *
     * @param Booking $booking Booking aggregate.
     */
    private function is_settlement(Booking $booking): bool
    {
        return BookingAmountOwed::owes_fees($booking->status);
    }
    /**
     * Resolve the first matching state in the agreed precedence order.
     *
     * @param BookingPaymentSummary         $payment Persisted payment totals.
     * @param int                           $total   Booking grand total.
     * @param CalendarBookingPaymentAmounts $amounts Derived payment amounts.
     * @param bool                          $settlement Whether the obligation is a terminal fee.
     *
     * @return string
     */
    private function resolve_state(BookingPaymentSummary $payment, int $total, CalendarBookingPaymentAmounts $amounts, bool $settlement): string
    {
        foreach ($this->state_matches($payment, $total, $amounts, $settlement) as $state => $matches) {
            if ($matches) {
                return $state;
            }
        }
        return 'unpaid';
    }
    /**
     * Evaluate payment states in precedence order.
     *
     * @param BookingPaymentSummary         $payment Persisted payment totals.
     * @param int                           $total   Booking grand total.
     * @param CalendarBookingPaymentAmounts $amounts Derived payment amounts.
     * @param bool                          $settlement Whether the obligation is a terminal fee.
     *
     * @return array<string, bool>
     */
    private function state_matches(BookingPaymentSummary $payment, int $total, CalendarBookingPaymentAmounts $amounts, bool $settlement): array
    {
        return array('refund_due' => $amounts->refund_due_cents > 0, 'refunded' => $this->is_refunded($amounts) && (!$settlement || 0 === $amounts->balance_due_cents), 'no_payment' => 0 === $amounts->paid_amount_cents && 0 === $amounts->balance_due_cents, 'paid_in_full' => $amounts->paid_amount_cents > 0 && 0 === $amounts->balance_due_cents, 'payment_pending' => $this->is_payment_pending($payment), 'deposit_due' => $this->is_deposit_due($amounts), 'deposit_held' => $this->is_deposit_held($amounts, $total), 'partially_paid' => $this->is_partially_paid($amounts, $total));
    }
    /**
     * Whether all captured money has been refunded.
     *
     * @param CalendarBookingPaymentAmounts $amounts Derived payment amounts.
     */
    private function is_refunded(CalendarBookingPaymentAmounts $amounts): bool
    {
        return $amounts->paid_amount_cents > 0 && $amounts->refunded_amount_cents >= $amounts->paid_amount_cents;
    }
    /**
     * Whether an online payment is still in flight.
     *
     * An expected bank transfer is money the guest owes, not a payment being
     * processed, so the booking keeps the state its collected money gives it (AMST-160).
     *
     * @param BookingPaymentSummary $payment Persisted payment totals.
     */
    private function is_payment_pending(BookingPaymentSummary $payment): bool
    {
        return $payment->online_pending_count > 0;
    }
    /**
     * Whether the required deposit is still outstanding.
     *
     * @param CalendarBookingPaymentAmounts $amounts Derived payment amounts.
     */
    private function is_deposit_due(CalendarBookingPaymentAmounts $amounts): bool
    {
        return $amounts->deposit_required_cents > 0 && $amounts->net_collected_cents < $amounts->deposit_required_cents;
    }
    /**
     * Whether exactly the required deposit has been collected.
     *
     * @param CalendarBookingPaymentAmounts $amounts Derived payment amounts.
     * @param int                           $total   Booking grand total.
     */
    private function is_deposit_held(CalendarBookingPaymentAmounts $amounts, int $total): bool
    {
        return $amounts->deposit_required_cents > 0 && $amounts->net_collected_cents === $amounts->deposit_required_cents && $amounts->net_collected_cents < $total;
    }
    /**
     * Whether some, but not all, of the booking total is collected.
     *
     * @param CalendarBookingPaymentAmounts $amounts Derived payment amounts.
     * @param int                           $total   Booking grand total.
     */
    private function is_partially_paid(CalendarBookingPaymentAmounts $amounts, int $total): bool
    {
        return $amounts->net_collected_cents > 0 && $amounts->net_collected_cents < $total;
    }
    /**
     * Calculate the configured hotel-local balance due date.
     *
     * The balance is never due before the day the booking was created, in the property
     * timezone (AMST-38 D-2). The creation day is stored, so the date does not move when
     * the booking is read later.
     *
     * @param Booking $booking     Booking aggregate.
     * @param int     $balance_due Remaining balance.
     *
     * @return string|null
     */
    private function balance_due_date(Booking $booking, int $balance_due): ?string
    {
        if ($this->is_settlement($booking)) {
            return null;
        }
        return BalanceDueDateCalculator::calculate($booking->stay->check_in, $booking->snapshots->balance_due_days, $balance_due, $booking->timestamps->created_at->setTimezone($this->property_timezone($booking->property_id)));
    }
    /**
     * Timezone of the property, read once per property.
     *
     * @param int $property_id Property scope.
     */
    private function property_timezone(int $property_id): DateTimeZone
    {
        return $this->timezones[$property_id] ??= $this->read_timezone($property_id);
    }
    /**
     * Stored timezone of the property (the entity accepts valid ones only); UTC when the
     * property is missing.
     *
     * @param int $property_id Property scope.
     */
    private function read_timezone(int $property_id): DateTimeZone
    {
        $property = ($nullsafeVariable1 = $this->properties) ? $nullsafeVariable1->find_by_id(new EntityId($property_id)) : null;
        return new DateTimeZone(null === $property ? 'UTC' : (string) ($property->to_array()['timezone'] ?? 'UTC'));
    }
    /**
     * Return a bounded percentage suitable for the progress component.
     *
     * @param int $total Booking total.
     * @param int $net   Net collected amount.
     *
     * @return float
     */
    private function collection_percentage(int $total, int $net): float
    {
        if (0 === $total) {
            return 100.0;
        }
        return round(min(100, max(0, $net / $total * 100)), 2);
    }
}
