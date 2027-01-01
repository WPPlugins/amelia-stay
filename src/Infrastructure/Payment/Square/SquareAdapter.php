<?php

/**
 * Square payment gateway adapter.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Payment\Square;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Payment\Service\SquareAmountPolicy;
use AmeliaStay\Application\Payment\Service\PaymentAmountTooSmall;
use AmeliaStay\Domain\Exception\PaymentException;
use AmeliaStay\Domain\Payment\Port\ImmediateChargeGatewayInterface;
use AmeliaStay\Domain\Payment\ValueObject\PaymentIntentResult;
use AmeliaStay\Domain\Payment\ValueObject\PaymentStatus;
use AmeliaStay\Domain\Payment\ValueObject\RefundResult;
use AmeliaStay\Infrastructure\Payment\Square\Connect\SquareConnection;
/**
 * Charges the token the Square Web Payments SDK gives the guest's browser, like Square does
 * in Trafft: the card or wallet form is on the site and nothing redirects.
 *
 * The booking confirm request carries the token; the payment is created with autocomplete,
 * so it is usually completed or declined in that request. A completed payment comes back
 * with its ID as the charge ID, which the booking flow records at once; a declined one
 * fails the checkout. The Square payment ID is both the gateway transaction ID and the
 * charge ID that refunds use.
 *
 * The payment flow stores the attempt under charge_key() before the charge, so a charge whose
 * answers were lost is found again through payments() (SquarePayments::find()).
 */
