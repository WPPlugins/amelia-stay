<?php

/**
 * Payment entity.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Payment\Entity;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\PaymentException;
use AmeliaStay\Domain\Payment\ValueObject\ManualEntry;
use AmeliaStay\Domain\Payment\ValueObject\PaymentKind;
use AmeliaStay\Domain\Payment\ValueObject\PaymentMethod;
use AmeliaStay\Domain\Payment\ValueObject\PaymentSettlement;
use AmeliaStay\Domain\Payment\ValueObject\PaymentStatus;
use AmeliaStay\Domain\Payment\ValueObject\PaymentType;
use AmeliaStay\Domain\Payment\ValueObject\PaymentVoid;
use AmeliaStay\Domain\Payment\ValueObject\RefundResult;
use AmeliaStay\Domain\Payment\Service\GatewayCapturePolicy;
use AmeliaStay\Domain\Payment\Service\PaymentAmountChangePolicy;
use DateTimeImmutable;
use DateTimeZone;
/**
 * One money movement in amst_payments: a payment or a refund of a payment.
 *
 * Amount, currency, booking, type and the gateway transaction id never change
 * after creation. A refund is its own record that references the payment it returns;
 * the payment's refunded total and refund status are derived from those records.
 */
final class Payment
{
    /**
     * @var int
     * @readonly
     */
    public int $booking_id;
    /**
     * @var string|null
     * @readonly
     */
    public ?string $gateway_transaction_id;
    /**
     * @var string|null
     */
    public ?string $gateway_refund_id;
    /**
     * @var PaymentStatus
     */
    public PaymentStatus $status;
    /**
     * @var PaymentType
     * @readonly
     */
    public PaymentType $type;
    /**
     * @var int
     * @readonly
     */
    public int $amount_cents;
    /**
     * @var string
     * @readonly
     */
    public string $currency;
    /**
     * @var DateTimeImmutable
     */
    public DateTimeImmutable $created_at;
    /**
     * @var DateTimeImmutable
     */
    public DateTimeImmutable $updated_at;
    /**
     * A refund row's idempotency key is this prefix plus the gateway refund id, which is unique.
     */
    public const REFUND_REFERENCE_PREFIX = 'refund_';
    private const VOID_REASON_MAX_LENGTH = 1000;
    /**
     * Fields fixed at creation (readonly).
     */
    private const IMMUTABLE_FIELDS = array('booking_id', 'gateway_transaction_id', 'type', 'amount_cents', 'currency');
    /**
     * Auto-increment PK; null before the first save.
     *
     * @var int|null
     */
    public ?int $id = null;
    /**
     * FK to amst_properties; must be set to a positive integer before the first save.
     *
     * @var int
     */
    public int $property_id = 0;
    /**
     * UTC soft-delete timestamp; null while the record is active.
     *
     * @var DateTimeImmutable|null
     */
    public ?DateTimeImmutable $deleted_at = null;
    /**
     * Gateway discriminator: the gateway ID, or the manual method key.
     *
     * @var string
     */
    public string $gateway = 'stripe';
    /**
     * Gateway-specific capture/charge identifier used for refunds.
     *
     * Remains null for a gateway that refunds against gateway_transaction_id.
     *
     * @var string|null
     */
    public ?string $gateway_charge_id = null;
    /**
     * Our own unique key: the staff submission of a manual payment, the refund prefix plus the
     * gateway refund id, or the idempotency key a gateway that charges at once (Square) was sent,
     * stored before the charge. Null for payments of the other gateways.
     *
     * @var string|null
     */
    public ?string $idempotency_key = null;
    /**
     * Completed refunds of this payment, derived from refund records (not stored).
     *
     * @var int
     */
    public int $refunded_amount_cents = 0;
    /**
     * Refunds the gateway has not confirmed yet, derived from refund records (not stored).
     *
     * They count nowhere, but the money is held back from further refunds until they settle.
     *
     * @var int
     */
    public int $pending_refund_cents = 0;
    /**
     * Amount the property keeps after a cancellation or no-show settlement, and why.
     *
     * @var PaymentSettlement
     */
    public PaymentSettlement $settlement;
    /**
     * Payment or refund, initialized by the constructor.
     *
     * @var PaymentKind
     */
    public PaymentKind $kind;
    /**
     * Payment a refund returns; null for payments.
     *
     * @var int|null
     */
    public ?int $parent_payment_id = null;
    /**
     * How the money moved, separate from the gateway; initialized by the constructor.
     *
     * @var PaymentMethod
     */
    public PaymentMethod $method;
    /**
     * WordPress user who recorded the payment or started the refund; null for online and system records.
     *
     * @var int|null
     */
    public ?int $recorded_by = null;
    /**
     * Reference, note and received time entered by staff.
     *
     * @var ManualEntry
     */
    public ManualEntry $entry;
    /**
     * Who voided the record, when and why; null while active.
     *
     * @var PaymentVoid|null
     */
    public ?PaymentVoid $void = null;
    /**
     * Constructor.
     *
     * @param int               $booking_id             FK to amst_bookings.id.
     * @param string|null       $gateway_transaction_id Gateway payment, intent or order ID; null for refunds and manual payments.
     * @param string|null       $gateway_refund_id      Gateway refund ID on refund records.
     * @param PaymentStatus     $status                 Lifecycle state.
     * @param PaymentType       $type                   Charge mode used at booking time.
     * @param int               $amount_cents           Amount in smallest currency unit.
     * @param string            $currency               ISO 4217 lowercase (e.g. 'usd').
     * @param DateTimeImmutable $created_at             UTC creation timestamp.
     * @param DateTimeImmutable $updated_at             UTC last-update timestamp.
     */
    public function __construct(int $booking_id, ?string $gateway_transaction_id, ?string $gateway_refund_id, PaymentStatus $status, PaymentType $type, int $amount_cents, string $currency, DateTimeImmutable $created_at, DateTimeImmutable $updated_at)
    {
        $this->booking_id = $booking_id;
        $this->gateway_transaction_id = $gateway_transaction_id;
        $this->gateway_refund_id = $gateway_refund_id;
        $this->status = $status;
        $this->type = $type;
        $this->amount_cents = $amount_cents;
        $this->currency = $currency;
        $this->created_at = $created_at;
        $this->updated_at = $updated_at;
        $this->kind = PaymentKind::Payment();
        $this->method = PaymentMethod::Card();
        $this->settlement = new PaymentSettlement();
        $this->entry = new ManualEntry();
    }
    /**
     * Build the refund record for a gateway refund of this payment.
     *
     * @param RefundResult $result      Gateway refund result.
     * @param int|null     $recorded_by Admin who started the refund; null for system settlements.
     */
    public function refund_record(RefundResult $result, ?int $recorded_by): self
    {
        $now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $key = '' !== $result->refund_id ? $result->refund_id : \bin2hex(\random_bytes(8));
        $refund = new self($this->booking_id, null, '' !== $result->refund_id ? $result->refund_id : null, self::refund_status($result->resulting_status), $this->type, $result->amount_refunded_cents, $this->currency, $now, $now);
        $refund->kind = PaymentKind::Refund();
        $refund->idempotency_key = self::REFUND_REFERENCE_PREFIX . $key;
        $refund->parent_payment_id = $this->id;
        $refund->property_id = $this->property_id;
        $refund->gateway = $this->gateway;
        $refund->method = $this->method;
        $refund->recorded_by = $recorded_by;
        return $refund;
    }
    /**
     * Include a new refund record in this payment's derived totals.
     *
     * A completed refund counts as refunded; a pending one only holds the money back.
     *
     * @param Payment $refund Refund record of this payment.
     */
    public function count_refund(\AmeliaStay\Domain\Payment\Entity\Payment $refund): void
    {
        if (PaymentStatus::Succeeded() === $refund->status) {
            $this->refunded_amount_cents = \min($this->amount_cents, $this->refunded_amount_cents + $refund->amount_cents);
            return;
        }
        if (PaymentStatus::Pending() === $refund->status) {
            $this->pending_refund_cents += $refund->amount_cents;
        }
    }
    /**
     * Status a payment shows to readers, derived from its completed refunds.
     */
    public function effective_status(): PaymentStatus
    {
        if (PaymentKind::Payment() !== $this->kind || PaymentStatus::Succeeded() !== $this->status || $this->refunded_amount_cents <= 0) {
            return $this->status;
        }
        return $this->refunded_amount_cents >= $this->amount_cents ? PaymentStatus::Refunded() : PaymentStatus::PartiallyRefunded();
    }
    /**
     * Amount that can still be returned to the guest; pending refunds are held back.
     */
    public function refundable_balance(): int
    {
        return \max(0, $this->amount_cents - $this->refunded_amount_cents - $this->pending_refund_cents);
    }
    /**
     * Reject a refund of a record that is not a completed payment with money left to return.
     *
     * @throws PaymentException When the payment cannot be refunded now.
     */
    public function assert_refundable(): void
    {
        if (PaymentStatus::Refunded() === $this->effective_status()) {
            throw new PaymentException(\esc_html__('Payment has already been fully refunded.', 'amelia-stay'), 'ameliastay_payment_already_refunded', 409);
        }
        if (PaymentKind::Payment() !== $this->kind || PaymentStatus::Succeeded() !== $this->status) {
            throw new PaymentException(\esc_html__('Only succeeded payments can be refunded.', 'amelia-stay'), 'ameliastay_payment_not_refundable', 409);
        }
        if ($this->pending_refund_cents > 0 && 0 === $this->refundable_balance()) {
            throw new PaymentException(\esc_html__('A refund of this payment is still pending at the payment gateway.', 'amelia-stay'), 'ameliastay_payment_refund_pending', 409);
        }
    }
    /**
     * Gateway confirmed a pending record, or captured an online payment marked failed
     * (GatewayCapturePolicy, AMST-232).
     *
     * @return bool True when the status changed.
     *
     * @throws PaymentException When the record can no longer take a capture.
     */
    public function mark_succeeded(): bool
    {
        if (PaymentStatus::Succeeded() === $this->status) {
            return \false;
        }
        if (!GatewayCapturePolicy::accepts($this)) {
            $this->assert_pending(PaymentStatus::Succeeded());
        }
        $this->status = PaymentStatus::Succeeded();
        return \true;
    }
    /**
     * Gateway rejected a pending record. Completed records never become failed.
     *
     * @return bool True when the status changed.
     */
    public function mark_failed(): bool
    {
        if (PaymentStatus::Pending() !== $this->status) {
            return \false;
        }
        $this->status = PaymentStatus::Failed();
        return \true;
    }
    /**
     * Same pending bank transfer expecting a different amount.
     *
     * Amount is fixed once money has moved; only a transfer still awaited can change it.
     *
     * @param int $amount_cents New expected amount.
     *
     * @throws PaymentException When the record is not a pending bank transfer or the amount is not positive.
     */
    public function with_expected_amount(int $amount_cents): self
    {
        PaymentAmountChangePolicy::assert_expected($this, $amount_cents);
        return $this->copy_with($amount_cents, $this->gateway_transaction_id);
    }
    /**
     * Record the actual captured amount of a pending online payment.
     *
     * @param int $amount_cents Actual gateway amount in minor units.
     * @throws PaymentException When the payment is locked or the amount is negative.
     */
    public function with_captured_amount(int $amount_cents): self
    {
        PaymentAmountChangePolicy::assert_captured($this, $amount_cents);
        return $this->copy_with($amount_cents, $this->gateway_transaction_id);
    }
    /**
     * The same record with the gateway's transaction ID, once the gateway named it.
     *
     * The ID is set once: a record that already has another one keeps it.
     *
     * @param string $transaction_id Gateway transaction ID (the Square payment ID).
     *
     * @throws PaymentException When the record already has another transaction ID.
     */
    public function with_gateway_transaction_id(string $transaction_id): self
    {
        if (null === $this->gateway_transaction_id) {
            return $this->copy_with($this->amount_cents, $transaction_id);
        }
        if ($transaction_id !== $this->gateway_transaction_id) {
            throw new PaymentException('This payment is already linked to another gateway transaction.', 'ameliastay_payment_transaction_mismatch', 409);
        }
        return $this;
    }
    /**
     * Copy with a new amount or gateway transaction ID after the caller has validated the
     * permitted transition; every other field is kept.
     *
     * @param int         $amount_cents   Amount.
     * @param string|null $transaction_id Gateway transaction ID.
     */
    private function copy_with(int $amount_cents, ?string $transaction_id): self
    {
        $copy = new self($this->booking_id, $transaction_id, $this->gateway_refund_id, $this->status, $this->type, $amount_cents, $this->currency, $this->created_at, $this->updated_at);
        foreach (\array_diff_key(\get_object_vars($this), \array_flip(self::IMMUTABLE_FIELDS)) as $field => $value) {
            $copy->{$field} = $value;
        }
        return $copy;
    }
    /**
     * Confirm that an expected bank transfer arrived.
     *
     * @param DateTimeImmutable $received_at When the money arrived (UTC); never in the future.
     * @param string            $reference   Bank reference, may be empty.
     * @param string            $note        Optional staff note.
     * @param int               $actor_id    Admin confirming the transfer.
     *
     * @throws PaymentException When this is not a pending bank transfer or the date is in the future.
     */
    public function mark_received(DateTimeImmutable $received_at, string $reference, string $note, int $actor_id): void
    {
        if (PaymentMethod::BankTransfer() !== $this->method || PaymentKind::Payment() !== $this->kind) {
            throw new PaymentException(\esc_html__('Only bank transfers can be marked as received.', 'amelia-stay'), 'ameliastay_payment_not_bank_transfer', 409);
        }
        if ($received_at > new DateTimeImmutable('now', new DateTimeZone('UTC'))) {
            throw new PaymentException(\esc_html__('The received date cannot be in the future.', 'amelia-stay'), 'ameliastay_payment_received_at_future', 422);
        }
        $this->assert_pending(PaymentStatus::Succeeded());
        $this->status = PaymentStatus::Succeeded();
        $this->entry = new ManualEntry('' !== $reference ? $reference : null, '' !== $note ? $note : $this->entry->note, $received_at, $this->entry->due_date);
        $this->recorded_by = $actor_id;
    }
    /**
     * Void a manual payment entered by mistake. The record stays, excluded from totals.
     *
     * @param int               $actor_id Admin who voids the record.
     * @param string            $reason   Required explanation.
     * @param DateTimeImmutable $at       UTC time of the void.
     *
     * @throws PaymentException When the record cannot be voided or the reason is empty.
     */
    public function void(int $actor_id, string $reason, DateTimeImmutable $at): void
    {
        $reason = \trim($reason);
        if ('' === $reason || \mb_strlen($reason) > self::VOID_REASON_MAX_LENGTH) {
            throw new PaymentException(\esc_html__('A reason of up to 1000 characters is required to void a payment.', 'amelia-stay'), 'ameliastay_payment_void_reason_required', 422);
        }
        $this->assert_voidable();
        $this->status = PaymentStatus::Voided();
        $this->void = new PaymentVoid($at, $actor_id, $reason);
    }
    /**
     * Only manual payments without refunds, completed or pending, can be voided.
     *
     * @throws PaymentException When the record is not voidable.
     */
    private function assert_voidable(): void
    {
        $voidable = PaymentKind::Payment() === $this->kind && $this->method->is_manual() && (PaymentStatus::Succeeded() === $this->status || PaymentStatus::Pending() === $this->status) && 0 === $this->refunded_amount_cents;
        if (!$voidable) {
            throw new PaymentException(\esc_html__('Only manually recorded payments without refunds can be voided.', 'amelia-stay'), 'ameliastay_payment_void_not_allowed', 409);
        }
    }
    /**
     * Reject a transition that does not start from pending.
     *
     * @param PaymentStatus $target Requested status.
     *
     * @throws PaymentException When the record is not pending.
     */
    private function assert_pending(PaymentStatus $target): void
    {
        if (PaymentStatus::Pending() !== $this->status) {
            throw new PaymentException(\esc_html(\sprintf(
                /* translators: 1: current payment status, 2: requested payment status. */
                \__('A payment cannot move from %1$s to %2$s.', 'amelia-stay'),
                $this->status->value,
                $target->value
            )), 'ameliastay_payment_invalid_transition', 409);
        }
    }
    /**
     * Ledger status for a refund record from the gateway result.
     *
     * @param PaymentStatus $gateway_status Status the gateway reported.
     */
    private static function refund_status(PaymentStatus $gateway_status): PaymentStatus
    {
        switch ($gateway_status) {
            case PaymentStatus::Pending():
                return PaymentStatus::Pending();
            case PaymentStatus::Failed():
                return PaymentStatus::Failed();
            default:
                return PaymentStatus::Succeeded();
        }
    }
}
