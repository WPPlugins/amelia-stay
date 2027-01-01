<?php

/**
 * Prices a guest-only booking edit from what the booking stores.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Booking\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Booking\DTO\BookingCouponFields;
use AmeliaStay\Application\Booking\DTO\BookingEditPlan;
use AmeliaStay\Application\Booking\DTO\BookingLosDiscountFields;
use AmeliaStay\Domain\Availability\ValueObject\NightlyRateAmount;
use AmeliaStay\Domain\Booking\Entity\Booking;
use AmeliaStay\Domain\Booking\ValueObject\CouponApplication;
use AmeliaStay\Domain\Booking\ValueObject\LosDiscountSnapshot;
use AmeliaStay\Domain\Exception\BookingException;
use AmeliaStay\Domain\Exception\DomainException;
use AmeliaStay\Domain\Finance\Service\GuestChargeReplay;
use AmeliaStay\Domain\Finance\ValueObject\ChargeCalculationResult;
use AmeliaStay\Domain\Finance\ValueObject\ChargeReplayStay;
use InvalidArgumentException;
/**
 * The booking keeps its stored price: nightly amounts, length-of-stay discount and coupon. Today's
 * tariff, stay discount and coupon are never consulted; only charges that
 * depend on the guest counts are recalculated ({@see GuestChargeReplay}). Nothing is written here:
 * the edit service applies the result, so a refusal leaves the booking untouched.
 */
