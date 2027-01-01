<?php

/**
 * Value object returned after a gateway created a payment intent or an order to pay.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Payment\ValueObject;

defined( 'ABSPATH' ) || exit;

/**
 * Immutable result of a successful payment intent (or gateway order) creation.
 */
final class PaymentIntentResult
{
    /**
     * @var string
     * @readonly
     */
    public string $payment_intent_id;
    /**
     * @var string
     * @readonly
     */
    public string $client_secret;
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
     * @var string|null
     * @readonly
     */
    public ?string $charge_id = null;
    /**
     * @var bool
     * @readonly
     */
    public bool $completed = \false;
    /**
     * @var string|null
     * @readonly
     */
    public ?string $redirect_url = null;
    /**
     * Constructor.
     *
     * @param string      $payment_intent_id Gateway payment, intent or order id.
     * @param string      $client_secret     Secret the gateway's browser SDK confirms the payment with; empty when it needs none.
     * @param int         $amount_cents      Intended charge amount in smallest currency unit.
     * @param string      $currency          ISO 4217 currency code (lowercase, e.g. 'usd').
     * @param string|null $charge_id         Gateway capture/charge ID when available.
     * @param bool        $completed         The gateway took the money, even when charge_id is null because the
     *                                       payment does not confirm a booking yet (a completed Square bank debit).
     * @param string|null $redirect_url      Page the guest must open to pay, null when the guest pays in the booking form.
     */
    public function __construct(string $payment_intent_id, string $client_secret, int $amount_cents, string $currency, ?string $charge_id = null, bool $completed = \false, ?string $redirect_url = null)
    {
        $this->payment_intent_id = $payment_intent_id;
        $this->client_secret = $client_secret;
        $this->amount_cents = $amount_cents;
        $this->currency = $currency;
        $this->charge_id = $charge_id;
        $this->completed = $completed;
        $this->redirect_url = $redirect_url;
    }
}
