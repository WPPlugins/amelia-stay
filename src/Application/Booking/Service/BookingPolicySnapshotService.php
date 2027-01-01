<?php

/**
 * Booking policy snapshot applicator.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Booking\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Pricing\Port\StayDiscountInterface;
use AmeliaStay\Application\Pricing\Service\StoredStayDiscount;
use AmeliaStay\Domain\Booking\ValueObject\LosDiscountSnapshot;
use AmeliaStay\Domain\Availability\ValueObject\NightlyRateAmount;
use AmeliaStay\Domain\Booking\Entity\Booking;
use AmeliaStay\Domain\Booking\ValueObject\BookingFinancials;
use AmeliaStay\Domain\Exception\BookingException;
use AmeliaStay\Domain\Exception\FinanceException;
use AmeliaStay\Domain\Finance\Port\CancellationPolicySnapshotSerializerInterface;
use AmeliaStay\Domain\Finance\ValueObject\BookingPolicySnapshot;
use AmeliaStay\Domain\Finance\ValueObject\CancellationBasis;
use AmeliaStay\Domain\Shared\Service\CurrencyMinorUnits;
use AmeliaStay\Domain\Shared\ValueObject\CurrencyCode;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
use AmeliaStay\Domain\Shared\ValueObject\Money;
/**
 * Always writes the policy snapshot, deposit and balance-due columns on a booking.
 */
