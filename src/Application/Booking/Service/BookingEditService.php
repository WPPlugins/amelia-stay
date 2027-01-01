<?php

/**
 * Atomic booking edit preview and commit workflow.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Booking\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Booking\DTO\AccommodationPrice;
use AmeliaStay\Application\Booking\DTO\BookingCouponFields;
use AmeliaStay\Application\Booking\DTO\BookingEditPlan;
use AmeliaStay\Application\Booking\DTO\BookingEditTarget;
use AmeliaStay\Application\Booking\DTO\BookingRemovedDiscounts;
use AmeliaStay\Domain\Booking\Entity\Booking;
use AmeliaStay\Domain\Booking\Repository\BookingRepositoryInterface;
use AmeliaStay\Domain\Booking\ValueObject\BookingStatus;
use AmeliaStay\Domain\Exception\BookingException;
use AmeliaStay\Domain\Payment\Repository\PaymentRepositoryInterface;
use JsonException;
/**
 * Previews and persists complete edit targets under type, room and booking locks, taken in that order.
 */
final class BookingEditService
{
    /**
     * @var BookingRepositoryInterface
     */
    private BookingRepositoryInterface $bookings;
    /**
     * @var BookingEditPlanner
     */
    private \AmeliaStay\Application\Booking\Service\BookingEditPlanner $planner;
    /**
     * @var BookingEditPricingService
     */
    private \AmeliaStay\Application\Booking\Service\BookingEditPricingService $pricing;
    /**
     * @var BookingCalendarTargetValidator
     */
    private \AmeliaStay\Application\Booking\Service\BookingCalendarTargetValidator $calendar_targets;
    /**
     * @var BookingEditAuditService
     */
    private \AmeliaStay\Application\Booking\Service\BookingEditAuditService $audit;
    /**
     * @var PaymentRepositoryInterface
     */
    private PaymentRepositoryInterface $payments;
    /**
     * @var BookingWorkflowPorts
     */
    private \AmeliaStay\Application\Booking\Service\BookingWorkflowPorts $workflow_ports;
    /**
     * Writes priced figures onto the booking.
     *
     * @var BookingEditPriceApplier
     */
    private \AmeliaStay\Application\Booking\Service\BookingEditPriceApplier $price_applier;
    /**
     * Constructor.
     *
     * @param BookingRepositoryInterface     $bookings         Booking storage.
     * @param BookingEditPlanner             $planner          Edit planner.
     * @param BookingEditPricingService      $pricing          Repricing service.
     * @param BookingCalendarTargetValidator $calendar_targets Room validator.
     * @param BookingPolicySnapshotService   $policy_snapshot  Policy snapshot updater.
     * @param BookingEditAuditService        $audit            Audit writer.
     * @param PaymentRepositoryInterface     $payments         Payment summary storage.
     * @param BookingWorkflowPorts           $workflow_ports   Transaction and event ports.
     */
    public function __construct(BookingRepositoryInterface $bookings, \AmeliaStay\Application\Booking\Service\BookingEditPlanner $planner, \AmeliaStay\Application\Booking\Service\BookingEditPricingService $pricing, \AmeliaStay\Application\Booking\Service\BookingCalendarTargetValidator $calendar_targets, \AmeliaStay\Application\Booking\Service\BookingPolicySnapshotService $policy_snapshot, \AmeliaStay\Application\Booking\Service\BookingEditAuditService $audit, PaymentRepositoryInterface $payments, \AmeliaStay\Application\Booking\Service\BookingWorkflowPorts $workflow_ports)
    {
        $this->bookings = $bookings;
        $this->planner = $planner;
        $this->pricing = $pricing;
        $this->calendar_targets = $calendar_targets;
        $this->audit = $audit;
        $this->payments = $payments;
        $this->workflow_ports = $workflow_ports;
        $this->price_applier = new \AmeliaStay\Application\Booking\Service\BookingEditPriceApplier($policy_snapshot);
    }
    /**
     * Calculate a non-persisting edit preview.
     *
     * @param int               $booking_id  Booking identifier.
     * @param int               $property_id Property identifier.
     * @param BookingEditTarget $target      Complete edit target.
     *
     * @return array<string,mixed>
     * @throws \Throwable When validation or preview calculation fails.
     */
    public function preview(int $booking_id, int $property_id, BookingEditTarget $target): array
    {
        $stay_type = $this->type_to_lock($booking_id, $property_id, $target);
        $this->workflow_ports->transactions->begin();
        try {
            $type_lock = $this->calendar_targets->lock_type($property_id, $stay_type);
            $room_locks = $this->calendar_targets->lock_target($property_id, $target->accommodation_id);
            $booking = $this->load_booking($booking_id, $property_id);
            $preview = $this->build_preview($booking, $target, $room_locks, $type_lock);
            $this->workflow_ports->transactions->rollback();
            return $preview;
        } catch (\Throwable $exception) {
            $this->workflow_ports->transactions->rollback();
            throw $exception;
        }
    }
    /**
     * Commit a previously reviewed target.
     *
     * @param int               $booking_id           Booking identifier.
     * @param int               $property_id          Property identifier.
     * @param BookingEditTarget $target               Complete edit target.
     * @param string            $expected_version     Reviewed booking version.
     * @param string            $expected_fingerprint Reviewed result fingerprint.
     * @param int               $actor_user_id        Acting administrator.
     *
     * @return array{booking:Booking,warnings:array<int,array{code:string,message:string}>}
     * @throws BookingException When the target has no changes.
     * @throws \Throwable When validation, persistence, or commit fails.
     */
    public function commit(int $booking_id, int $property_id, BookingEditTarget $target, string $expected_version, string $expected_fingerprint, int $actor_user_id): array
    {
        $stay_type = $this->type_to_lock($booking_id, $property_id, $target);
        $this->workflow_ports->transactions->begin();
        $booking = null;
        $plan = null;
        try {
            $type_lock = $this->calendar_targets->lock_type($property_id, $stay_type);
            $room_locks = $this->calendar_targets->lock_target($property_id, $target->accommodation_id);
            $booking = $this->load_booking($booking_id, $property_id);
            $this->assert_version($booking, $expected_version);
            $preview = $this->build_preview($booking, $target, $room_locks, $type_lock);
            $this->assert_fingerprint($preview, $expected_fingerprint);
            $plan = $preview['plan'];
            if (!$plan instanceof BookingEditPlan || array() === $plan->changed_fields) {
                throw new BookingException('No booking changes were provided.', 'ameliastay_booking_edit_unchanged', 422);
            }
            $before = $this->before_values($booking, $plan);
            $this->apply($booking, $plan, $preview['pricing']);
            $this->bookings->save($booking);
            if (isset($preview['pricing']['extras'])) {
                $this->pricing->extras->persist($booking, $preview['pricing']['extras']);
            }
            // Only a repriced stay writes its length-of-stay result and its coupon outcome (AMST-432);
            // an edit that keeps the stored price rewrites neither.
            $price = $preview['pricing']['accommodation_price'] ?? null;
            if ($price instanceof AccommodationPrice) {
                $this->pricing->accommodation_pricing->save_booked($price, $booking, $this->bookings);
            }
            $this->audit->append($booking, $plan, $before, $actor_user_id);
            $this->workflow_ports->transactions->commit();
        } catch (\Throwable $exception) {
            $this->workflow_ports->transactions->rollback();
            throw $exception;
        }
        $this->workflow_ports->dispatch_after_commit('ameliastay_booking_modified', 'ameliastay_booking_modification_error', $booking);
        $this->workflow_ports->dispatch_after_commit(\AmeliaStay\Application\Booking\Service\ScheduledGuestEmailEvent::after_edit($plan), 'ameliastay_booking_modification_error', $booking);
        return array('booking' => $booking, 'warnings' => $preview['warnings']);
    }
    /**
     * Type to lock for an edit, judged on the booking as read before the transaction begins.
     *
     * An edit that changes a price field is checked against the target type's inventory.
     * `build_preview()` checks the choice against the booking as locked.
     *
     * @param int               $booking_id  Booking identifier.
     * @param int               $property_id Property identifier.
     * @param BookingEditTarget $target      Complete edit target.
     *
     * @return int|null Target type of a repriced edit; null for any other edit or a booking not found.
     */
    private function type_to_lock(int $booking_id, int $property_id, BookingEditTarget $target): ?int
    {
        $booking = $this->calendar_targets->booking_before_locks($property_id, $booking_id);
        return null !== $booking && $this->planner->changes_price($booking, $target) ? $target->accommodation_type_id : null;
    }
    /**
     * Build a preview while transaction locks are held.
     *
     * @param Booking           $booking    Booking aggregate.
     * @param BookingEditTarget $target     Complete edit target.
     * @param RoomLocks         $room_locks Rooms locked before the booking was read.
     * @param StayTypeLock      $type_lock  Type locked before the booking was read.
     *
     * @return array<string,mixed>
     * @throws BookingException When the booking changed before the locks were granted.
     */
    private function build_preview(Booking $booking, BookingEditTarget $target, \AmeliaStay\Application\Booking\Service\RoomLocks $room_locks, \AmeliaStay\Application\Booking\Service\StayTypeLock $type_lock): array
    {
        $plan = $this->planner->build($booking, $target);
        if ($plan->changes_price() && !$type_lock->holds($target->accommodation_type_id)) {
            throw $this->stale_booking();
        }
        $warnings = $this->calendar_targets->validate($booking, $booking->property_id, array('new_rt' => $target->accommodation_type_id, 'new_in' => $plan->stay->check_in, 'new_out' => $plan->stay->check_out), $target->accommodation_id, $room_locks);
        $pricing = $plan->changes_price() ? $this->pricing->quote($booking, $plan) : null;
        $new_total = null !== $pricing ? (int) $pricing['total_amount_cents'] : $booking->financials->get_total_amount_cents();
        $price_change = $this->price_change($booking, $pricing, $new_total);
        $price_change['deposit_amount_cents'] = $this->preview_deposit($booking, $plan, $pricing);
        $payment_impact = $this->payment_impact($booking, $new_total);
        $outcome = $this->requires_review($booking, $plan, $warnings) ? 'confirmation_required' : 'valid';
        $fingerprint = $this->fingerprint($plan, $warnings, $price_change);
        return array('outcome' => $outcome, 'booking_version' => $booking->timestamps->updated_at->format('Y-m-d\TH:i:s\Z'), 'changed_fields' => $plan->changed_fields, 'issues' => $this->issues($warnings), 'warnings' => $warnings, 'price_change' => $price_change, 'payment_impact' => $payment_impact, 'fingerprint' => $fingerprint, 'plan' => $plan, 'pricing' => $pricing);
    }
    /**
     * Apply the same deposit basis to an isolated copy for the reviewed fingerprint.
     *
     * @param Booking                  $booking Current aggregate.
     * @param BookingEditPlan          $plan Validated target.
     * @param array<string,mixed>|null $pricing Optional repricing result.
     */
    private function preview_deposit(Booking $booking, BookingEditPlan $plan, ?array $pricing): int
    {
        $copy = clone $booking;
        $copy->snapshots = clone $booking->snapshots;
        $copy->calendar = clone $booking->calendar;
        $copy->timestamps = clone $booking->timestamps;
        $this->apply($copy, $plan, $pricing);
        return $copy->financials->get_deposit_amount_cents();
    }
    /**
     * Apply a validated edit and optional repricing result.
     *
     * @param Booking                  $booking Booking aggregate.
     * @param BookingEditPlan          $plan    Validated plan.
     * @param array<string,mixed>|null $pricing Optional repricing result.
     */
    private function apply(Booking $booking, BookingEditPlan $plan, ?array $pricing): void
    {
        $booking->modify_stay_and_accommodation($plan->stay, $plan->target->accommodation_type_id);
        $booking->calendar->assign($plan->target->accommodation_id);
        $booking->calendar->hold_expires_at = $plan->hold_expires_at;
        $booking->rate_plan_id = $plan->target->rate_plan_id;
        $booking->notes = new \AmeliaStay\Domain\Booking\ValueObject\BookingNotes($plan->target->special_requests, $plan->target->admin_notes);
        $this->price_applier->apply($booking, $pricing);
    }
    /**
     * Load and lock a property-scoped booking.
     *
     * @param int $booking_id  Booking identifier.
     * @param int $property_id Property identifier.
     *
     * @throws BookingException When the booking does not exist.
     */
    private function load_booking(int $booking_id, int $property_id): Booking
    {
        $booking = $this->bookings->find_by_id_for_update($property_id, $booking_id);
        if (null === $booking) {
            throw new BookingException('Booking not found.', 'ameliastay_booking_not_found', 404);
        }
        return $booking;
    }
    /**
     * Verify the reviewed booking version.
     *
     * @param Booking $booking          Locked booking.
     * @param string  $expected_version Reviewed version.
     *
     * @throws BookingException When the booking changed after preview.
     */
    private function assert_version(Booking $booking, string $expected_version): void
    {
        if ($booking->timestamps->updated_at->format('Y-m-d\TH:i:s\Z') !== $expected_version) {
            throw $this->stale_booking();
        }
    }
    /** Another request changed the booking after the edit was previewed or read. */
    private function stale_booking(): BookingException
    {
        return new BookingException('The booking changed after preview. Review the refreshed booking.', 'ameliastay_booking_edit_stale', 409);
    }
    /**
     * Verify that recalculated results match the reviewed preview.
     *
     * @param array<string,mixed> $preview              Recalculated preview.
     * @param string              $expected_fingerprint Reviewed fingerprint.
     *
     * @throws BookingException When pricing or availability changed.
     */
    private function assert_fingerprint(array $preview, string $expected_fingerprint): void
    {
        if (!\hash_equals($expected_fingerprint, (string) $preview['fingerprint'])) {
            throw new BookingException('Availability or pricing changed after preview. Review the refreshed price.', 'ameliastay_booking_edit_preview_stale', 409);
        }
    }
    /**
     * Determine whether the edit needs explicit review.
     *
     * @param Booking         $booking  Booking aggregate.
     * @param BookingEditPlan $plan     Validated edit plan.
     * @param array           $warnings Room warnings.
     *
     * @phpstan-param array<int,array{code:string,message:string}> $warnings
     */
    private function requires_review(Booking $booking, BookingEditPlan $plan, array $warnings): bool
    {
        return $plan->changes_price() || BookingStatus::CheckedIn() === $booking->status && array() !== $plan->changed_fields || array() !== $warnings;
    }
    /**
     * Build before/after pricing details.
     *
     * @param Booking                  $booking   Booking aggregate.
     * @param array<string,mixed>|null $pricing   Optional repricing result.
     * @param int                      $new_total Resulting total.
     *
     * @return array<string,mixed>
     */
    private function price_change(Booking $booking, ?array $pricing, int $new_total): array
    {
        $old_total = $booking->financials->get_total_amount_cents();
        $items = null !== $pricing ? $this->normalize_rates($pricing['nightly_rates']) : $this->existing_rates($booking);
        $discounts = $pricing ?? \AmeliaStay\Application\Booking\Service\RetainedStayPricingService::stored_discount_fields($booking) + BookingCouponFields::from_booking($booking);
        return array('accommodation_subtotal_before_discount_cents' => $pricing['accommodation_subtotal_before_discount_cents'] ?? $booking->items->subtotal_cents(), 'los_discount' => $discounts['los_discount'], 'coupon' => $discounts['coupon'], 'removed_discounts' => BookingRemovedDiscounts::from($booking, $pricing['accommodation_price'] ?? null), 'currency' => $booking->financials->get_currency(), 'old_total_cents' => $old_total, 'old_extras_amount_cents' => $booking->financials->get_extras_amount_cents(), 'extras_amount_cents' => $pricing['extras_amount_cents'] ?? $booking->financials->get_extras_amount_cents(), 'extras' => ($pricing['extras'] ?? $this->pricing->extras->stored($booking))->to_array(), 'new_total_cents' => $new_total, 'difference_cents' => $new_total - $old_total, 'accommodation_subtotal_cents' => null !== $pricing ? (int) $pricing['accommodation_subtotal_cents'] : $booking->financials->get_stay_total_cents() - $booking->financials->get_tax_amount_cents() - $booking->financials->get_fee_amount_cents(), 'tax_amount_cents' => null !== $pricing ? (int) $pricing['tax_amount_cents'] : $booking->financials->get_tax_amount_cents(), 'exclusive_tax_amount_cents' => null !== $pricing ? (int) $pricing['exclusive_tax_amount_cents'] : $booking->financials->get_tax_amount_cents(), 'inclusive_tax_amount_cents' => null !== $pricing ? (int) $pricing['inclusive_tax_amount_cents'] : 0, 'fee_amount_cents' => null !== $pricing ? (int) $pricing['fee_amount_cents'] : $booking->financials->get_fee_amount_cents(), 'nightly_breakdown' => $items, 'charge_lines' => null !== $pricing ? $pricing['charge_lines'] : array());
    }
    /**
     * Normalize persisted nightly items.
     *
     * @param Booking $booking Booking aggregate.
     *
     * @return list<array{stay_date:string,amount_cents:int}>
     */
    private function existing_rates(Booking $booking): array
    {
        $rates = array();
        foreach ($booking->items as $item) {
            $rates[] = array('stay_date' => $item->stay_date->format('Y-m-d'), 'amount_cents' => $item->rate_amount_cents);
        }
        return $rates;
    }
    /**
     * Convert domain nightly rates to the public response shape.
     *
     * @param array $rates Nightly rates.
     *
     * @phpstan-param list<\AmeliaStay\Domain\Availability\ValueObject\NightlyRateAmount> $rates
     * @return list<array{stay_date:string,amount_cents:int}>
     */
    private function normalize_rates(array $rates): array
    {
        return \array_map(static fn($rate): array => array('stay_date' => $rate->date(), 'amount_cents' => $rate->amount_cents()), $rates);
    }
    /**
     * Calculate payment impact without changing payment rows.
     *
     * @param Booking $booking   Booking aggregate.
     * @param int     $new_total Resulting booking total.
     *
     * @return array<string,int>
     */
    private function payment_impact(Booking $booking, int $new_total): array
    {
        $summary = $this->payments->summarize_for_booking($booking->property_id, (int) $booking->id);
        $net = \max(0, $summary->paid_amount_cents - $summary->refunded_amount_cents);
        return array('paid_amount_cents' => $summary->paid_amount_cents, 'refunded_amount_cents' => $summary->refunded_amount_cents, 'net_collected_cents' => $net, 'new_balance_due_cents' => \max(0, $new_total - $net), 'overpayment_cents' => \max(0, $net - $new_total));
    }
    /**
     * Convert room warnings to preview issues.
     *
     * @param array $warnings Room warnings.
     *
     * @phpstan-param array<int,array{code:string,message:string}> $warnings
     * @return array<int,array{code:string,severity:string,message:string}>
     */
    private function issues(array $warnings): array
    {
        return \array_map(static fn(array $warning): array => array('code' => $warning['code'], 'severity' => 'warning', 'message' => $warning['message']), $warnings);
    }
    /**
     * Fingerprint all volatile reviewed results.
     *
     * @param BookingEditPlan     $plan         Validated edit plan.
     * @param array               $warnings     Room warnings.
     * @param array<string,mixed> $price_change Pricing result.
     *
     * @phpstan-param array<int,array{code:string,message:string}> $warnings
     * @throws BookingException When the fingerprint payload cannot be encoded.
     */
    private function fingerprint(BookingEditPlan $plan, array $warnings, array $price_change): string
    {
        try {
            $payload = \call_user_func('json_encode', array('changed_fields' => $plan->changed_fields, 'warnings' => $warnings, 'price_change' => $price_change), \JSON_UNESCAPED_SLASHES | \JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new BookingException('Could not create the booking edit fingerprint.', 'ameliastay_booking_edit_fingerprint_failed', 500);
        }
        if (!\is_string($payload)) {
            throw new BookingException('Could not create the booking edit fingerprint.', 'ameliastay_booking_edit_fingerprint_failed', 500);
        }
        return \hash('sha256', $payload);
    }
    /**
     * Capture values required for audit records.
     *
     * @param Booking         $booking Booking aggregate.
     * @param BookingEditPlan $plan    Validated edit plan.
     *
     * @return array<string,mixed>
     */
    private function before_values(Booking $booking, BookingEditPlan $plan): array
    {
        return array('check_in' => $booking->stay->check_in->format('Y-m-d'), 'check_out' => $booking->stay->check_out->format('Y-m-d'), 'accommodation_type_id' => $booking->accommodation_type_id, 'accommodation_id' => $booking->calendar->accommodation_id, 'adults' => $booking->stay->adults, 'children' => $booking->stay->children, 'rate_plan_id' => $booking->rate_plan_id, 'nightly_rate_override_cents' => $plan->current_override, 'hold_expires_at' => null !== $booking->calendar->hold_expires_at ? $booking->calendar->hold_expires_at->format('Y-m-d\TH:i:s\Z') : null, 'extras_amount_cents' => $booking->financials->get_extras_amount_cents(), 'total_amount_cents' => $booking->financials->get_total_amount_cents());
    }
}
