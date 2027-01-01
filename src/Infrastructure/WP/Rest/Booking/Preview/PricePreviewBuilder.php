<?php

/**
 * Assembles the price-preview response payload.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Rest\Booking\Preview;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Booking\Service\BookingPolicySnapshotService;
use AmeliaStay\Application\Booking\Service\AccommodationPricingService;
use AmeliaStay\Application\Booking\DTO\BookingChargeQuote;
use AmeliaStay\Application\Booking\Service\BookingChargePricingService;
use AmeliaStay\Domain\Availability\ValueObject\AvailabilityResult;
use AmeliaStay\Domain\Availability\ValueObject\NightlyRateAmount;
use DateInterval;
use DateTimeImmutable;
use DateTimeZone;
use AmeliaStay\Domain\Shared\Service\CurrencyMinorUnits;
/**
 * Builds nightly breakdown, tax lines, and totals for a successful price preview.
 */
final class PricePreviewBuilder implements \AmeliaStay\Infrastructure\WP\Rest\Booking\Preview\PricePreviewBuilderInterface
{
    /**
     * @var AccommodationPricingService
     */
    private AccommodationPricingService $accommodation_pricing;
    /**
     * @var BookingPolicySnapshotService
     */
    private BookingPolicySnapshotService $policy_snapshot;
    /**
     * Booking charge pricing.
     *
     * @var BookingChargePricingService
     */
    private BookingChargePricingService $charge_pricing;
    /**
     * Constructor.
     *
     * @param BookingChargePricingService  $charge_pricing Booking charge pricing.
     * @param AccommodationPricingService  $accommodation_pricing Accommodation pricing.
     * @param BookingPolicySnapshotService $policy_snapshot Deposit preview.
     */
    public function __construct(BookingChargePricingService $charge_pricing, AccommodationPricingService $accommodation_pricing, BookingPolicySnapshotService $policy_snapshot)
    {
        $this->accommodation_pricing = $accommodation_pricing;
        $this->policy_snapshot = $policy_snapshot;
        $this->charge_pricing = $charge_pricing;
    }
    /**
     * {@inheritDoc}
     *
     * @param int                                           $property_id Property primary key.
     * @param string                                        $currency    Base currency code.
     * @param array<string, mixed>                          $parsed      Normalised request parameters.
     * @param AvailabilityResult                            $avail       Available engine result (priced nights).
     * @param array<int, array{code:string,message:string}> $warnings Non-blocking warnings.
     */
    public function build(int $property_id, string $currency, array $parsed, AvailabilityResult $avail, array $warnings = array()): array
    {
        $nightly_lines = $parsed['use_override'] ? $this->build_flat_override_lines($parsed['check_in'], $parsed['check_out'], CurrencyMinorUnits::round((int) $parsed['override'], $currency)) : $avail->nightly_rates();
        $plan_id = $parsed['use_override'] ? null : $parsed['rate_plan_id'];
        $price = $this->accommodation_pricing->price($nightly_lines, $plan_id, null, null, null, $currency);
        $accommodation_subtotal_cents = $price->coupon->subtotal_cents;
        $quote = $this->charge_pricing->quote($property_id, $accommodation_subtotal_cents, $currency, $parsed['check_in'], $parsed['check_out'], $parsed['adults'], $parsed['children'], (int) $parsed['accommodation_type_id'], $price->nightly_rates());
        $policy = $this->policy_snapshot->preview($property_id, $plan_id, $nightly_lines, $quote->result->accommodation_subtotal(), $quote->result->grand_total(), $price->snapshot);
        return array_merge($this->serialize($nightly_lines, $quote, $currency, $warnings), $price->fields(), array('deposit_amount_cents' => $policy->deposit()->amount_cents()));
    }
    /**
     * Serialises nightly lines and tax data into the JSON response shape.
     *
     * @param array<int, NightlyRateAmount>                 $nightly_lines Nightly amounts.
     * @param BookingChargeQuote                            $quote         Charge quote.
     * @param string                                        $currency      ISO currency code.
     * @param array<int, array{code:string,message:string}> $warnings Warnings.
     *
     * @return array<string, mixed>
     */
    private function serialize(array $nightly_lines, BookingChargeQuote $quote, string $currency, array $warnings): array
    {
        $nightly = array();
        foreach ($nightly_lines as $line) {
            $nightly[] = array('date' => $line->date(), 'rate_amount_cents' => $line->amount_cents());
        }
        return array('currency' => $currency, 'accommodation_subtotal_cents' => $quote->accommodation_subtotal_cents(), 'tax_amount_cents' => $quote->tax_amount_cents(), 'exclusive_tax_amount_cents' => $quote->tax_amount_cents(), 'inclusive_tax_amount_cents' => $quote->inclusive_tax_amount_cents(), 'fee_amount_cents' => $quote->fee_amount_cents(), 'total_amount_cents' => $quote->total_amount_cents(), 'nightly_breakdown' => $nightly, 'charge_lines' => $quote->charge_lines, 'tax_lines' => $this->tax_lines($quote->charge_lines), 'warnings' => $warnings);
    }
    /**
     * Keep the legacy tax_lines field limited to tax charge lines.
     *
     * @param array<int, array<string, mixed>> $charge_lines Full charge lines.
     *
     * @return array<int, array<string, mixed>>
     */
    private function tax_lines(array $charge_lines): array
    {
        return \array_values(\array_filter($charge_lines, static fn(array $line): bool => ($line['kind'] ?? null) === 'tax'));
    }
    /**
     * Builds flat nightly lines for a manual rate override preview.
     *
     * @param DateTimeImmutable $check_in  Inclusive arrival.
     * @param DateTimeImmutable $check_out Exclusive departure.
     * @param int               $cents     Per-night amount in minor units.
     *
     * @return array<int, NightlyRateAmount>
     */
    private function build_flat_override_lines(DateTimeImmutable $check_in, DateTimeImmutable $check_out, int $cents): array
    {
        $utc = new DateTimeZone('UTC');
        $start = $check_in->setTimezone($utc)->setTime(0, 0, 0);
        $end = $check_out->setTimezone($utc)->setTime(0, 0, 0);
        $lines = array();
        $night = $start;
        while ($night < $end) {
            $lines[] = new NightlyRateAmount($night->format('Y-m-d'), $cents);
            $night = $night->add(new DateInterval('P1D'));
        }
        return $lines;
    }
}