final class BookingPolicySnapshotService
{
    /**
     * @var BookingPolicyResolver
     * @readonly
     */
    private \AmeliaStay\Application\Booking\Service\BookingPolicyResolver $resolver;
    /**
     * @var CancellationPolicySnapshotSerializerInterface
     * @readonly
     */
    private CancellationPolicySnapshotSerializerInterface $serializer;
    /**
     * Stay discount service, for the first night of a discounted stay.
     *
     * @var StayDiscountInterface
     * @readonly
     */
    private StayDiscountInterface $discounts;
    /**
     * Constructor.
     *
     * @param BookingPolicyResolver                         $resolver   Rate plan / property default resolution.
     * @param CancellationPolicySnapshotSerializerInterface $serializer Snapshot serializer.
     * @param StayDiscountInterface|null                    $discounts  Stay discount service; core's when omitted.
     */
    public function __construct(\AmeliaStay\Application\Booking\Service\BookingPolicyResolver $resolver, CancellationPolicySnapshotSerializerInterface $serializer, ?StayDiscountInterface $discounts = null)
    {
        $this->resolver = $resolver;
        $this->serializer = $serializer;
        $this->discounts = $discounts ?? new StoredStayDiscount();
    }
    /**
     * Resolve the booking policy and freeze it on a new booking.
     *
     * Items and financial totals must already be set: the first night and night count come
     * from the items, and the grand total comes from the booking financials.
     *
     * @param Booking      $booking                Aggregate root.
     * @param int          $property_id            Property scope.
     * @param Money        $accommodation_subtotal Pre-tax accommodation subtotal after discounts.
     * @param CurrencyCode $currency_code          Booking currency.
     *
     * @throws \AmeliaStay\Domain\Exception\BookingException When no policy resolves.
     */
    public function apply(Booking $booking, int $property_id, Money $accommodation_subtotal, CurrencyCode $currency_code): void
    {
        $basis = $this->basis_for($booking, $accommodation_subtotal, $currency_code);
        $this->write($booking, $this->resolver->resolve($property_id, $booking->rate_plan_id, $basis));
    }
    /**
     * Refresh after the stay was repriced.
     *
     * Keeps the frozen policy terms when the rate plan is unchanged and only recalculates the
     * basis and deposit; re-resolves when the rate plan changed or no usable snapshot exists.
     * Items and financial totals must already contain the repriced amounts.
     *
     * @param Booking      $booking                Aggregate root (items already repriced).
     * @param int          $property_id            Property scope.
     * @param Money        $accommodation_subtotal Pre-tax accommodation subtotal after discounts.
     * @param CurrencyCode $currency_code          Booking currency.
     *
     * @throws \AmeliaStay\Domain\Exception\BookingException When re-resolution finds no policy.
     */
    public function refresh(Booking $booking, int $property_id, Money $accommodation_subtotal, CurrencyCode $currency_code): void
    {
        $basis = $this->basis_for($booking, $accommodation_subtotal, $currency_code);
        $frozen = $this->frozen_snapshot($booking, $property_id);
        if (null !== $frozen && $frozen->rate_plan_id() === $booking->rate_plan_id) {
            $this->write($booking, $frozen->with_basis($basis));
            return;
        }
        $this->write($booking, $this->resolver->resolve($property_id, $booking->rate_plan_id, $basis));
    }
    /**
     * Deposit of a booking that kept its stored accommodation price while its charges changed.
     *
     * Never reads today's policy. An unchanged total keeps the stored deposit and terms. A new total
     * applies the frozen schema-3 terms to the frozen basis with only the grand total replaced: none
     * stays 0, first night is the frozen first-night amount capped by the new total, full prepayment
     * is the new total, and a percentage keeps its historical rate, rounding and cap.
     *
     * @param Booking           $booking     Aggregate with the new totals applied.
     * @param int               $property_id Property scope.
     * @param BookingFinancials $previous    Financials before the edit.
     * @param bool              $validate_unchanged Validate frozen terms for zero-value staff changes.
     *
     * @throws BookingException When the stored terms cannot be read or do not give the stored deposit back.
     */
    public function retain(Booking $booking, int $property_id, BookingFinancials $previous, bool $validate_unchanged = \false): void
    {
        $total = $booking->financials->get_total_amount_cents();
        if (!$validate_unchanged && $total === $previous->get_total_amount_cents()) {
            $booking->financials = $booking->financials->with_deposit_amount_cents($previous->get_deposit_amount_cents());
            return;
        }
        $frozen = $this->frozen_snapshot($booking, $property_id);
        $basis = null !== $frozen ? $frozen->basis() : null;
        if (null === $frozen || null === $basis || $basis->currency()->value() !== $previous->get_currency() || $frozen->deposit()->amount_cents() !== $previous->get_deposit_amount_cents()) {
            $to_throw = \AmeliaStay\Application\Booking\Service\RetainedStayPricingService::unrecoverable('deposit');
            throw $to_throw;
        }
        $this->write($booking, $frozen->with_basis(new CancellationBasis($basis->booking_total(), $basis->first_night(), $basis->nights(), Money::from_minor_units($total, $basis->currency()))));
    }
    /**
     * Resolve the same policy and basis for a public quote before a booking exists.
     *
     * @param int                           $property_id            Property scope.
     * @param int|null                      $rate_plan_id           Rate plan.
     * @param array<int, NightlyRateAmount> $nightly_rates          Booked nightly rates before coupons.
     * @param Money                         $accommodation_subtotal Pre-tax subtotal after discounts.
     * @param Money                         $grand_total            Total including taxes and fees.
     * @param LosDiscountSnapshot|null      $los LOS result for the first-night basis.
     *
     * @throws \AmeliaStay\Domain\Exception\BookingException When no policy resolves.
     */
    public function preview(int $property_id, ?int $rate_plan_id, array $nightly_rates, Money $accommodation_subtotal, Money $grand_total, ?LosDiscountSnapshot $los = null): BookingPolicySnapshot
    {
        return $this->resolver->resolve($property_id, $rate_plan_id, $this->basis_from_nightly_rates($nightly_rates, $accommodation_subtotal, $grand_total, ($nullsafeVariable1 = $los) ? $nullsafeVariable1->to_json() : null));
    }
    /**
     * The policy an earlier quote of the same rate plan resolved, applied to another stay.
     *
     * Equals {@see self::preview()} for that stay without reading the plan and the policy
     * again: which policy applies depends on the property and the rate plan only.
     *
     * @param BookingPolicySnapshot         $resolved               Snapshot of an earlier quote of the same rate plan.
     * @param array<int, NightlyRateAmount> $nightly_rates          Booked nightly rates before coupons.
     * @param Money                         $accommodation_subtotal Pre-tax subtotal after discounts.
     * @param Money                         $grand_total            Total including taxes and fees.
     * @param LosDiscountSnapshot|null      $los LOS result for the first-night basis.
     */
    public function preview_with(BookingPolicySnapshot $resolved, array $nightly_rates, Money $accommodation_subtotal, Money $grand_total, ?LosDiscountSnapshot $los = null): BookingPolicySnapshot
    {
        return $resolved->with_basis($this->basis_from_nightly_rates($nightly_rates, $accommodation_subtotal, $grand_total, ($nullsafeVariable2 = $los) ? $nullsafeVariable2->to_json() : null));
    }
    /**
     * Basis from the booking items: earliest night's rate and the night count.
     *
     * @param Booking      $booking                Aggregate root.
     * @param Money        $accommodation_subtotal Pre-tax subtotal.
     * @param CurrencyCode $currency_code          Currency.
     */
    private function basis_for(Booking $booking, Money $accommodation_subtotal, CurrencyCode $currency_code): CancellationBasis
    {
        $nightly_rates = array();
        foreach ($booking->items->all() as $item) {
            $nightly_rates[] = new NightlyRateAmount($item->stay_date->format('Y-m-d'), $item->rate_amount_cents);
        }
        return $this->basis_from_nightly_rates($nightly_rates, $accommodation_subtotal, Money::from_minor_units($booking->financials->get_total_amount_cents(), $currency_code), $booking->snapshots->los_discount);
    }
    /**
     * Shared quote and booking basis: earliest nightly rate, night count and totals.
     *
     * @param array<int, NightlyRateAmount> $nightly_rates          Nightly rates before coupons.
     * @param Money                         $accommodation_subtotal Pre-tax subtotal after discounts.
     * @param Money                         $grand_total            Total including taxes and fees.
     * @param string|null                   $los Stored stay discount snapshot JSON for the first-night basis.
     */
    private function basis_from_nightly_rates(array $nightly_rates, Money $accommodation_subtotal, Money $grand_total, ?string $los = null): CancellationBasis
    {
        $step = CurrencyMinorUnits::step($grand_total->currency()->value());
        $rounded = array_map(static fn(NightlyRateAmount $night): NightlyRateAmount => new NightlyRateAmount($night->date(), CurrencyMinorUnits::round_to_step($night->amount_cents(), $step)), $nightly_rates);
        $first = null;
        foreach ($this->discounts->frozen_nightly_rates($rounded, $los, $step) as $line) {
            if (null === $first || $line->date() < $first->date()) {
                $first = $line;
            }
        }
        return new CancellationBasis($accommodation_subtotal, Money::from_minor_units(null !== $first ? $first->amount_cents() : 0, $grand_total->currency()), \count($nightly_rates), $grand_total);
    }
    /**
     * Existing schema-3 snapshot, or null when missing or unusable.
     *
     * @param Booking $booking     Aggregate root.
     * @param int     $property_id Property scope.
     */
    private function frozen_snapshot(Booking $booking, int $property_id): ?BookingPolicySnapshot
    {
        $stored = $booking->snapshots->cancellation_policy;
        if (null === $stored || '' === $stored) {
            return null;
        }
        try {
            return $this->serializer->deserialize($stored, new EntityId($property_id));
        } catch (FinanceException $e) {
            unset($e);
            return null;
        }
    }
    /**
     * Persist snapshot, balance-due offset and deposit on the aggregate.
     *
     * @param Booking               $booking  Aggregate root.
     * @param BookingPolicySnapshot $snapshot Snapshot to freeze.
     */
    private function write(Booking $booking, BookingPolicySnapshot $snapshot): void
    {
        $booking->snapshots->cancellation_policy = $this->serializer->serialize($snapshot);
        $booking->snapshots->balance_due_days = $snapshot->policy()->to_array()['balance_due_days_before'];
        $booking->financials = $booking->financials->with_deposit_amount_cents($snapshot->deposit()->amount_cents());
    }
}
