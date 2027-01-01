<?php

/**
 * Writes the priced figures of a booking edit onto the aggregate.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Booking\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Booking\Entity\Booking;
use AmeliaStay\Domain\Exception\BookingException;
use AmeliaStay\Domain\Shared\ValueObject\CurrencyCode;
use AmeliaStay\Domain\Shared\ValueObject\Money;
/**
 * Applies the result of {@see BookingEditPricingService::quote()}: a repriced stay takes its new
 * items, totals, discounts and deposit basis; a stay that keeps its stored price takes only its new
 * charge totals and the deposit its frozen policy gives for them.
 */
final class BookingEditPriceApplier
{
    /**
     * @var BookingPolicySnapshotService
     */
    private \AmeliaStay\Application\Booking\Service\BookingPolicySnapshotService $policy_snapshot;
    /**
     * Constructor.
     *
     * @param BookingPolicySnapshotService $policy_snapshot Policy snapshot updater.
     */
    public function __construct(\AmeliaStay\Application\Booking\Service\BookingPolicySnapshotService $policy_snapshot)
    {
        $this->policy_snapshot = $policy_snapshot;
    }
    /**
     * Apply a pricing result; null means the edit changes no price.
     *
     * @param Booking                  $booking Booking aggregate.
     * @param array<string,mixed>|null $pricing Pricing result.
     *
     * @throws BookingException When the frozen deposit terms cannot give the new deposit.
     */
    public function apply(Booking $booking, ?array $pricing): void
    {
        if (null === $pricing) {
            return;
        }
        if (!empty($pricing['retained'])) {
            $this->apply_retained($booking, $pricing);
            return;
        }
        $this->apply_totals($booking, $pricing);
        $booking->items = $pricing['items'];
        $pricing['accommodation_price']->apply($booking);
        $currency = new CurrencyCode($booking->financials->get_currency());
        $this->policy_snapshot->refresh($booking, $booking->property_id, Money::from_minor_units((int) $pricing['accommodation_subtotal_cents'], $currency), $currency);
    }
    /**
     * Apply new guest charges to a booking that keeps its stored accommodation price.
     *
     * Items, length-of-stay discount and coupon stay as stored. The deposit follows the frozen
     * policy terms and never today's policy ({@see BookingPolicySnapshotService::retain()}).
     *
     * @param Booking             $booking Booking aggregate.
     * @param array<string,mixed> $pricing Retained pricing result.
     *
     * @throws BookingException When the frozen deposit terms cannot give the new deposit.
     */
    private function apply_retained(Booking $booking, array $pricing): void
    {
        if (empty($pricing['charges_changed'])) {
            return;
        }
        $previous = $booking->financials;
        $this->apply_totals($booking, $pricing);
        $this->policy_snapshot->retain($booking, $booking->property_id, $previous);
    }
    /**
     * New totals and charge snapshot.
     *
     * @param Booking             $booking Booking aggregate.
     * @param array<string,mixed> $pricing Pricing result.
     */
    private function apply_totals(Booking $booking, array $pricing): void
    {
        $booking->financials = $booking->financials->with_repriced_totals((int) $pricing['total_amount_cents'], (int) $pricing['tax_amount_cents'], (int) $pricing['fee_amount_cents'], $pricing['extras_amount_cents'] ?? null);
        $booking->snapshots->charge = $pricing['charge_snapshot'];
    }
}
