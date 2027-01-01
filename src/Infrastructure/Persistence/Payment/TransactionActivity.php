<?php

/**
 * Transaction activity from the booking audit log.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Persistence\Payment;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Booking\ValueObject\AuditEvent;
use AmeliaStay\Domain\Payment\Entity\Payment;
use AmeliaStay\Domain\Payment\ValueObject\PaymentKind;
use AmeliaStay\Domain\Payment\ValueObject\PaymentMethod;
use AmeliaStay\Domain\Payment\ValueObject\PaymentStatus;
/**
 * Picks the audit events that belong to one payment or refund record.
 */
final class TransactionActivity
{
    /**
     * @var TransactionRowMapper
     */
    private \AmeliaStay\Infrastructure\Persistence\Payment\TransactionRowMapper $mapper;
    /** Events whose payload reason becomes the entry note. */
    private const REASON_EVENTS = array(AuditEvent::PAYMENT_VOIDED, AuditEvent::BOOKING_BALANCE_ADJUSTED, AuditEvent::BOOKING_BALANCE_ADJUSTMENT_PENDING, AuditEvent::BOOKING_BALANCE_ADJUSTMENT_DROPPED);
    /**
     * Constructor.
     *
     * @param TransactionRowMapper $mapper Date formatting.
     */
    public function __construct(\AmeliaStay\Infrastructure\Persistence\Payment\TransactionRowMapper $mapper)
    {
        $this->mapper = $mapper;
    }
    /**
     * Activity for a record, newest first.
     *
     * @param Payment                        $record Ledger record.
     * @param array<int,array<string,mixed>> $audit  Booking audit rows (find_by_booking shape).
     * @return array<int,array{id:int,action:string,actor:?array{id:int,name:string},occurred_at:?string,note:?string,amount_cents:?int,method:?string}>
     */
    public function for_record(Payment $record, array $audit): array
    {
        $items = array();
        foreach ($audit as $row) {
            $action = $this->action($record, $row);
            if (null === $action) {
                continue;
            }
            $payload = \is_array($row['payload'] ?? null) ? $row['payload'] : array();
            $items[] = array('id' => (int) $row['id'], 'action' => $action, 'actor' => self::actor($row), 'occurred_at' => $this->mapper->date((string) $row['created_at']), 'note' => \in_array($row['event'], self::REASON_EVENTS, \true) ? (string) ($payload['reason'] ?? '') : null, 'amount_cents' => self::amount($action, $payload), 'method' => 'refund_recorded' === $action ? (string) $payload['method'] : null);
        }
        return array() !== $items ? \array_reverse($items) : $this->fallback($record);
    }
    /**
     * Amount an entry carries: the refund staff paid out, or the balance written off (AMST-159).
     *
     * @param string              $action  Activity action.
     * @param array<string,mixed> $payload Audit payload.
     */
    private static function amount(string $action, array $payload): ?int
    {
        switch ($action) {
            case 'refund_recorded':
                return (int) ($payload['refunded_amount_cents'] ?? 0);
            case 'balance_adjusted':
            case 'balance_adjustment_pending':
            case 'balance_adjustment_dropped':
                return (int) ($payload['amount_cents'] ?? 0);
            default:
                return null;
        }
    }
    /**
     * Records written before the ledger have no matching audit events; show the record itself.
     *
     * @param Payment $record Ledger record.
     * @return array<int,array{id:int,action:string,actor:null,occurred_at:?string,note:null,amount_cents:null,method:null}>
     */
    private function fallback(Payment $record): array
    {
        switch (\true) {
            case PaymentKind::Payment() === $record->kind:
                $action = 'created';
                break;
            case PaymentStatus::Succeeded() === $record->status:
                $action = 'refunded';
                break;
            case PaymentStatus::Pending() === $record->status:
                $action = 'refund_requested';
                break;
            default:
                $action = 'refund_failed';
                break;
        }
        return array(array('id' => (int) $record->id, 'action' => $action, 'actor' => null, 'occurred_at' => $this->mapper->date($record->created_at->format('Y-m-d H:i:s')), 'note' => null, 'amount_cents' => null, 'method' => null));
    }
    /**
     * Activity action for an audit row, or null when the row belongs to another record.
     *
     * @param Payment             $record Ledger record.
     * @param array<string,mixed> $row    Audit row.
     */
    private function action(Payment $record, array $row): ?string
    {
        $payload = \is_array($row['payload'] ?? null) ? $row['payload'] : array();
        if (self::linked_id($record, (string) $row['event'], $payload) !== $record->id) {
            return null;
        }
        switch ((string) $row['event']) {
            case AuditEvent::PAYMENT_SUCCEEDED:
                return PaymentMethod::BankTransfer() === $record->method ? 'marked_received' : 'created';
            case AuditEvent::PAYMENT_TRANSFER_EXPECTED:
                return 'created';
            case AuditEvent::PAYMENT_FAILED:
                return 'failed';
            case AuditEvent::PAYMENT_VOIDED:
                return 'voided';
            case AuditEvent::PAYMENT_REFUND_REQUESTED:
                return 'refund_requested';
            case AuditEvent::PAYMENT_REFUNDED:
            case AuditEvent::PAYMENT_PARTIALLY_REFUNDED:
                return self::refund_action($payload);
            case AuditEvent::PAYMENT_REFUND_FAILED:
                return 'refund_failed';
            case AuditEvent::BOOKING_BALANCE_ADJUSTED:
                return 'balance_adjusted';
            case AuditEvent::BOOKING_BALANCE_ADJUSTMENT_PENDING:
                return 'balance_adjustment_pending';
            case AuditEvent::BOOKING_BALANCE_ADJUSTMENT_DROPPED:
                return 'balance_adjustment_dropped';
            default:
                return null;
        }
    }
    /**
     * Ledger record an audit row belongs to.
     *
     * Refund events name the refund as refund_payment_id. An adjustment staff started
     * from a refund row (AMST-159) came with no refund of its own, so it names that row
     * as payment_id instead.
     *
     * @param Payment             $record  Ledger record.
     * @param string              $event   Audit event.
     * @param array<string,mixed> $payload Audit payload.
     */
    private static function linked_id(Payment $record, string $event, array $payload): int
    {
        if (PaymentKind::Refund() !== $record->kind) {
            return (int) ($payload['payment_id'] ?? 0);
        }
        $refund_id = (int) ($payload['refund_payment_id'] ?? 0);
        return 0 === $refund_id && AuditEvent::BOOKING_BALANCE_ADJUSTED === $event ? (int) ($payload['payment_id'] ?? 0) : $refund_id;
    }
    /**
     * A refund staff paid out by hand (AMST-184) reads differently from a gateway refund.
     *
     * @param array<string,mixed> $payload Audit payload.
     */
    private static function refund_action(array $payload): string
    {
        $method = PaymentMethod::tryFrom((string) ($payload['method'] ?? ''));
        return null !== $method && $method->is_manual() ? 'refund_recorded' : 'refunded';
    }
    /**
     * Staff member behind an audit row; null for system and gateway events.
     *
     * @param array<string,mixed> $row Audit row.
     * @return array{id:int,name:string}|null
     */
    private static function actor(array $row): ?array
    {
        if ('admin' !== $row['actor_type'] || empty($row['actor_id'])) {
            return null;
        }
        return array('id' => (int) $row['actor_id'], 'name' => (string) ($row['actor_name'] ?? ''));
    }
}
