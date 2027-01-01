<?php

/**
 * Maps ledger rows to the Transactions API shape.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Persistence\Payment;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Payment\Service\PaymentGatewayRegistry;
use AmeliaStay\Infrastructure\Container\ContainerFactory;
use AmeliaStay\Application\Payment\Service\TransactionActionPolicy;
use AmeliaStay\Domain\Payment\ReadModel\TransactionReference;
use AmeliaStay\Domain\Payment\ValueObject\PaymentFailureReason;
use AmeliaStay\Domain\Payment\ValueObject\PaymentKind;
use AmeliaStay\Domain\Payment\ValueObject\PaymentMethod;
use AmeliaStay\Domain\Payment\ValueObject\PaymentStatus;
use AmeliaStay\Infrastructure\Persistence\Guest\GuestMapper;
use DateTimeImmutable;
use DateTimeZone;
/**
 * Builds list items (AMST-157 contract) from TransactionLedgerQuery rows.
 */
final class TransactionRowMapper
{
    /**
     * @var GuestMapper
     */
    private GuestMapper $guests;
    /**
     * @var string
     */
    private string $timezone;
    /**
     * @var TransactionActionPolicy
     */
    private TransactionActionPolicy $policy;
    /**
     * Registered gateway contributions.
     *
     * @var PaymentGatewayRegistry
     */
    private PaymentGatewayRegistry $gateways;
    /**
     * Constructor.
     *
     * @param GuestMapper                 $guests   Guest PII decryption.
     * @param string                      $timezone Property timezone for dates.
     * @param TransactionActionPolicy     $policy   Which actions a row allows.
     * @param PaymentGatewayRegistry|null $gateways Registered gateway contributions.
     */
    public function __construct(GuestMapper $guests, string $timezone, TransactionActionPolicy $policy, ?PaymentGatewayRegistry $gateways = null)
    {
        $this->guests = $guests;
        $this->timezone = $timezone;
        $this->policy = $policy;
        $this->gateways = $gateways ?? ContainerFactory::get_container()->get(PaymentGatewayRegistry::class);
    }
    /**
     * List item for one row.
     *
     * @param array<string,mixed> $row Ledger row.
     * @return array<string,mixed>
     */
    public function item(array $row): array
    {
        $is_refund = 'refund' === $row['kind'];
        return array(
            'id' => (int) $row['id'],
            'type' => (string) $row['tx_type'],
            'status' => (string) $row['tx_status'],
            'method' => (string) $row['method'],
            'gateway' => $this->gateway($row),
            'amount_cents' => (int) $row['amount_cents'],
            'refunded_cents' => $is_refund ? 0 : (int) $row['refunded_cents'],
            'currency' => \strtoupper((string) $row['currency']),
            'transaction_date' => $this->date((string) $row['transaction_at']),
            // Date an expected bank transfer is due (Y-m-d, property timezone); null when none was promised.
            'due_date' => self::text($row['due_date'] ?? null),
            'booking' => array('id' => (int) $row['booking_id'], 'booking_number' => (string) $row['booking_number']),
            'guest' => $this->guest($row),
            'payment' => $is_refund && null !== $row['parent_payment_id'] ? array('id' => (int) $row['parent_payment_id'], 'transaction_date' => $this->date((string) $row['parent_transaction_at']), 'amount_cents' => (int) $row['parent_amount_cents']) : null,
            'gateway_reference' => $this->gateway_reference($row),
            'reference' => TransactionReference::visible((string) $row['method'], self::text($row['reference'] ?? null)),
            'is_manual' => $this->is_manual($row),
            // `gateway_unavailable` when the payment could not be verified because its gateway was not available.
            'failure_reason' => PaymentFailureReason::of((string) $row['stored_status'], self::text($row['note'] ?? null)),
            'available_actions' => $this->policy->available(PaymentKind::from((string) $row['kind']), PaymentMethod::from_gateway((string) $row['method']), PaymentStatus::from((string) $row['stored_status']), (int) $row['active_refunds'], (int) $row['amount_cents'] - (int) $row['refunded_cents'], $this->gateways->has((string) $row['gateway'])),
        );
    }
    /**
     * Search matches booking number, guest contact, and manual or gateway references.
     *
     * @param array<string,mixed> $row Ledger row.
     */
    public function search_text(array $row): string
    {
        $contact = $this->guests->booking_contact_from_row($row);
        return \implode(' ', array((string) $row['booking_number'], (string) $contact['name'], (string) $contact['email'], (string) $this->gateway_reference($row), (string) ($row['gateway_charge_id'] ?? ''), (string) ($row['reference'] ?? '')));
    }
    /**
     * ISO 8601 in the property's offset.
     *
     * @param string|null $utc UTC datetime from the database.
     */
    public function date(?string $utc): ?string
    {
        if (null === $utc || '' === $utc) {
            return null;
        }
        return (new DateTimeImmutable($utc, new DateTimeZone('UTC')))->setTimezone(new DateTimeZone($this->timezone))->format('Y-m-d\TH:i:sP');
    }
    /**
     * Gateway reference: intent or capture for payments, refund id for refunds; none for manual entries.
     *
     * @param array<string,mixed> $row Ledger row.
     */
    public function gateway_reference(array $row): ?string
    {
        if ($this->is_manual($row)) {
            return null;
        }
        if ('refund' === $row['kind']) {
            return self::text($row['gateway_refund_id']);
        }
        $by_transaction = $this->gateways->get((string) $row['gateway'])->refund_by_transaction_id ?? TransactionReference::uses_transaction_id((string) $row['gateway']);
        return $by_transaction ? self::text($row['gateway_transaction_id']) : self::text($row['gateway_charge_id']);
    }
    /**
     * Processing gateway; null for manual entries.
     *
     * @param array<string,mixed> $row Ledger row.
     */
    private function gateway(array $row): ?string
    {
        return !$this->is_manual($row) && $this->gateways->has_display_name((string) $row['gateway']) ? self::text($row['gateway']) : null;
    }
    /**
     * Recorded by staff rather than processed by a gateway.
     *
     * @param array<string,mixed> $row Ledger row.
     */
    private function is_manual(array $row): bool
    {
        return PaymentMethod::from_gateway((string) $row['method'])->is_manual();
    }
    /**
     * Guest party; null when the guest is unknown or cannot be decrypted.
     *
     * @param array<string,mixed> $row Ledger row.
     * @return array{id:int,name:string}|null
     */
    private function guest(array $row): ?array
    {
        $name = null !== $row['guest_id'] ? $this->guests->guest_name_from_row($row) : null;
        return null !== $name && '' !== $name ? array('id' => (int) $row['guest_id'], 'name' => $name) : null;
    }
    /**
     * Non-empty string or null.
     *
     * @param mixed $value Column value.
     */
    private static function text($value): ?string
    {
        return null !== $value && '' !== (string) $value ? (string) $value : null;
    }
}