class SquareAdapter implements ImmediateChargeGatewayInterface
{
    /**
     * @var SquareClient
     */
    private \AmeliaStay\Infrastructure\Payment\Square\SquareClient $client;
    /**
     * Square's limit on idempotency keys.
     */
    private const KEY_LENGTH = 45;
    /**
     * Seller connection set by set_credentials().
     *
     * @var SquareConnection|null
     */
    private ?SquareConnection $connection = null;
    /**
     * Constructor.
     *
     * @param SquareClient $client Square API client.
     */
    public function __construct(\AmeliaStay\Infrastructure\Payment\Square\SquareClient $client)
    {
        $this->client = $client;
    }
    /**
     * {@inheritDoc}
     */
    public function get_gateway_name(): string
    {
        return 'square';
    }
    /**
     * Use a property's Square connection.
     *
     * @param string $encrypted_credentials SquareConnection::credentials() payload.
     *
     * @throws PaymentException When no seller is connected.
     */
    public function set_credentials(string $encrypted_credentials): void
    {
        $connection = SquareConnection::from_credentials($encrypted_credentials);
        if (null === $connection) {
            throw self::not_connected();
        }
        $this->connection = $connection;
    }
    /**
     * Charge the guest's Square token for the booking.
     *
     * The plugin amount (hundredths) is sent in Square's smallest denomination (GatewayAmountUnits).
     *
     * @param int                  $amount_cents Amount in plugin hundredths.
     * @param string               $currency     ISO-4217 currency.
     * @param array<string, mixed> $metadata     booking_id, source_id and an optional verification_token.
     * @return PaymentIntentResult Square payment ID; the charge ID is set when the payment completed.
     *
     * @throws PaymentException When the token is missing, the card is declined or Square cannot be reached.
     */
    public function create_payment_intent(int $amount_cents, string $currency, array $metadata): PaymentIntentResult
    {
        $connection = $this->connection();
        $booking_id = (string) ($metadata['booking_id'] ?? '');
        $source_id = (string) ($metadata['source_id'] ?? '');
        if (null === $connection->location_id) {
            throw new PaymentException(\esc_html__('Square is not set up for this property.', 'amelia-stay'), 'ameliastay_square_no_config', 422);
        }
        if ('' === $source_id) {
            throw new PaymentException(\esc_html__('Enter the card details to pay with Square.', 'amelia-stay'), 'ameliastay_square_source_required', 422);
        }
        if (\strtolower($currency) !== $connection->currency) {
            throw new PaymentException(\esc_html__('Square cannot charge this booking currency.', 'amelia-stay'), 'ameliastay_square_currency_mismatch', 422);
        }
        $body = array(
            // The same booking and token never charge twice, even when the request is repeated.
            'idempotency_key' => $this->charge_key($metadata),
            'source_id' => $source_id,
            'amount_money' => self::money($amount_cents, $currency),
            'location_id' => $connection->location_id,
            'reference_id' => \AmeliaStay\Infrastructure\Payment\Square\SquarePayments::reference($booking_id),
            /* translators: %s: booking ID. */
            'note' => \sprintf(\__('Booking #%s', 'amelia-stay'), $booking_id),
            'autocomplete' => \true,
        );
        $verification = (string) ($metadata['verification_token'] ?? '');
        if ('' !== $verification) {
            $body['verification_token'] = $verification;
        }
        $payment = $this->charge($connection, $body, $amount_cents);
        $state = \AmeliaStay\Infrastructure\Payment\Square\SquarePaymentState::of($payment);
        return new PaymentIntentResult($payment['id'], '', \AmeliaStay\Infrastructure\Payment\Square\SquarePaymentState::plugin_amount($payment['amount_money'] ?? null, $amount_cents), $state['currency'] ?? \strtolower($currency), 'succeeded' === $state['status'] ? $payment['id'] : null, \AmeliaStay\Infrastructure\Payment\Square\SquarePaymentState::completed($payment));
    }
    /**
     * Idempotency key of the charge: one per booking and token.
     *
     * @param array<string, mixed> $metadata booking_id and source_id.
     */
    public function charge_key(array $metadata): string
    {
        return self::key('payment|' . (string) ($metadata['booking_id'] ?? '') . '|' . (string) ($metadata['source_id'] ?? ''));
    }
    /**
     * Only a charge whose answers were all lost has an unknown outcome; a refusal, a request
     * rejected before it was sent and a token Square refused made no payment.
     *
     * @param \Throwable $failure What create_payment_intent() threw.
     */
    public function charge_outcome_unknown(\Throwable $failure): bool
    {
        return \AmeliaStay\Infrastructure\Payment\Square\SquareChargeOutcomeUnknown::marks($failure);
    }
    /**
     * Payments of the connected seller, for the cleanup task (SquarePaymentReconciler).
     *
     * @throws PaymentException When no seller is connected.
     */
    public function payments(): \AmeliaStay\Infrastructure\Payment\Square\SquarePayments
    {
        return new \AmeliaStay\Infrastructure\Payment\Square\SquarePayments($this->client, $this->connection());
    }
    /**
     * State of a Square payment.
     *
     * @param string $payment_intent_id Square payment ID.
     * @return array{status: string, amount: int|null, currency: string|null, charge_id: string|null, session_token: string}
     *         Status succeeded, pending or failed.
     *
     * @throws PaymentException When Square cannot be reached.
     */
    public function retrieve_payment_intent(string $payment_intent_id): array
    {
        return \AmeliaStay\Infrastructure\Payment\Square\SquarePaymentState::of($this->payments()->payment($payment_intent_id));
    }
    /**
     * Refund a Square payment.
     *
     * @param string      $payment_intent_id Square payment ID (the charge ID).
     * @param int|null    $amount_cents      Amount in plugin hundredths; null refunds what is left of the payment.
     * @param string|null $currency          Currency of the payment.
     * @param string|null $idempotency_key   Square keeps refund keys, so a repeated request is not refunded twice.
     *
     * @throws PaymentException When Square refuses, or the outcome is unknown.
     */
    public function refund(string $payment_intent_id, ?int $amount_cents = null, ?string $currency = null, ?string $idempotency_key = null): RefundResult
    {
        $connection = $this->connection();
        $money = null === $amount_cents ? $this->refundable($connection, $payment_intent_id) : self::money($amount_cents, (string) ($currency ?? $connection->currency));
        $response = $this->client->call($connection, 'POST', 'v2/refunds', array('idempotency_key' => self::refund_key($idempotency_key, $payment_intent_id), 'payment_id' => $payment_intent_id, 'amount_money' => $money));
        $refund = $response['body']['refund'] ?? null;
        if (200 !== $response['status'] || !\is_array($refund) || !\is_string($refund['id'] ?? null)) {
            $failure = self::refund_failure($response);
            throw $failure;
        }
        return new RefundResult($refund['id'], \AmeliaStay\Infrastructure\Payment\Square\SquarePaymentState::refunded_amount($refund, $money, $amount_cents), self::refund_outcome((string) ($refund['status'] ?? '')));
    }
    /**
     * Current outcome of a refund issued earlier.
     *
     * @param string $refund_id Square refund ID.
     *
     * @throws PaymentException When Square cannot be reached.
     */
    public function refund_status(string $refund_id): PaymentStatus
    {
        $response = $this->client->call($this->connection(), 'GET', 'v2/refunds/' . \rawurlencode($refund_id));
        $refund = $response['body']['refund'] ?? null;
        if (200 !== $response['status'] || !\is_array($refund)) {
            throw new PaymentException(\esc_html(\AmeliaStay\Infrastructure\Payment\Square\SquareClient::error_detail($response)), 'ameliastay_square_refund_failed', 502);
        }
        return self::refund_outcome((string) ($refund['status'] ?? ''));
    }
    /**
     * Square events do not reach this plugin; payments are confirmed on return and by the cleanup task.
     *
     * @param string $payload        Raw payload.
     * @param string $sig_header     Signature header.
     * @param string $webhook_secret Signing secret.
     *
     * @throws \BadMethodCallException Always.
     */
    public function construct_webhook_event(string $payload, string $sig_header, string $webhook_secret): object
    {
        unset($payload, $sig_header, $webhook_secret);
        throw new \BadMethodCallException('Square payments are not confirmed through webhooks.');
    }
    /**
     * What is left to refund of a payment, in Square's unit.
     *
     * @param SquareConnection $connection Seller connection.
     * @param string           $payment_id Payment ID.
     * @return array{amount: int, currency: string}
     *
     * @throws PaymentException When Square cannot be reached.
     */
    private function refundable(SquareConnection $connection, string $payment_id): array
    {
        $payment = (new \AmeliaStay\Infrastructure\Payment\Square\SquarePayments($this->client, $connection))->payment($payment_id);
        $amount = (int) ($payment['amount_money']['amount'] ?? 0) - (int) ($payment['refunded_money']['amount'] ?? 0);
        return array('amount' => \max(0, $amount), 'currency' => (string) ($payment['amount_money']['currency'] ?? ''));
    }
    /**
     * Refund error: declined when Square refused, otherwise an unknown outcome.
     *
     * @param array{status: int, body: array<string, mixed>|null} $response Square response.
     */
    private static function refund_failure(array $response): PaymentException
    {
        if (PaymentException::is_refund_refusal($response['status'])) {
            return new PaymentException(\esc_html(\AmeliaStay\Infrastructure\Payment\Square\SquareClient::error_detail($response)), 'ameliastay_refund_gateway_declined', 502);
        }
        return new PaymentException(\esc_html(\AmeliaStay\Infrastructure\Payment\Square\SquareClient::error_detail($response)), 'ameliastay_square_refund_failed', 502);
    }
    /**
     * Square money object: the plugin amount in the currency's smallest denomination.
     *
     * @param int    $amount_cents Amount in plugin hundredths.
     * @param string $currency     ISO-4217 currency.
     * @return array{amount: int, currency: string}
     */
    private static function money(int $amount_cents, string $currency): array
    {
        return array('amount' => SquareAmountPolicy::for_currency($currency)->to_gateway($amount_cents), 'currency' => \strtoupper($currency));
    }
    /**
     * Refund idempotency key.
     *
     * Square keeps keys per seller, and the caller's key is built from this site's row IDs,
     * so the Square payment ID is mixed in: another site connected to the same seller can
     * produce the same key for a different payment.
     *
     * @param string|null $key        Key from the caller.
     * @param string      $payment_id Square payment ID.
     */
    private static function refund_key(?string $key, string $payment_id): string
    {
        if (null === $key || '' === $key) {
            return \bin2hex(\random_bytes(16));
        }
        return self::key($key . '|' . $payment_id);
    }
    /**
     * Idempotency key within Square's 45 characters, derived from a seed.
     *
     * @param string $seed What makes the request unique.
     */
    private static function key(string $seed): string
    {
        return \substr('amst-' . \hash('sha256', $seed), 0, self::KEY_LENGTH);
    }
    /**
     * Payment error: declined when Square refused the card, otherwise a failure.
     *
     * @param array{status: int, body: array<string, mixed>|null} $response Square response.
     * @param \Throwable|null                                     $previous SquareChargeOutcomeUnknown when no answer said whether the payment was made.
     */
    private static function payment_failure(array $response, ?\Throwable $previous = null): PaymentException
    {
        if ($response['status'] >= 400 && $response['status'] < 500 && 401 !== $response['status']) {
            return new PaymentException(\esc_html(\AmeliaStay\Infrastructure\Payment\Square\SquareClient::error_detail($response)), 'ameliastay_square_payment_declined', 402);
        }
        return new PaymentException(\esc_html(\AmeliaStay\Infrastructure\Payment\Square\SquareClient::error_detail($response)), 'ameliastay_square_payment_failed', 502, array(), $previous);
    }
    /**
     * Create the payment, asking again when the answer was lost.
     *
     * @param SquareConnection     $connection   Seller connection.
     * @param array<string, mixed> $body         CreatePayment body with its idempotency key.
     * @param int                  $amount_cents Plugin amount of the body, for a too-small refusal.
     * @return array<string, mixed> Square payment.
     *
     * @throws PaymentException When Square refuses, or the outcome stays unknown (marked SquareChargeOutcomeUnknown).
     */
    private function charge(SquareConnection $connection, array $body, int $amount_cents): array
    {
        $response = $this->client->call($connection, 'POST', 'v2/payments', $body);
        if (self::outcome_unknown($response['status'])) {
            // Same idempotency key: Square answers with the payment it already made, or makes it now.
            $response = $this->client->call($connection, 'POST', 'v2/payments', $body);
        }
        $payment = $response['body']['payment'] ?? null;
        if (200 === $response['status'] && \is_array($payment) && \is_string($payment['id'] ?? null)) {
            return $payment;
        }
        if (\AmeliaStay\Infrastructure\Payment\Square\SquareClient::amount_too_low($response)) {
            $too_small = PaymentAmountTooSmall::refused('square', $amount_cents, (string) $body['amount_money']['currency'], SquareAmountPolicy::for_currency((string) $body['amount_money']['currency']));
            throw $too_small;
        }
        if (!self::outcome_unknown($response['status'])) {
            $failure = self::payment_failure($response);
            throw $failure;
        }
        // Void whatever the key created. Square answers 200 also when it found no payment and does
        // not document voiding a completed one, so even a 200 does not prove that no money was
        // taken: the attempt and the booking stay pending for the cleanup task either way.
        $this->client->call($connection, 'POST', 'v2/payments/cancel', array('idempotency_key' => $body['idempotency_key']));
        $failure = self::payment_failure($response, new \AmeliaStay\Infrastructure\Payment\Square\SquareChargeOutcomeUnknown('No Square answer said whether the payment was made.'));
        throw $failure;
    }
    /**
     * Whether Square may have made the payment although no answer said so.
     *
     * @param int $status HTTP status; 0 when Square could not be reached.
     */
    private static function outcome_unknown(int $status): bool
    {
        return 0 === $status || 429 === $status || $status >= 500;
    }
    /**
     * Payment status of a Square refund status.
     *
     * @param string $status PENDING, COMPLETED, REJECTED or FAILED.
     */
    private static function refund_outcome(string $status): PaymentStatus
    {
        switch ($status) {
            case 'COMPLETED':
                return PaymentStatus::Refunded();
            case 'PENDING':
                return PaymentStatus::Pending();
            default:
                return PaymentStatus::Failed();
        }
    }
    /**
     * The connection set by set_credentials().
     *
     * @throws PaymentException When none was set.
     */
    private function connection(): SquareConnection
    {
        if (null === $this->connection) {
            throw self::not_connected();
        }
        return $this->connection;
    }
    /**
     * Error for a property without a Square seller.
     */
    private static function not_connected(): PaymentException
    {
        return new PaymentException(\esc_html__('Square is not connected for this property.', 'amelia-stay'), 'ameliastay_square_no_config', 422);
    }
}