final class RetainedStayPricingService
{
    /**
     * @var BookingChargePricingService
     */
    private \AmeliaStay\Application\Booking\Service\BookingChargePricingService $charge_pricing;
    /** Error code when the stored price cannot give the new figures exactly. */
    public const UNRECOVERABLE = 'ameliastay_booking_edit_stored_price_unrecoverable';
    /**
     * Replay of stored charges.
     *
     * @var GuestChargeReplay
     */
    private GuestChargeReplay $replay;
    /**
     * Constructor.
     *
     * @param BookingChargePricingService $charge_pricing Snapshot reader and writer.
     */
    public function __construct(\AmeliaStay\Application\Booking\Service\BookingChargePricingService $charge_pricing)
    {
        $this->charge_pricing = $charge_pricing;
        $this->replay = new GuestChargeReplay();
    }
    /**
     * Pricing of a guest-only edit, in the shape of {@see BookingEditPricingService::quote()}.
     *
     * `charges_changed` is false when no figure moves: the stored snapshot, totals and deposit are
     * then kept as they are.
     *
     * @param Booking         $booking Booking aggregate.
     * @param BookingEditPlan $plan    Plan that keeps the stored accommodation price.
     *
     * @return array<string,mixed>
     * @throws BookingException When the stored price cannot give the new charges exactly.
     */
    public function quote(Booking $booking, BookingEditPlan $plan): array
    {
        $financials = $booking->financials;
        $stored = $this->charge_pricing->stored($booking->snapshots->charge, $financials->get_currency());
        $charges = $this->charges($booking, $plan, $stored);
        $changed = null !== $charges && null !== $stored && !GuestChargeReplay::same_figures($charges, $stored);
        if ($changed) {
            $this->assert_stored_accommodation($booking, $charges);
        }
        $quote = null !== $charges ? $this->charge_pricing->quote_from_result($charges) : null;
        [$total, $tax, $fee, $snapshot] = $changed && null !== $quote ? array($quote->total_amount_cents(), $quote->tax_amount_cents(), $quote->fee_amount_cents(), $quote->charge_snapshot) : array($financials->get_stay_total_cents(), $financials->get_tax_amount_cents(), $financials->get_fee_amount_cents(), $booking->snapshots->charge);
        [$inclusive, $lines] = null !== $quote ? array($quote->inclusive_tax_amount_cents(), $quote->charge_lines) : array(0, array());
        return array('retained' => \true, 'charges_changed' => $changed, 'accommodation_price' => null, 'accommodation_subtotal_before_discount_cents' => $booking->items->subtotal_cents(), 'los_discount' => self::stored_discount_fields($booking)['los_discount'], 'coupon' => BookingCouponFields::from_booking($booking)['coupon'], 'accommodation_subtotal_cents' => $financials->get_stay_total_cents() - $financials->get_tax_amount_cents() - $financials->get_fee_amount_cents(), 'total_amount_cents' => $total, 'tax_amount_cents' => $tax, 'exclusive_tax_amount_cents' => $tax, 'inclusive_tax_amount_cents' => $inclusive, 'fee_amount_cents' => $fee, 'charge_lines' => $lines, 'charge_snapshot' => $snapshot, 'nightly_rates' => $this->stored_nights($booking), 'items' => $booking->items);
    }
    /**
     * Length-of-stay fields of a stored booking; an unreadable snapshot shows no discount instead of
     * failing an edit that changes no price.
     *
     * @param Booking $booking Booking aggregate.
     * @return array<string,mixed>
     */
    public static function stored_discount_fields(Booking $booking): array
    {
        try {
            return BookingLosDiscountFields::from_booking($booking);
        } catch (InvalidArgumentException $exception) {
            unset($exception);
            return BookingLosDiscountFields::from_snapshot(null, $booking->items->subtotal_cents());
        }
    }
    /**
     * Error for an edit whose new figures the stored price cannot give.
     *
     * @param string $reason `charges`, `extras`, `accommodation` or `deposit`.
     */
    public static function unrecoverable(string $reason): BookingException
    {
        switch ($reason) {
            case 'extras':
                $message = \__('The extras stored on this booking do not match its total, so the price of this booking cannot be changed. Create a new booking instead.', 'amelia-stay');
                break;
            case 'deposit':
                $message = \__('The deposit terms stored on this booking cannot be read, so the deposit for the new total cannot be calculated. Change the dates, accommodation type or rate plan to price the stay again.', 'amelia-stay');
                break;
            case 'accommodation':
                $message = \__('The accommodation price stored on this booking is incomplete, so the number of guests cannot be changed while keeping it. Change the dates, accommodation type or rate plan to price the stay again.', 'amelia-stay');
                break;
            default:
                $message = \__('The taxes and fees stored on this booking cannot be recalculated exactly for the new number of guests. Change the dates, accommodation type or rate plan to price the stay again.', 'amelia-stay');
                break;
        }
        return new BookingException($message, self::UNRECOVERABLE, 422, array('reason' => $reason));
    }
    /**
     * Charges for the new guest counts; null when the booking has none.
     *
     * @param Booking                      $booking Booking aggregate.
     * @param BookingEditPlan              $plan    Edit plan.
     * @param ChargeCalculationResult|null $stored  Stored calculation, null when unreadable.
     *
     * @throws BookingException When the new charges cannot be known exactly.
     */
    private function charges(Booking $booking, BookingEditPlan $plan, ?ChargeCalculationResult $stored): ?ChargeCalculationResult
    {
        $financials = $booking->financials;
        if (null === $stored) {
            if (0 === $financials->get_tax_amount_cents() && 0 === $financials->get_fee_amount_cents()) {
                return null;
            }
            throw self::unrecoverable('charges');
        }
        if ($stored->grand_total()->amount_cents() !== $financials->get_stay_total_cents() || $stored->exclusive_taxes_total()->amount_cents() !== $financials->get_tax_amount_cents() || $stored->fees_total()->amount_cents() !== $financials->get_fee_amount_cents()) {
            throw self::unrecoverable('charges');
        }
        try {
            return $this->replay->replay($stored, new ChargeReplayStay($booking->property_id, $booking->accommodation_type_id, $booking->stay->check_in, $booking->stay->check_out, $booking->stay->adults, $booking->stay->children), $plan->target->adults, $plan->target->children);
        } catch (DomainException $exception) {
            unset($exception);
            throw self::unrecoverable('charges');
        }
    }
    /**
     * Before new figures are written, the stored price must add up: one item for each night of the
     * stay, less the stored length-of-stay discount and coupon, gives the charged accommodation.
     *
     * @param Booking                 $booking Booking aggregate.
     * @param ChargeCalculationResult $charges New charges.
     *
     * @throws BookingException When it does not.
     */
    private function assert_stored_accommodation(Booking $booking, ChargeCalculationResult $charges): void
    {
        $dates = array();
        foreach ($booking->items as $item) {
            $dates[] = $item->stay_date->format('Y-m-d');
        }
        \sort($dates);
        $stay = new ChargeReplayStay($booking->property_id, $booking->accommodation_type_id, $booking->stay->check_in, $booking->stay->check_out, $booking->stay->adults, $booking->stay->children);
        $charged = $booking->items->subtotal_cents() - self::stored_discounts_cents($booking);
        if ($dates !== $stay->dates() || $charged !== $charges->accommodation_subtotal()->amount_cents()) {
            throw self::unrecoverable('accommodation');
        }
    }
    /**
     * Stored length-of-stay discount plus coupon discount, once both snapshots read back and the
     * length-of-stay snapshot agrees with the stored discount column.
     *
     * @param Booking $booking Booking aggregate.
     *
     * @throws BookingException When a snapshot is unreadable or disagrees.
     */
    private static function stored_discounts_cents(Booking $booking): int
    {
        try {
            $los = LosDiscountSnapshot::from_json($booking->snapshots->los_discount);
        } catch (InvalidArgumentException $exception) {
            unset($exception);
            throw self::unrecoverable('accommodation');
        }
        $discount = $booking->financials->get_los_discount_cents();
        $coupon = CouponApplication::from_json($booking->snapshots->coupon);
        $stored = $booking->snapshots->coupon;
        if (null === $coupon && null !== $stored && '' !== $stored || null !== $los && $los->discount_cents !== $discount) {
            throw self::unrecoverable('accommodation');
        }
        return $discount + (null !== $coupon ? $coupon->discount_amount_cents : 0);
    }
    /**
     * Stored gross nightly amounts, for the preview breakdown.
     *
     * @param Booking $booking Booking aggregate.
     * @return list<NightlyRateAmount>
     */
    private function stored_nights(Booking $booking): array
    {
        $nights = array();
        foreach ($booking->items as $item) {
            $nights[] = new NightlyRateAmount($item->stay_date->format('Y-m-d'), $item->rate_amount_cents);
        }
        return $nights;
    }
}
