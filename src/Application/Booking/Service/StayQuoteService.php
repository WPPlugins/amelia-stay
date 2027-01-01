<?php

/**
 * Prices a stay without reserving it.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Booking\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Extras\Port\StayExtrasInterface;
use AmeliaStay\Domain\Shared\ValueObject\Money;
use AmeliaStay\Application\Booking\DTO\AccommodationPrice;
use AmeliaStay\Application\Booking\DTO\BookingCouponCode;
use AmeliaStay\Application\Booking\DTO\BookingChargeQuote;
use AmeliaStay\Application\Booking\DTO\BookingInitiationRequest;
use AmeliaStay\Application\Booking\DTO\StayQuote;
use AmeliaStay\Application\Booking\DTO\StayQuoteContext;
use AmeliaStay\Domain\Availability\ValueObject\AvailabilityResult;
use AmeliaStay\Domain\Exception\BookingException;
use AmeliaStay\Domain\Finance\Repository\ChargeRuleRepositoryInterface;
use AmeliaStay\Domain\Finance\Service\BalanceDueDateCalculator;
use AmeliaStay\Domain\Finance\ValueObject\BookingPolicySnapshot;
use AmeliaStay\Domain\Shared\Port\PriceFormatProviderInterface;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
use DateTimeImmutable;
/**
 * The one pricing path of the public booking flow: coupon, taxes and fees, then the
 * booking policy and the amount due now. It reads only; the caller decides whether a
 * hold follows (booking initiation) or not (search results).
 */
