<?php

/**
 * Booking obligation entity.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Payment\Entity;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\PaymentException;
use AmeliaStay\Domain\Payment\ValueObject\BookingObligationKind;
use AmeliaStay\Domain\Shared\ValueObject\Money;
use DateTimeImmutable;
/**
 * An amount the guest owes on a cancelled or no-show booking, or a balance adjustment
 * that reduces what any booking owes, in amst_booking_obligations.
 *
 * Obligations are not money movements: payments and refunds stay in amst_payments.
 * The balance due is the obligation (the stay price, or the fees of a cancelled or
 * no-show booking) minus balance adjustments minus net collected money. A fee holds
 * the full penalty, so a fee covered by what was paid leaves no balance. Rows are
 * immutable; one fee exists per booking and one adjustment per staff submission.
 */
final class BookingObligation
{
    /**
     * @var int
     * @readonly
     */
    public int $property_id;
    /**
     * @var int
     * @readonly
     */
    public int $booking_id;
    /**
     * @var BookingObligationKind
     * @readonly
     */
    public BookingObligationKind $kind;
    /**
     * @var Money
     * @readonly
     */
    public Money $amount;
    /**
     * @var array<string, mixed>
     * @readonly
     */
    public array $settlement;
    /**
     * @var int|null
     * @readonly
     */
    public ?int $recorded_by;
    /**
     * @var int|null
     * @readonly
     */
    public ?int $id = null;
    /**
     * @var DateTimeImmutable|null
     * @readonly
     */
    public ?DateTimeImmutable $created_at = null;
    /**
     * Fee idempotency key prefix; the booking id follows.
     */
    public const FEE_KEY_PREFIX = 'fee:';
    /**
     * Balance adjustment idempotency key prefix; the submission id follows (AMST-159).
     */
    public const ADJUSTMENT_KEY_PREFIX = 'adjustment:';
    /**
     * Constructor; use fee() for new records and reconstitute in repositories.
     *
     * @param int                    $property_id Property scope.
     * @param int                    $booking_id  Booking the guest owes on.
     * @param BookingObligationKind  $kind        What the amount is for.
     * @param Money                  $amount      Positive amount in the booking currency.
     * @param array<string, mixed>   $settlement  Settlement that produced the amount (matched rule, penalty, refund, amount due), or the adjustment reason and submission id.
     * @param int|null               $recorded_by WordPress user who caused the obligation; null for system actions.
     * @param int|null               $id          Primary key; null before insert.
     * @param DateTimeImmutable|null $created_at  UTC creation time; null before insert.
     *
     * @throws PaymentException When scope ids or the amount are invalid.
     */
    public function __construct(int $property_id, int $booking_id, BookingObligationKind $kind, Money $amount, array $settlement, ?int $recorded_by, ?int $id = null, ?DateTimeImmutable $created_at = null)
    {
        $this->property_id = $property_id;
        $this->booking_id = $booking_id;
        $this->kind = $kind;
        $this->amount = $amount;
        $this->settlement = $settlement;
        $this->recorded_by = $recorded_by;
        $this->id = $id;
        $this->created_at = $created_at;
        if ($property_id <= 0 || $booking_id <= 0) {
            throw new PaymentException('A booking obligation needs a property and a booking.', 'ameliastay_booking_obligation_invalid', 422, array('field' => 'booking_id'));
        }
        if ($amount->amount_cents() <= 0) {
            throw new PaymentException('A booking obligation amount must be greater than zero.', 'ameliastay_booking_obligation_invalid', 422, array('field' => 'amount_cents'));
        }
    }
    /**
     * Record a cancellation or no-show fee for the full penalty.
     *
     * @param int                   $property_id      Property scope.
     * @param int                   $booking_id       Booking id.
     * @param string                $booking_currency Booking currency code.
     * @param BookingObligationKind $kind             Cancellation or no-show fee.
     * @param Money                 $penalty          Penalty from the settlement.
     * @param array<string, mixed>  $settlement       Settlement payload kept for audit and invoicing.
     * @param int|null              $recorded_by      Admin user id; null for system actions.
     *
     * @throws PaymentException When the currency differs from the booking or the amount is invalid.
     */
    public static function fee(int $property_id, int $booking_id, string $booking_currency, BookingObligationKind $kind, Money $penalty, array $settlement, ?int $recorded_by): self
    {
        if (\strtoupper($booking_currency) !== \strtoupper($penalty->currency()->value())) {
            throw new PaymentException('The fee currency must match the booking currency.', 'ameliastay_booking_obligation_invalid', 422, array('field' => 'currency'));
        }
        return new self($property_id, $booking_id, $kind, $penalty, $settlement, $recorded_by);
    }
    /**
     * Reduce what a booking owes by a positive amount, with the reason staff gave (AMST-159).
     *
     * Not money: collected and refunded totals stay as they are. The caller checks that
     * the amount does not exceed the balance due at the time it is recorded.
     *
     * @param int      $property_id       Property scope.
     * @param int      $booking_id        Booking id.
     * @param string   $booking_currency  Booking currency code.
     * @param Money    $amount            Amount the obligation goes down by.
     * @param string   $reason            Why the guest owes less; required.
     * @param string   $request_id        Stable submission identifier; one adjustment per id.
     * @param int|null $recorded_by       Admin user id.
     * @param int|null $refund_payment_id Refund record that triggered the adjustment, when it came with a refund.
     * @param int|null $payment_id        Payment the adjustment was recorded from, when staff started on a transaction.
     *
     * @throws PaymentException When the currency differs, the reason is empty or the amount is invalid.
     */
    public static function adjustment(int $property_id, int $booking_id, string $booking_currency, Money $amount, string $reason, string $request_id, ?int $recorded_by, ?int $refund_payment_id = null, ?int $payment_id = null): self
    {
        if (\strtoupper($booking_currency) !== \strtoupper($amount->currency()->value())) {
            throw new PaymentException('The adjustment currency must match the booking currency.', 'ameliastay_balance_adjustment_invalid', 422, array('field' => 'currency'));
        }
        if ('' === \trim($reason)) {
            throw new PaymentException('A balance adjustment needs a reason.', 'ameliastay_balance_adjustment_invalid', 422, array('field' => 'reason'));
        }
        if ('' === \trim($request_id)) {
            throw new PaymentException('A balance adjustment needs a submission identifier.', 'ameliastay_balance_adjustment_invalid', 422, array('field' => 'request_id'));
        }
        return new self($property_id, $booking_id, BookingObligationKind::BalanceAdjustment(), $amount, array('reason' => \trim($reason), 'request_id' => \trim($request_id), 'refund_payment_id' => $refund_payment_id, 'payment_id' => $payment_id), $recorded_by);
    }
    /**
     * Copy carrying the persisted id and creation time.
     *
     * @param int               $id         Primary key.
     * @param DateTimeImmutable $created_at UTC creation time.
     */
    public function persisted(int $id, DateTimeImmutable $created_at): self
    {
        return new self($this->property_id, $this->booking_id, $this->kind, $this->amount, $this->settlement, $this->recorded_by, $id, $created_at);
    }
    /**
     * Unique key: one fee per booking, one adjustment per submission.
     */
    public function idempotency_key(): string
    {
        if (BookingObligationKind::BalanceAdjustment() === $this->kind) {
            return self::ADJUSTMENT_KEY_PREFIX . $this->request_id();
        }
        return self::FEE_KEY_PREFIX . $this->booking_id;
    }
    /**
     * Submission identifier of an adjustment; empty for fees.
     */
    private function request_id(): string
    {
        return (string) ($this->settlement['request_id'] ?? '');
    }
    /**
     * Why staff reduced the balance; null for fees.
     */
    public function reason(): ?string
    {
        $reason = $this->settlement['reason'] ?? null;
        return \is_string($reason) && '' !== $reason ? $reason : null;
    }
    /**
     * REST shape; the live balance due comes from the booking payment summary.
     *
     * @return array{id:int|null,kind:string,amount_cents:int,currency:string,matched_rule:array<string, mixed>|null,reason:string|null,recorded_by:int|null,created_at:string|null}
     */
    public function to_array(): array
    {
        return array('id' => $this->id, 'kind' => $this->kind->value, 'amount_cents' => $this->amount->amount_cents(), 'currency' => $this->amount->currency()->value(), 'matched_rule' => $this->matched_rule(), 'reason' => $this->reason(), 'recorded_by' => $this->recorded_by, 'created_at' => ($nullsafeVariable1 = $this->created_at) ? $nullsafeVariable1->format('Y-m-d\TH:i:s\Z') : null);
    }
    /**
     * Rule of the frozen policy that produced the fee.
     *
     * @return array<string, mixed>|null
     */
    public function matched_rule(): ?array
    {
        $rule = $this->settlement['matched_rule'] ?? null;
        return \is_array($rule) ? $rule : null;
    }
}
