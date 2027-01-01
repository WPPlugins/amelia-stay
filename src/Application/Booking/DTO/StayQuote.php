<?php

/**
 * Price of one stay on one rate plan.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Booking\DTO;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Extras\DTO\StayExtrasQuote;
/**
 * Nightly rates, taxes and fees, totals and the amount the booking policy asks for now.
 *
 * The quote of booking initiation and of the public search results is this object, so
 * both show the same numbers for the same stay.
 */
final class StayQuote
{
    /**
     * @var array<string, mixed>
     */
    public array $payment_terms;
    /**
     * @var array{payment: string, cancellation: string}
     */
    public array $policy_summary;
    /**
     * @var array{free_until: string|null, free_before_arrival: bool, non_refundable: bool, fee_now_cents: int, free_ended_on: string|null}
     */
    public array $cancellation;
    /**
     * @var array<int, array{date: string, amount_cents: int}>
     */
    public array $nightly_rates;
    /**
     * @var string
     */
    public string $currency;
    /**
     * @var BookingChargeQuote
     */
    public \AmeliaStay\Application\Booking\DTO\BookingChargeQuote $charges;
    /**
     * @var AccommodationPrice
     */
    public \AmeliaStay\Application\Booking\DTO\AccommodationPrice $accommodation;
    /**
     * @var array<string, mixed>
     */
    public array $discount_fields = array();
    /**
     * @var StayExtrasQuote|null
     */
    public ?StayExtrasQuote $extras = null;
    /**
     * Constructor.
     *
     * @param array<string, mixed>                                                                                                            $payment_terms  Amount due now, the rest and the policy terms.
     * @param array{payment: string, cancellation: string}                                                                                    $policy_summary Guest-facing sentences of the same terms.
     * @param array{free_until: string|null, free_before_arrival: bool, non_refundable: bool, fee_now_cents: int, free_ended_on: string|null} $cancellation Structured cancellation facts for a guest booking now.
     * @param array<int, array{date: string, amount_cents: int}>                                                                              $nightly_rates  Nightly rates before coupons.
     * @param string                                                                                                                          $currency       Property currency (ISO 4217).
     * @param BookingChargeQuote                                                                                                              $charges        Taxes, fees and totals.
     * @param AccommodationPrice                                                                                                              $accommodation LOS and coupon result.
     * @param array<string, mixed>                                                                                                            $discount_fields Fields the stay discount service adds.
     * @param StayExtrasQuote|null                                                                                                            $extras Checkout only.
     */
    public function __construct(array $payment_terms, array $policy_summary, array $cancellation, array $nightly_rates, string $currency, \AmeliaStay\Application\Booking\DTO\BookingChargeQuote $charges, \AmeliaStay\Application\Booking\DTO\AccommodationPrice $accommodation, array $discount_fields = array(), ?StayExtrasQuote $extras = null)
    {
        $this->payment_terms = $payment_terms;
        $this->policy_summary = $policy_summary;
        $this->cancellation = $cancellation;
        $this->nightly_rates = $nightly_rates;
        $this->currency = $currency;
        $this->charges = $charges;
        $this->accommodation = $accommodation;
        $this->discount_fields = $discount_fields;
        $this->extras = $extras;
    }
    /**
     * Priced fields of a stay, without the currency.
     *
     * @return array<string, mixed>
     */
    public function to_priced_fields(): array
    {
        return \array_merge($this->discount_fields, array('payment_terms' => $this->payment_terms, 'policy_summary' => $this->policy_summary, 'cancellation' => $this->cancellation, 'nightly_rates' => $this->nightly_rates), $this->charges->to_response_totals(), $this->accommodation->fields(), null === $this->extras ? array() : $this->extras->to_response() + array('total_amount_cents' => $this->charges->total_amount_cents() + $this->extras->lines->total_cents()));
    }
    /**
     * Priced fields of a checkout quote: those of the stay, then the coupon it applied.
     *
     * Search results show {@see to_priced_fields()} only; they are never quoted with a coupon.
     *
     * @return array<string, mixed>
     */
    public function to_quote_fields(): array
    {
        return \array_merge($this->to_priced_fields(), $this->accommodation->coupon_fields());
    }
}
