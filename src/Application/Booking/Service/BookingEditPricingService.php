<?php

/**
 * Repricing support for booking edits.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Booking\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Extras\Port\StayExtrasInterface;
use AmeliaStay\Application\Booking\DTO\BookingEditPlan;
use AmeliaStay\Application\Booking\DTO\BookingStoredCoupon;
use AmeliaStay\Domain\Availability\Service\AvailabilityEngineInterface;
use AmeliaStay\Domain\Availability\ValueObject\AvailabilityQuery;
use AmeliaStay\Domain\Availability\ValueObject\AvailabilityQueryContext;
use AmeliaStay\Domain\Availability\ValueObject\NightlyRateAmount;
use AmeliaStay\Domain\Booking\Entity\Booking;
use AmeliaStay\Domain\Booking\ValueObject\BookingItem;
use AmeliaStay\Domain\Booking\ValueObject\BookingItemCollection;
use AmeliaStay\Domain\Exception\BookingException;
use DateInterval;
use AmeliaStay\Domain\Shared\Service\CurrencyMinorUnits;
/**
 * Quotes and builds persisted nightly items for price-bearing edits.
 */
final class BookingEditPricingService
{
    /**
     * @var AvailabilityEngineInterface
     */
    private AvailabilityEngineInterface $availability;
    /**
     * @var BookingChargePricingService
     */
    private \AmeliaStay\Application\Booking\Service\BookingChargePricingService $charge_pricing;
    /**
     * @var AccommodationPricingService
     * @readonly
     */
    public \AmeliaStay\Application\Booking\Service\AccommodationPricingService $accommodation_pricing;
    /**
     * @var StayExtrasInterface
     * @readonly
     */
    public StayExtrasInterface $extras;
    /**
     * Guest-only edits, priced from what the booking stores.
     *
     * @var RetainedStayPricingService
     */
    private \AmeliaStay\Application\Booking\Service\RetainedStayPricingService $retained;
    /**
     * Constructor.
     *
     * @param AvailabilityEngineInterface $availability   Availability engine.
     * @param BookingChargePricingService $charge_pricing Charge calculator.
     * @param AccommodationPricingService $accommodation_pricing Accommodation calculator.
     * @param StayExtrasInterface         $extras Extras the booking recorded.
     */
    public function __construct(AvailabilityEngineInterface $availability, \AmeliaStay\Application\Booking\Service\BookingChargePricingService $charge_pricing, \AmeliaStay\Application\Booking\Service\AccommodationPricingService $accommodation_pricing, StayExtrasInterface $extras)
    {
        $this->availability = $availability;
        $this->charge_pricing = $charge_pricing;
        $this->accommodation_pricing = $accommodation_pricing;
        $this->extras = $extras;
        $this->retained = new \AmeliaStay\Application\Booking\Service\RetainedStayPricingService($charge_pricing);
    }
    /**
     * Price a price-bearing target while excluding the edited booking.
     *
     * An edit that changes only the guest counts keeps the stored price: no
     * availability or tariff lookup, no stay discount and no coupon run again
     * ({@see RetainedStayPricingService}). Capacity, room overlap, property and lock checks stay with
     * the planner and the calendar validator.
     *
     * @param Booking         $booking Booking aggregate.
     * @param BookingEditPlan $plan    Validated edit plan.
     *
     * @return array<string,mixed>
     * @throws BookingException When the target is unavailable or the stored price cannot be kept.
     */
    public function quote(Booking $booking, BookingEditPlan $plan): array
    {
        $pricing = $plan->retains_accommodation_price() ? $this->retained->quote($booking, $plan) : $this->reprice($booking, $plan);
        $lines = $this->extras->for_stay($booking, $plan->stay);
        $pricing['extras'] = $lines;
        $pricing['extras_amount_cents'] = $lines->total_cents();
        $pricing['total_amount_cents'] += $lines->total_cents();
        if ($lines->total_cents() !== $booking->financials->get_extras_amount_cents()) {
            $pricing['charges_changed'] = \true;
        }
        return $pricing;
    }
    /**
     * Price the target stay again from today's tariff.
     *
     * @param Booking         $booking Booking aggregate.
     * @param BookingEditPlan $plan    Validated edit plan.
     *
     * @return array<string,mixed>
     * @throws BookingException When the target is unavailable.
     */
    private function reprice(Booking $booking, BookingEditPlan $plan): array
    {
        $override = $plan->target->nightly_rate_override_cents;
        $uses_override = null !== $override;
        $result = $this->availability->check_single(new AvailabilityQuery($booking->property_id, $plan->target->accommodation_type_id, $uses_override ? 0 : (int) $plan->target->rate_plan_id, $plan->stay->check_in, $plan->stay->check_out, $plan->target->adults, $plan->target->children, new AvailabilityQueryContext(\true, (int) $booking->id, $uses_override, \true)));
        if (!$result->is_available()) {
            $exception = $this->exception_with_data('The requested stay is not available.', 'ameliastay_booking_unavailable', 409, array('reason' => (string) $result->unavailable_reason()));
            throw $exception;
        }
        // The coupon quote service decides what happens to the coupon redeemed at booking time, also for a manual nightly rate (AMST-432 D3).
        $nightly_rates = $uses_override ? $this->override_nightly_rates($plan, CurrencyMinorUnits::round((int) $override, $booking->financials->get_currency())) : $result->nightly_rates();
        $price = $this->accommodation_pricing->price($nightly_rates, $uses_override ? null : $plan->target->rate_plan_id, new BookingStoredCoupon($booking), $booking);
        $subtotal = $price->coupon->subtotal_cents;
        $local_in = new \DateTimeImmutable($plan->stay->check_in->format('Y-m-d') . ' 00:00:00', $plan->property_timezone);
        $local_out = new \DateTimeImmutable($plan->stay->check_out->format('Y-m-d') . ' 00:00:00', $plan->property_timezone);
        $quote = $this->charge_pricing->quote($booking->property_id, $subtotal, $booking->financials->get_currency(), $local_in, $local_out, $plan->target->adults, $plan->target->children, $plan->target->accommodation_type_id, $price->nightly_rates());
        return array('accommodation_price' => $price, 'accommodation_subtotal_before_discount_cents' => $price->los['subtotal_before_cents'], 'los_discount' => $price->fields()['los_discount'], 'coupon' => $price->coupon_fields()['coupon'], 'accommodation_subtotal_cents' => $subtotal, 'total_amount_cents' => $quote->total_amount_cents(), 'tax_amount_cents' => $quote->tax_amount_cents(), 'exclusive_tax_amount_cents' => $quote->tax_amount_cents(), 'inclusive_tax_amount_cents' => $quote->inclusive_tax_amount_cents(), 'fee_amount_cents' => $quote->fee_amount_cents(), 'charge_lines' => $quote->charge_lines, 'charge_snapshot' => $quote->charge_snapshot, 'nightly_rates' => $nightly_rates, 'items' => $this->items($booking, $plan, $nightly_rates));
    }
    /**
     * Build flat-override nightly rates.
     *
     * @param BookingEditPlan $plan         Edit plan.
     * @param int             $amount_cents Nightly amount.
     *
     * @return list<NightlyRateAmount>
     */
    private function override_nightly_rates(BookingEditPlan $plan, int $amount_cents): array
    {
        $rates = array();
        $date = $plan->stay->check_in;
        while ($date < $plan->stay->check_out) {
            $rates[] = new NightlyRateAmount($date->format('Y-m-d'), $amount_cents);
            $date = $date->add(new DateInterval('P1D'));
        }
        return $rates;
    }
    /**
     * Build persisted booking items.
     *
     * @param Booking         $booking       Booking aggregate.
     * @param BookingEditPlan $plan          Edit plan.
     * @param array           $nightly_rates Nightly lines.
     *
     * @phpstan-param list<NightlyRateAmount> $nightly_rates
     */
    private function items(Booking $booking, BookingEditPlan $plan, array $nightly_rates): BookingItemCollection
    {
        $items = array();
        foreach ($nightly_rates as $line) {
            $items[] = new BookingItem($booking->property_id, (int) $booking->id, new \DateTimeImmutable($line->date() . ' 00:00:00', new \DateTimeZone('UTC')), $line->amount_cents(), $plan->target->rate_plan_id);
        }
        return new BookingItemCollection($items);
    }
    /**
     * Build an application exception carrying structured boundary context.
     *
     * @param string              $message Message key text.
     * @param string              $code    Machine-readable code.
     * @param int                 $status  HTTP status.
     * @param array<string,mixed> $data    Structured context.
     */
    private function exception_with_data(string $message, string $code, int $status, array $data): BookingException
    {
        return new BookingException($message, $code, $status, $data);
    }
}
