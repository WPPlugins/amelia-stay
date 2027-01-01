<?php

/**
 * State of a Square payment.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Payment\Square;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Payment\Service\SquareAmountPolicy;
/**
 * Maps a Square payment onto the state the payment flow reads.
 *
 * At checkout (of()) only a completed payment from a source whose funds cannot be pulled
 * back confirms a booking: bank debits (ACH) can be returned after Square completes them.
 * The cleanup task (reconciled()) records a completed bank debit too, so a paid booking is
 * not left pending forever.
 */
final class SquarePaymentState
{
    /**
     * A payment that may confirm a booking.
     */
    private const COMPLETED = 'COMPLETED';
    /**
     * Sources that must not confirm a booking even when completed.
     *
     * @var list<string>
     */
    private const REJECTED_SOURCES = array('BANK_ACCOUNT');
    /**
     * State of a Square payment.
     *
     * Square amounts are in the currency's smallest denomination; the amount here is converted
     * to plugin hundredths (GatewayAmountUnits), the unit of `amst_payments.amount_cents`.
     *
     * @param array<string, mixed> $payment Square payment.
     * @return array{status: string, amount: int|null, currency: string|null, charge_id: string|null, session_token: string}
     *         Status succeeded, pending or failed; the charge ID is set when it succeeded.
     */
    public static function of(array $payment): array
    {
        $status = (string) ($payment['status'] ?? '');
        $amount = $payment['amount_money']['amount'] ?? null;
        $currency = $payment['amount_money']['currency'] ?? null;
        $settled = self::COMPLETED === $status && !\in_array($payment['source_type'] ?? null, self::REJECTED_SOURCES, \true);
        // A completed bank debit does not confirm a booking here, but the money was taken: it stays
        // pending, never failed; the cleanup task records it (reconciled()).
        $outcome = \in_array($status, array('APPROVED', 'PENDING', self::COMPLETED), \true) ? 'pending' : 'failed';
        return array('status' => $settled ? 'succeeded' : $outcome, 'amount' => \is_int($amount) && \is_string($currency) ? SquareAmountPolicy::for_currency($currency)->from_gateway($amount) : null, 'currency' => \is_string($currency) ? \strtolower($currency) : null, 'charge_id' => $settled && \is_string($payment['id'] ?? null) ? $payment['id'] : null, 'session_token' => '');
    }
    /**
     * Plugin amount (hundredths) of the money Square charged for a requested plugin amount: the
     * amount asked for when Square took exactly its rounded value, otherwise what Square reports.
     *
     * @param mixed $money     Square money object of the payment.
     * @param int   $requested Plugin amount asked for.
     */
    public static function plugin_amount($money, int $requested): int
    {
        if (!\is_array($money) || !\is_int($money['amount'] ?? null) || !\is_string($money['currency'] ?? null)) {
            return $requested;
        }
        return SquareAmountPolicy::for_currency($money['currency'])->reconcile($requested, $money['amount']);
    }
    /**
     * Plugin amount (hundredths) of a refund.
     *
     * @param array<string, mixed>                 $refund    Square refund.
     * @param array{amount: int, currency: string} $sent      Money sent in the refund request (Square's unit).
     * @param int|null                             $requested Plugin amount asked for; null for a full refund.
     */
    public static function refunded_amount(array $refund, array $sent, ?int $requested): int
    {
        $money = \is_int($refund['amount_money']['amount'] ?? null) ? $refund['amount_money'] + array('currency' => $sent['currency']) : $sent;
        return self::plugin_amount($money, $requested ?? SquareAmountPolicy::for_currency($sent['currency'])->from_gateway($sent['amount']));
    }
    /**
     * Whether Square took the money: the payment completed, whatever its source.
     *
     * @param array<string, mixed> $payment Square payment.
     */
    public static function completed(array $payment): bool
    {
        return self::COMPLETED === ($payment['status'] ?? null);
    }
    /**
     * State the cleanup task acts on for a payment the checkout did not record.
     *
     * Unlike of(), a completed bank debit succeeds: Square creates it PENDING and completes it
     * when the transfer finished (up to two to three business days), so leaving it pending
     * would keep a paid booking unconfirmed forever. A completed payment with any refund, even
     * one Square has not finished (the checkout gave it back because it could not record it),
     * fails, so the booking expires instead of being confirmed.
     *
     * @param array<string, mixed> $payment Square payment.
     * @return array{payment_id: string, status: string, amount: int|null, currency: string|null, charge_id: string|null}
     *         Status succeeded, pending or failed; the charge ID is set when it succeeded.
     */
    public static function reconciled(array $payment): array
    {
        $state = self::of($payment);
        $id = (string) ($payment['id'] ?? '');
        $refunded = (int) ($payment['refunded_money']['amount'] ?? 0) > 0 || array() !== ($payment['refund_ids'] ?? array());
        $status = $state['status'];
        if (self::completed($payment)) {
            $status = $refunded ? 'failed' : 'succeeded';
        }
        return array('payment_id' => $id, 'status' => $status, 'amount' => $state['amount'], 'currency' => $state['currency'], 'charge_id' => 'succeeded' === $status && '' !== $id ? $id : null);
    }
}