class StayQuoteService
{
    /**
     * @var BookingChargePricingService
     */
    private \AmeliaStay\Application\Booking\Service\BookingChargePricingService $charge_pricing;
    /**
     * @var AccommodationPricingService
     */
    private \AmeliaStay\Application\Booking\Service\AccommodationPricingService $accommodation_pricing;
    /**
     * @var BookingCurrencyResolver
     */
    private \AmeliaStay\Application\Booking\Service\BookingCurrencyResolver $currency_resolver;
    /**
     * @var BookingPolicySnapshotService
     */
    private \AmeliaStay\Application\Booking\Service\BookingPolicySnapshotService $policy_snapshot;
    /**
     * @var ChargeRuleRepositoryInterface
     */
    private ChargeRuleRepositoryInterface $charge_rules;
    /**
     * @var BookingPolicySummaryBuilder
     */
    private \AmeliaStay\Application\Booking\Service\BookingPolicySummaryBuilder $policy_summary;
    /**
     * @var PropertyDayCounter
     */
    private \AmeliaStay\Application\Booking\Service\PropertyDayCounter $property_days;
    /**
     * @var PriceFormatProviderInterface
     */
    private PriceFormatProviderInterface $price_format;
    /**
     * @var StayExtrasInterface
     */
    private StayExtrasInterface $extras;
    /**
     * Constructor.
     *
     * @param BookingChargePricingService   $charge_pricing    Charge pricing.
     * @param AccommodationPricingService   $accommodation_pricing Accommodation pricing.
     * @param BookingCurrencyResolver       $currency_resolver Currency resolver.
     * @param BookingPolicySnapshotService  $policy_snapshot   Policy preview builder.
     * @param ChargeRuleRepositoryInterface $charge_rules      Charge rules of a property.
     * @param BookingPolicySummaryBuilder   $policy_summary    Guest-facing policy text.
     * @param PropertyDayCounter            $property_days     Today in the property timezone.
     * @param PriceFormatProviderInterface  $price_format      Price format from Settings.
     * @param StayExtrasInterface           $extras            Stay extras service.
     */
    public function __construct(\AmeliaStay\Application\Booking\Service\BookingChargePricingService $charge_pricing, \AmeliaStay\Application\Booking\Service\AccommodationPricingService $accommodation_pricing, \AmeliaStay\Application\Booking\Service\BookingCurrencyResolver $currency_resolver, \AmeliaStay\Application\Booking\Service\BookingPolicySnapshotService $policy_snapshot, ChargeRuleRepositoryInterface $charge_rules, \AmeliaStay\Application\Booking\Service\BookingPolicySummaryBuilder $policy_summary, \AmeliaStay\Application\Booking\Service\PropertyDayCounter $property_days, PriceFormatProviderInterface $price_format, StayExtrasInterface $extras)
    {
        $this->charge_pricing = $charge_pricing;
        $this->accommodation_pricing = $accommodation_pricing;
        $this->currency_resolver = $currency_resolver;
        $this->policy_snapshot = $policy_snapshot;
        $this->charge_rules = $charge_rules;
        $this->policy_summary = $policy_summary;
        $this->property_days = $property_days;
        $this->price_format = $price_format;
        $this->extras = $extras;
    }
    /**
     * Currency, charge rules, today's date and the price format, shared by every quote of one request.
     *
     * @param int         $property_id      Property id.
     * @param string|null $request_currency Currency the client asked for, if any.
     *
     * @throws BookingException When the property is missing or the currency does not match.
     */
    public function context(int $property_id, ?string $request_currency = null): StayQuoteContext
    {
        $currency = $this->currency_resolver->resolve_property_currency($property_id);
        $this->currency_resolver->assert_request_currency_matches_property($request_currency, $currency);
        return new StayQuoteContext($currency, $this->charge_rules->find_by_property(new EntityId($property_id), \true), $this->property_days->today($property_id), $this->price_format->price_format());
    }
    /**
     * Quote an available stay.
     *
     * @param BookingInitiationRequest $request Stay, party and optional coupon.
     * @param AvailabilityResult       $result  Available result of the same stay (nightly rates and subtotal).
     * @param StayQuoteContext         $context Currency and charge rules of the property.
     *
     * @throws BookingException When the coupon cannot be applied or no booking policy resolves.
     */
    public function quote(BookingInitiationRequest $request, AvailabilityResult $result, StayQuoteContext $context): StayQuote
    {
        $nightly = array();
        foreach ($result->nightly_rates() as $line) {
            $nightly[] = array('date' => $line->date(), 'amount_cents' => $line->amount_cents());
        }
        $price = $this->accommodation_pricing->price($result->nightly_rates(), $request->rate_plan_id, $this->coupon_input($request->quote_options->coupon_code, $request->quote_options->guest_email), null, $context);
        $charges = $this->charge_pricing->quote_with_rules($context->charge_rules, $price->coupon->subtotal_cents, $context->currency, $request->check_in, $request->check_out, $request->adults, $request->children, $request->accommodation_type_id, $price->nightly_rates());
        $extras = $this->extras->quote($request, $context->currency);
        $extras_total = (($nullsafeVariable1 = $extras) ? $nullsafeVariable1->lines->total_cents() : null) ?? 0;
        $snapshot = $this->policy($request, $result, $charges, $context, $price, $extras_total);
        $today = $context->today->format('Y-m-d');
        $arrival = $request->check_in->format('Y-m-d');
        $days_left = $arrival > $today ? (int) (new DateTimeImmutable($today))->diff(new DateTimeImmutable($arrival))->days : 0;
        $terms = $this->policy_summary->terms($snapshot, $request->check_in, $days_left);
        return new StayQuote($this->payment_terms($snapshot, $request->check_in, $context->today), $this->policy_summary->build($snapshot, $request->check_in, $days_left, $context->price_format, $terms), $this->policy_summary->cancellation($snapshot, $request->check_in, $days_left, $terms)->to_array(), $nightly, $context->currency, $charges, $price, $this->accommodation_pricing->discount_fields($price, \count($nightly), fn(): int => $this->undiscounted_total($request, $result, $charges, $context, $price) + $extras_total), $extras);
    }
    /**
     * Fields the stay discount adds to an accommodation type in the search results.
     *
     * @param array<int, StayQuote> $quotes Quotes of the bookable plans.
     * @return array<string, mixed>
     */
    public function search_discount_fields(array $quotes): array
    {
        return $this->accommodation_pricing->search_discount_fields($quotes);
    }
    /**
     * Booking policy of the rate plan for the quoted amounts.
     *
     * Which policy applies depends on the property and the rate plan only, so it is resolved
     * once per rate plan in a request and applied to each quoted stay.
     *
     * @param BookingInitiationRequest $request Stay and rate plan.
     * @param AvailabilityResult       $result  Nightly rates of the stay.
     * @param BookingChargeQuote       $charges Subtotal and total of the stay.
     * @param StayQuoteContext         $context Policies already resolved in this request.
     * @param AccommodationPrice       $price LOS result for the deposit basis.
     * @param int                      $extras_total Gross add-ons.
     *
     * @throws BookingException When no booking policy resolves.
     */
    private function policy(BookingInitiationRequest $request, AvailabilityResult $result, BookingChargeQuote $charges, StayQuoteContext $context, AccommodationPrice $price, int $extras_total): BookingPolicySnapshot
    {
        $subtotal = $charges->result->accommodation_subtotal();
        $total = $charges->result->grand_total()->add(Money::from_minor_units($extras_total, $subtotal->currency()));
        $resolved = $context->policy($request->rate_plan_id);
        $snapshot = null === $resolved ? $this->policy_snapshot->preview($request->property_id, $request->rate_plan_id, $result->nightly_rates(), $subtotal, $total, $price->snapshot) : $this->policy_snapshot->preview_with($resolved, $result->nightly_rates(), $subtotal, $total, $price->snapshot);
        $context->remember_policy($request->rate_plan_id, $snapshot);
        return $snapshot;
    }
    /**
     * Public policy terms without internal policy identifiers.
     *
     * A quote is booked today, so the balance is never due before today (AMST-38 D-2).
     *
     * @param BookingPolicySnapshot $snapshot Policy and quote basis.
     * @param DateTimeImmutable     $check_in Arrival date.
     * @param DateTimeImmutable     $today    Today in the property timezone, the day the quoted stay would be booked.
     * @return array<string,mixed>
     */
    private function payment_terms(BookingPolicySnapshot $snapshot, DateTimeImmutable $check_in, DateTimeImmutable $today): array
    {
        $data = $snapshot->to_array();
        $deposit = $snapshot->deposit()->amount_cents();
        $remaining = $snapshot->basis()->grand_total()->amount_cents() - $deposit;
        $days = $remaining > 0 ? $data['policy']['balance_due_days_before'] : null;
        return array('deposit_amount_cents' => $deposit, 'remaining_balance_cents' => $remaining, 'balance_due_days_before' => $days, 'balance_due_date' => BalanceDueDateCalculator::calculate($check_in, $days, $remaining, $today), 'policy' => array('name' => $data['policy']['name'], 'deposit_type' => $data['policy']['deposit_type'], 'deposit_value' => $data['policy']['deposit_value'], 'rules' => $data['rules']));
    }
    /**
     * Resolve optional quote coupon.
     *
     * @param string|null $coupon_code         Coupon code.
     * @param string|null $guest_email         Guest email.
     *
     * @throws BookingException When coupon is missing required context or invalid.
     */
    private function coupon_input(?string $coupon_code, ?string $guest_email): ?BookingCouponCode
    {
        $normalized_coupon = null !== $coupon_code ? \trim($coupon_code) : '';
        if ('' === $normalized_coupon) {
            return null;
        }
        $email = null !== $guest_email ? \trim($guest_email) : '';
        return new BookingCouponCode($normalized_coupon, $email);
    }
    /**
     * Total of the same rate without the stay discount, including its taxes and coupon.
     *
     * @param BookingInitiationRequest $request Stay.
     * @param AvailabilityResult       $result Gross nights.
     * @param BookingChargeQuote       $charges Actual charges.
     * @param StayQuoteContext         $context Request context.
     * @param AccommodationPrice       $price Actual accommodation price.
     */
    private function undiscounted_total(BookingInitiationRequest $request, AvailabilityResult $result, BookingChargeQuote $charges, StayQuoteContext $context, AccommodationPrice $price): int
    {
        if (0 === $price->los['discount_cents']) {
            return $charges->total_amount_cents();
        }
        $gross = $this->accommodation_pricing->price($result->nightly_rates(), null, $this->coupon_input($request->quote_options->coupon_code, $request->quote_options->guest_email), null, $context);
        return $this->charge_pricing->quote_with_rules($context->charge_rules, $gross->coupon->subtotal_cents, $context->currency, $request->check_in, $request->check_out, $request->adults, $request->children, $request->accommodation_type_id, $result->nightly_rates())->total_amount_cents();
    }
}
