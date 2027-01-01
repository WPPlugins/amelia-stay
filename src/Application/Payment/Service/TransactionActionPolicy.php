<?php

/**
 * Which actions a transaction allows right now.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Payment\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Booking\DTO\CalendarBookingPaymentSummary;
use AmeliaStay\Domain\Payment\Entity\Payment;
use AmeliaStay\Domain\Payment\ValueObject\PaymentKind;
use AmeliaStay\Domain\Payment\ValueObject\PaymentMethod;
use AmeliaStay\Domain\Payment\ValueObject\PaymentStatus;
/**
 * Mark as received, refund, record refund, adjust balance and void availability with
 * the reason when unavailable, and the booking balance and refund due if the action
 * is confirmed, so the UI repeats no rules.
 */
final class TransactionActionPolicy
{
    /**
     * Allowed actions for one ledger record.
     *
     * @param Payment                       $record           Payment or refund record.
     * @param int                           $active_refunds   Refunds of this payment that did not fail.
     * @param CalendarBookingPaymentSummary $booking          Booking payment summary.
     * @param string|null                   $adjustment_block Why the booking balance cannot be adjusted (AMST-159), or null when it can.
     * @param bool                          $gateway_available Whether the stored gateway is registered.
     * @return array<string, array{available:bool,requires_confirmation:bool,unavailable_reason:?string,balance_due_after_cents:?int,refund_due_after_cents:?int}>
     */
    public function for_record(Payment $record, int $active_refunds, CalendarBookingPaymentSummary $booking, ?string $adjustment_block, bool $gateway_available = \true): array
    {
        $obligation = $booking->net_collected_cents + $booking->balance_due_cents - $booking->refund_due_cents;
        $after = static fn(int $change): array => array(\max(0, $obligation - ($booking->net_collected_cents + $change)), \max(0, $booking->net_collected_cents + $change - $obligation));
        $amount = $record->amount_cents;
        $refundable = $record->refundable_balance();
        $manual = $booking->refund_due_cents > 0 ? \min($refundable, $booking->refund_due_cents) : $refundable;
        return array(
            'mark_received' => self::capability(self::mark_received_reason($record->kind, $record->method, $record->status), $after($amount)),
            'refund' => self::capability(self::refund_reason($record->kind, $record->method, $record->status, $active_refunds, $gateway_available), $after(-$amount)),
            'record_refund' => self::capability(self::record_refund_reason($record->kind, $record->method, $record->status, $refundable), $after(-$manual)),
            // Writing off the whole balance is the default the dialog starts from.
            'adjust_balance' => self::capability($adjustment_block, array(0, $booking->refund_due_cents)),
            'void' => self::capability(self::void_reason($record->kind, $record->method, $record->status, $active_refunds), $after(PaymentStatus::Succeeded() === $record->status ? -$amount : 0)),
        );
    }
    /**
     * Actions available for a ledger row, without the booking context the detail adds.
     *
     * Uses the same rules as for_record(), so the list menu and the drawer agree.
     * Adjusting the balance needs the booking, so it is offered from the drawer only.
     *
     * @param PaymentKind   $kind             Payment or refund.
     * @param PaymentMethod $method           Payment method.
     * @param PaymentStatus $status           Stored status.
     * @param int           $active_refunds   Refunds of this payment that did not fail.
     * @param int           $refundable_cents Amount of this payment not yet refunded.
     * @param bool          $gateway_available Whether the stored gateway is registered.
     * @return list<string> Action keys: mark_received, refund, record_refund, void.
     */
    public function available(PaymentKind $kind, PaymentMethod $method, PaymentStatus $status, int $active_refunds, int $refundable_cents, bool $gateway_available = \true): array
    {
        $reasons = array('mark_received' => self::mark_received_reason($kind, $method, $status), 'refund' => self::refund_reason($kind, $method, $status, $active_refunds, $gateway_available), 'record_refund' => self::record_refund_reason($kind, $method, $status, $refundable_cents), 'void' => self::void_reason($kind, $method, $status, $active_refunds));
        return \array_keys(\array_filter($reasons, static fn(?string $reason): bool => null === $reason));
    }
    /**
     * Why a record cannot be marked as received, or null when it can.
     *
     * @param PaymentKind   $kind   Payment or refund.
     * @param PaymentMethod $method Payment method.
     * @param PaymentStatus $status Stored status.
     */
    private static function mark_received_reason(PaymentKind $kind, PaymentMethod $method, PaymentStatus $status): ?string
    {
        switch (\true) {
            case PaymentKind::Refund() === $kind:
                return 'refund_record';
            case PaymentMethod::BankTransfer() !== $method:
                return 'not_bank_transfer';
            case PaymentStatus::Voided() === $status:
                return 'voided';
            case PaymentStatus::Pending() !== $status:
                return 'not_pending';
            default:
                return null;
        }
    }
    /**
     * Why a record cannot be refunded through its gateway (full amount, MVP), or null when it can.
     *
     * @param PaymentKind   $kind           Payment or refund.
     * @param PaymentMethod $method         Payment method.
     * @param PaymentStatus $status         Stored status.
     * @param int           $active_refunds Refunds that did not fail.
     * @param bool          $gateway_available Whether the stored gateway is registered.
     */
    private static function refund_reason(PaymentKind $kind, PaymentMethod $method, PaymentStatus $status, int $active_refunds, bool $gateway_available): ?string
    {
        switch (\true) {
            case PaymentKind::Refund() === $kind:
                return 'refund_record';
            case $method->is_manual() || !$gateway_available:
                return 'not_gateway';
            case $active_refunds > 0:
                return 'has_refunds';
            case PaymentStatus::Succeeded() !== $status:
                return 'not_completed';
            default:
                return null;
        }
    }
    /**
     * Why a manual refund cannot be recorded against a record, or null when it can.
     *
     * Unlike gateway refunds, partial and repeated refunds are allowed until the payment is used up.
     *
     * @param PaymentKind   $kind             Payment or refund.
     * @param PaymentMethod $method           Payment method.
     * @param PaymentStatus $status           Stored status.
     * @param int           $refundable_cents Amount not yet refunded.
     */
    private static function record_refund_reason(PaymentKind $kind, PaymentMethod $method, PaymentStatus $status, int $refundable_cents): ?string
    {
        switch (\true) {
            case PaymentKind::Refund() === $kind:
                return 'refund_record';
            case !$method->is_manual():
                return 'not_manual';
            case PaymentStatus::Voided() === $status:
                return 'voided';
            case PaymentStatus::Succeeded() !== $status:
                return 'not_completed';
            case $refundable_cents <= 0:
                return 'fully_refunded';
            default:
                return null;
        }
    }
    /**
     * Why a record cannot be voided, or null when it can.
     *
     * @param PaymentKind   $kind           Payment or refund.
     * @param PaymentMethod $method         Payment method.
     * @param PaymentStatus $status         Stored status.
     * @param int           $active_refunds Refunds that did not fail.
     */
    private static function void_reason(PaymentKind $kind, PaymentMethod $method, PaymentStatus $status, int $active_refunds): ?string
    {
        switch (\true) {
            case PaymentKind::Refund() === $kind:
                return 'refund_record';
            case !$method->is_manual():
                return 'not_manual';
            case PaymentStatus::Voided() === $status:
                return 'voided';
            case $active_refunds > 0:
                return 'has_refunds';
            case PaymentStatus::Succeeded() !== $status && PaymentStatus::Pending() !== $status:
                return 'not_completed';
            default:
                return null;
        }
    }
    /**
     * One action capability.
     *
     * @param string|null        $reason Unavailable reason; null when available.
     * @param array{0:int,1:int} $after  Balance due and refund due if confirmed.
     * @return array{available:bool,requires_confirmation:bool,unavailable_reason:?string,balance_due_after_cents:?int,refund_due_after_cents:?int}
     */
    private static function capability(?string $reason, array $after): array
    {
        return array('available' => null === $reason, 'requires_confirmation' => \true, 'unavailable_reason' => $reason, 'balance_due_after_cents' => null === $reason ? $after[0] : null, 'refund_due_after_cents' => null === $reason ? $after[1] : null);
    }
}
