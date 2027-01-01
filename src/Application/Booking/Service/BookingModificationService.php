<?php

/**
 * Admin booking date / accommodation-type modification with repricing.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Booking\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Extras\Port\StayExtrasInterface;
use AmeliaStay\Application\Booking\DTO\BookingStoredCoupon;
use AmeliaStay\Application\Booking\DTO\CalendarPriceReview;
use AmeliaStay\Application\Booking\DTO\ModificationResult;
use AmeliaStay\Domain\Availability\Service\AvailabilityEngineInterface;
use AmeliaStay\Domain\Availability\ValueObject\AvailabilityQuery;
use AmeliaStay\Domain\Availability\ValueObject\AvailabilityQueryContext;
use AmeliaStay\Domain\Booking\Entity\Booking;
use AmeliaStay\Domain\Booking\Repository\BookingAuditLogRepositoryInterface;
use AmeliaStay\Domain\Booking\Repository\BookingRepositoryInterface;
use AmeliaStay\Domain\Booking\ValueObject\ActorType;
use AmeliaStay\Domain\Booking\ValueObject\AuditEvent;
use AmeliaStay\Domain\Booking\ValueObject\BookingAuditLog;
use AmeliaStay\Domain\Booking\ValueObject\BookingItem;
use AmeliaStay\Domain\Booking\ValueObject\BookingItemCollection;
use AmeliaStay\Domain\Booking\ValueObject\StayDetails;
use AmeliaStay\Domain\Booking\ValueObject\StayPricingScope;
use AmeliaStay\Domain\Booking\ValueObject\StayPricingTerms;
use AmeliaStay\Domain\Exception\BookingException;
use AmeliaStay\Domain\Property\Repository\PropertyRepositoryInterface;
use AmeliaStay\Domain\Shared\ValueObject\CurrencyCode;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
use AmeliaStay\Domain\Shared\ValueObject\Money;
use DateTimeImmutable;
use DateTimeZone;
/**
 * Orchestrates modify + availability + tax + audit inside one transaction.
 */
class BookingModificationService
{
    /**
     * Availability and repricing engine.
     *
     * @var AvailabilityEngineInterface
     */
    private AvailabilityEngineInterface $availability;
    /**
     * Booking persistence.
     *
     * @var BookingRepositoryInterface
     */
    private BookingRepositoryInterface $bookings;
    /**
     * Shared booking charge pricing.
     *
     * @var BookingChargePricingService
     */
    private \AmeliaStay\Application\Booking\Service\BookingChargePricingService $charge_pricing;
    /**
     * Extras the booking recorded.
     *
     * @var StayExtrasInterface
     */
    private StayExtrasInterface $extras;
    /**
     * Pricing collaborator.
     *
     * @var AccommodationPricingService Accommodation pricing.
     */
    private \AmeliaStay\Application\Booking\Service\AccommodationPricingService $accommodation_pricing;
    /**
     * Audit trail writer.
     *
     * @var BookingAuditLogRepositoryInterface
     */
    private BookingAuditLogRepositoryInterface $audit_logs;
    /**
     * Property lookup (timezone normalization for nightly dates).
     *
     * @var PropertyRepositoryInterface
     */
    private PropertyRepositoryInterface $properties;
    /**
     * Booking policy snapshot applicator.
     *
     * @var BookingPolicySnapshotService
     */
    private \AmeliaStay\Application\Booking\Service\BookingPolicySnapshotService $policy_snapshot;
    /**
     * Transactions, events, and HTML escaping for this workflow.
     *
     * @var BookingWorkflowPorts
     */
    private \AmeliaStay\Application\Booking\Service\BookingWorkflowPorts $workflow_ports;
    /**
     * Calendar physical-room target validator.
     *
     * @var BookingCalendarTargetValidator
     */
    private \AmeliaStay\Application\Booking\Service\BookingCalendarTargetValidator $calendar_targets;
    /**
     * Physical-room audit writer.
     *
     * @var BookingRoomAssignmentAuditService
     */
    private \AmeliaStay\Application\Booking\Service\BookingRoomAssignmentAuditService $room_audit;
    /**
     * Constructor.
     *
     * @param AvailabilityEngineInterface        $availability Engine.
     * @param BookingRepositoryInterface         $bookings     Bookings.
     * @param BookingPricingPorts                $pricing Shared accommodation and charge pricing.
     * @param BookingAuditLogRepositoryInterface $audit_logs   Audit log.
     * @param PropertyRepositoryInterface        $properties   Properties.
     * @param BookingPolicySnapshotService       $policy_snapshot  Policy snapshot applicator.
     * @param BookingWorkflowPorts               $workflow_ports  Transactions, hooks, escaping.
     * @param BookingCalendarTargetValidator     $calendar_targets Calendar room target validator.
     * @param BookingRoomAssignmentAuditService  $room_audit       Physical-room audit writer.
     */
    public function __construct(AvailabilityEngineInterface $availability, BookingRepositoryInterface $bookings, \AmeliaStay\Application\Booking\Service\BookingPricingPorts $pricing, BookingAuditLogRepositoryInterface $audit_logs, PropertyRepositoryInterface $properties, \AmeliaStay\Application\Booking\Service\BookingPolicySnapshotService $policy_snapshot, \AmeliaStay\Application\Booking\Service\BookingWorkflowPorts $workflow_ports, \AmeliaStay\Application\Booking\Service\BookingCalendarTargetValidator $calendar_targets, \AmeliaStay\Application\Booking\Service\BookingRoomAssignmentAuditService $room_audit)
    {
        $this->availability = $availability;
        $this->bookings = $bookings;
        $this->extras = $pricing->extras;
        $this->charge_pricing = $pricing->charge_pricing;
        $this->accommodation_pricing = $pricing->accommodation_pricing;
        $this->audit_logs = $audit_logs;
        $this->properties = $properties;
        $this->policy_snapshot = $policy_snapshot;
        $this->workflow_ports = $workflow_ports;
        $this->calendar_targets = $calendar_targets;
        $this->room_audit = $room_audit;
    }
    /**
     * Modify stay and/or accommodation type for a confirmed or checked-in booking.
     *
     * @param int         $booking_id    Booking PK.
     * @param int         $property_id   Property scope (must match booking).
     * @param string|null $check_in_ymd  Y-m-d or null to keep.
     * @param string|null $check_out_ymd Y-m-d or null to keep.
     * @param int|null    $accommodation_type_id  Accommodation type or null to keep.
     * @param int         $actor_user_id WP user performing the change.
     * @param int|null    $target_accommodation_id Optional physical room assigned atomically.
     * @param string|null $expected_version Version of the preview: booking version and reviewed price.
     *
     * @return array{booking: Booking, result: ModificationResult, warnings: array<int,array{code:string,message:string}>}
     *
     * @throws BookingException On validation, availability, or persistence errors.
     */
    public function modify(int $booking_id, int $property_id, ?string $check_in_ymd, ?string $check_out_ymd, ?int $accommodation_type_id, int $actor_user_id, ?int $target_accommodation_id = null, ?string $expected_version = null): array
    {
        $this->assert_modification_payload($check_in_ymd, $check_out_ymd, $accommodation_type_id, $target_accommodation_id);
        // Read before `begin()`: inside the transaction this read would fix the snapshot the type lock must precede.
        $stay_type = \AmeliaStay\Application\Booking\Service\StayTypeLock::type_to_lock($this->calendar_targets->booking_before_locks($property_id, $booking_id), $check_in_ymd, $check_out_ymd, $accommodation_type_id);
        $this->workflow_ports->transactions->begin();
        $booking = null;
        $mod_result = null;
        try {
            $type_lock = $this->calendar_targets->lock_type($property_id, $stay_type);
            $room_locks = $this->calendar_targets->lock_target($property_id, $target_accommodation_id);
            $booking = $this->load_booking_for_modification($property_id, $booking_id);
            $old_accommodation_id = $booking->calendar->accommodation_id;
            $this->calendar_targets->assert_version($booking, CalendarPriceReview::booking_version($expected_version));
            $plan = $this->build_modification_plan($booking, $property_id, $check_in_ymd, $check_out_ymd, $accommodation_type_id);
            $this->calendar_targets->assert_type_locked($type_lock, \AmeliaStay\Application\Booking\Service\StayTypeLock::type_to_lock($booking, $check_in_ymd, $check_out_ymd, $accommodation_type_id));
            $warnings = $this->calendar_targets->validate($booking, $property_id, $plan, $target_accommodation_id, $room_locks);
            if ($this->changes_stay_or_type($plan)) {
                $mod_result = $this->apply_priced_modification($booking, $property_id, $actor_user_id, $target_accommodation_id, $plan, $expected_version);
            } else {
                if (null !== $target_accommodation_id) {
                    $booking->calendar->assign($target_accommodation_id);
                }
                $booking->timestamps->updated_at = new DateTimeImmutable('now', new DateTimeZone('UTC'));
                $this->bookings->save($booking);
                $mod_result = new ModificationResult($plan['old_total'], $plan['old_total'], 0);
            }
            $this->room_audit->append_if_changed($booking, $old_accommodation_id, $booking->calendar->accommodation_id, ActorType::admin(), $actor_user_id > 0 ? $actor_user_id : null);
            $this->workflow_ports->transactions->commit();
        } catch (BookingException $e) {
            $this->workflow_ports->transactions->rollback();
            throw $e;
        } catch (\Throwable $e) {
            $this->workflow_ports->transactions->rollback();
            $this->workflow_ports->events->dispatch('ameliastay_booking_modification_error', $e);
            $to_throw = new BookingException(\__('Modification failed.', 'amelia-stay'), 'ameliastay_booking_modification_failed', 500);
            throw $to_throw;
        }
        $this->workflow_ports->dispatch_after_commit('ameliastay_booking_modified', 'ameliastay_booking_modification_error', $booking, $mod_result);
        $this->workflow_ports->dispatch_after_commit(\AmeliaStay\Application\Booking\Service\ScheduledGuestEmailEvent::after_modification($plan), 'ameliastay_booking_modification_error', $booking);
        return array('booking' => $booking, 'result' => $mod_result, 'warnings' => $warnings);
    }
    /**
     * Calculate a calendar change without persistence.
     *
     * @param int    $booking_id Booking identifier.
     * @param int    $property_id Property scope.
     * @param string $check_in_ymd Requested arrival date.
     * @param string $check_out_ymd Requested departure date.
     * @param int    $accommodation_type_id Requested accommodation type.
     * @param int    $target_accommodation_id Requested physical room.
     *
     * @return array<string,mixed>
     * @throws \Throwable When a preview dependency fails.
     */
    public function preview_calendar_change(int $booking_id, int $property_id, string $check_in_ymd, string $check_out_ymd, int $accommodation_type_id, int $target_accommodation_id): array
    {
        $stay_type = \AmeliaStay\Application\Booking\Service\StayTypeLock::type_to_lock($this->calendar_targets->booking_before_locks($property_id, $booking_id), $check_in_ymd, $check_out_ymd, $accommodation_type_id);
        $this->workflow_ports->transactions->begin();
        try {
            $type_lock = $this->calendar_targets->lock_type($property_id, $stay_type);
            $room_locks = $this->calendar_targets->lock_target($property_id, $target_accommodation_id);
            $booking = $this->load_booking_for_modification($property_id, $booking_id);
            $plan = $this->build_modification_plan($booking, $property_id, $check_in_ymd, $check_out_ymd, $accommodation_type_id);
            $this->calendar_targets->assert_type_locked($type_lock, \AmeliaStay\Application\Booking\Service\StayTypeLock::type_to_lock($booking, $check_in_ymd, $check_out_ymd, $accommodation_type_id));
            $warnings = $this->calendar_targets->validate($booking, $property_id, $plan, $target_accommodation_id, $room_locks);
            $review = null;
            if ($this->changes_stay_or_type($plan)) {
                $result = $this->check_availability_for_plan($booking, $property_id, $plan);
                $pricing = $this->calculate_pricing_for_plan($booking, $property_id, $plan, $result->nightly_rates());
                $review = CalendarPriceReview::of($booking, $pricing, $result->nightly_rates());
            }
        } catch (\Throwable $exception) {
            try {
                $this->workflow_ports->transactions->rollback();
            } catch (\Throwable $rollback_exception) {
                unset($rollback_exception);
            }
            throw $exception;
        }
        $this->workflow_ports->transactions->rollback();
        $requires_confirmation = $this->calendar_targets->requires_confirmation($booking, $check_in_ymd, $check_out_ymd, $accommodation_type_id, $warnings);
        return array('outcome' => $requires_confirmation ? 'confirmation_required' : 'valid', 'version' => CalendarPriceReview::version($booking->timestamps->updated_at->format('Y-m-d\TH:i:s\Z'), $review), 'warnings' => $warnings, 'price_change' => ($nullsafeVariable1 = $review) ? $nullsafeVariable1->price_change : null);
    }
    /**
     * Apply a date or accommodation-type change and its recalculated price.
     *
     * @param Booking             $booking Booking aggregate.
     * @param int                 $property_id Property scope.
     * @param int                 $actor_user_id Acting administrator.
     * @param int|null            $target_accommodation_id Target physical room.
     * @param array<string,mixed> $plan Modification plan.
     * @param string|null         $expected_version Previewed version; null when no preview was made.
     */
    private function apply_priced_modification(Booking $booking, int $property_id, int $actor_user_id, ?int $target_accommodation_id, array $plan, ?string $expected_version): ModificationResult
    {
        $result = $this->check_availability_for_plan($booking, $property_id, $plan);
        $pricing = $this->calculate_pricing_for_plan($booking, $property_id, $plan, $result->nightly_rates());
        CalendarPriceReview::of($booking, $pricing, $result->nightly_rates())->assert_reviewed($expected_version);
        $items = $this->build_items($result->nightly_rates(), $property_id, $plan['rate_plan_id'], (int) $booking->id);
        $booking->modify_stay_and_accommodation($plan['stay'], $plan['new_rt']);
        if (null !== $target_accommodation_id) {
            $booking->calendar->assign($target_accommodation_id);
        }
        $currency_code = new CurrencyCode($booking->financials->get_currency());
        $accommodation_subtotal = Money::from_minor_units($pricing['accommodation_price']->coupon->subtotal_cents, $currency_code);
        $booking->financials = $booking->financials->with_repriced_totals($pricing['new_total_cents'], $pricing['new_tax_cents'], $pricing['new_fee_cents'], $pricing['extras']->total_cents());
        $booking->snapshots->charge = $pricing['charge_snapshot'];
        $booking->items = $items;
        $pricing['accommodation_price']->apply($booking);
        $this->policy_snapshot->refresh($booking, $property_id, $accommodation_subtotal, $currency_code);
        $this->bookings->save($booking);
        $this->extras->persist($booking, $pricing['extras']);
        $this->accommodation_pricing->save_booked($pricing['accommodation_price'], $booking, $this->bookings);
        $diff_cents = $pricing['new_total_cents'] - $plan['old_total'];
        $this->append_modification_audits($booking, $property_id, $actor_user_id, $plan, $pricing['new_total_cents'], $diff_cents);
        return new ModificationResult($plan['old_total'], $pricing['new_total_cents'], $diff_cents);
    }
    /**
     * Validate that at least one mutable field is requested.
     *
     * @param string|null $check_in_ymd  Requested check-in.
     * @param string|null $check_out_ymd Requested check-out.
     * @param int|null    $accommodation_type_id  Requested accommodation type.
     * @param int|null    $target_accommodation_id Requested physical room.
     *
     * @throws BookingException When all fields are omitted.
     */
    private function assert_modification_payload(?string $check_in_ymd, ?string $check_out_ymd, ?int $accommodation_type_id, ?int $target_accommodation_id = null): void
    {
        if (array(null, null, null, null) !== array($check_in_ymd, $check_out_ymd, $accommodation_type_id, $target_accommodation_id)) {
            return;
        }
        $to_throw = new BookingException(\__('At least one of check_in, check_out, or accommodation_type_id must be provided.', 'amelia-stay'), 'ameliastay_booking_invalid_payload', 422);
        throw $to_throw;
    }
    /**
     * Load and validate booking ownership.
     *
     * @param int $property_id Property scope.
     * @param int $booking_id  Booking id.
     *
     * @throws BookingException When booking is missing or out of scope.
     */
    private function load_booking_for_modification(int $property_id, int $booking_id): Booking
    {
        $booking = $this->bookings->find_by_id_for_update($property_id, $booking_id);
        if (null === $booking) {
            $to_throw = new BookingException(\__('Booking not found.', 'amelia-stay'), 'ameliastay_booking_not_found', 404);
            throw $to_throw;
        }
        if ($booking->property_id === $property_id) {
            $this->calendar_targets->assert_mutable_booking($booking);
            return $booking;
        }
        $to_throw = new BookingException(\__('Booking does not belong to this property.', 'amelia-stay'), 'ameliastay_forbidden', 403);
        throw $to_throw;
    }
    /**
     * Build immutable plan inputs before availability/tax calls.
     *
     * @param Booking     $booking       Booking aggregate.
     * @param int         $property_id   Property scope.
     * @param string|null $check_in_ymd  Requested check-in date.
     * @param string|null $check_out_ymd Requested check-out date.
     * @param int|null    $accommodation_type_id  Requested accommodation type id.
     *
     * @return array<string, mixed>
     *
     * @throws BookingException When payload is invalid.
     */
    private function build_modification_plan(Booking $booking, int $property_id, ?string $check_in_ymd, ?string $check_out_ymd, ?int $accommodation_type_id): array
    {
        $property_tz = $this->build_property_timezone($property_id);
        $new_in = null !== $check_in_ymd ? $this->parse_hotel_date($check_in_ymd, 'check_in') : $booking->stay->check_in;
        $new_out = null !== $check_out_ymd ? $this->parse_hotel_date($check_out_ymd, 'check_out') : $booking->stay->check_out;
        $new_rt = null !== $accommodation_type_id ? $accommodation_type_id : $booking->accommodation_type_id;
        $this->calendar_targets->assert_checked_in_start($booking, $new_in);
        if ($new_out <= $new_in) {
            $to_throw = new BookingException(\__('check_out must be after check_in.', 'amelia-stay'), 'ameliastay_booking_invalid_dates', 422);
            throw $to_throw;
        }
        $rate_plan_id = $booking->rate_plan_id;
        if (null === $rate_plan_id || $rate_plan_id < 1) {
            $to_throw = new BookingException(\__('Booking has no rate plan; modification is not supported.', 'amelia-stay'), 'ameliastay_booking_invalid_field', 422, array('field' => 'rate_plan_id'));
            throw $to_throw;
        }
        return array('property_tz' => $property_tz, 'stay' => new StayDetails($new_in, $new_out, $booking->stay->adults, $booking->stay->children), 'new_rt' => $new_rt, 'rate_plan_id' => $rate_plan_id, 'new_in' => $new_in, 'new_out' => $new_out, 'old_total' => $booking->financials->get_total_amount_cents(), 'old_in' => $booking->stay->check_in->format('Y-m-d'), 'old_out' => $booking->stay->check_out->format('Y-m-d'), 'old_rt' => $booking->accommodation_type_id, 'adults' => $booking->stay->adults, 'children' => $booking->stay->children);
    }
    /**
     * Whether a plan prices the stay again, judged as the booking edit judges it
     * ({@see StayPricingTerms}). A calendar move keeps the guests, the rate plan and pricing by plan,
     * so only new dates or a new accommodation type reprice; a move to another unit does not.
     *
     * @param array<string,mixed> $plan Modification plan.
     */
    private function changes_stay_or_type(array $plan): bool
    {
        $before = new StayPricingTerms($plan['old_in'], $plan['old_out'], $plan['old_rt'], $plan['rate_plan_id'], null, $plan['adults'], $plan['children']);
        $after = StayPricingTerms::of($plan['new_in'], $plan['new_out'], $plan['new_rt'], $plan['rate_plan_id'], null, $plan['adults'], $plan['children']);
        return StayPricingScope::Repricing() === $before->scope_of($after);
    }
    /**
     * Resolve property timezone object from configured property timezone id.
     *
     * @param int $property_id Property scope.
     *
     * @throws BookingException When timezone id is missing or not a valid IANA identifier.
     */
    private function build_property_timezone(int $property_id): DateTimeZone
    {
        $property_tz_id = $this->property_timezone_id($property_id);
        try {
            return new DateTimeZone($property_tz_id);
        } catch (\Throwable $exception) {
            $message = sprintf(
                /* translators: 1: Property id. 2: Timezone id from database. */
                \__('Property #%1$d has invalid timezone identifier %2$s.', 'amelia-stay'),
                $property_id,
                $property_tz_id
            );
            $to_throw = new BookingException($message, 'ameliastay_property_timezone_invalid', 422, array(), $exception);
            throw $to_throw;
        }
    }
    /**
     * Check availability for the computed modification plan.
     *
     * @param Booking              $booking     Booking aggregate.
     * @param int                  $property_id Property scope.
     * @param array<string, mixed> $plan        Modification plan.
     *
     * @throws BookingException When unavailability is detected.
     */
    private function check_availability_for_plan(Booking $booking, int $property_id, array $plan)
    {
        $query = new AvailabilityQuery($property_id, $plan['new_rt'], $plan['rate_plan_id'], $plan['new_in'], $plan['new_out'], $plan['adults'], $plan['children'], new AvailabilityQueryContext(\true, null !== $booking->id ? (int) $booking->id : null));
        $result = $this->availability->check_single($query);
        if ($result->is_available()) {
            return $result;
        }
        $to_throw = new BookingException(\__('The requested stay is not available.', 'amelia-stay'), 'ameliastay_booking_unavailable', 409, array('reason' => $this->workflow_ports->html->escape((string) $result->unavailable_reason())));
        throw $to_throw;
    }
    /**
     * Compute recalculated totals for the modified stay.
     *
     * @param Booking                                                                   $booking             Booking aggregate.
     * @param int                                                                       $property_id         Property scope.
     * @param array<string, mixed>                                                      $plan                Modification plan.
     * @param array<int, \AmeliaStay\Domain\Availability\ValueObject\NightlyRateAmount> $nightly_rates Nightly lines.
     *
     * @return array{extras:\AmeliaStay\Domain\Extras\ValueObject\BookingExtraLines,accommodation_price:\AmeliaStay\Application\Booking\DTO\AccommodationPrice,new_total_cents:int,new_tax_cents:int,new_fee_cents:int,charge_snapshot:string}
     */
    private function calculate_pricing_for_plan(Booking $booking, int $property_id, array $plan, array $nightly_rates): array
    {
        // The coupon quote service decides what happens to the coupon redeemed at booking time (AMST-432).
        $currency = $booking->financials->get_currency();
        $price = $this->accommodation_pricing->price($nightly_rates, $plan['rate_plan_id'], new BookingStoredCoupon($booking), $booking, null, $currency);
        $accommodation_subtotal_cents = $price->coupon->subtotal_cents;
        $local_in = new DateTimeImmutable($plan['new_in']->format('Y-m-d') . ' 00:00:00', $plan['property_tz']);
        $local_out = new DateTimeImmutable($plan['new_out']->format('Y-m-d') . ' 00:00:00', $plan['property_tz']);
        $quote = $this->charge_pricing->quote($property_id, $accommodation_subtotal_cents, $currency, $local_in, $local_out, $plan['adults'], $plan['children'], $plan['new_rt'], $price->nightly_rates());
        $extras = $this->extras->for_stay($booking, $plan['stay']);
        return array('accommodation_price' => $price, 'extras' => $extras, 'new_total_cents' => $quote->total_amount_cents() + $extras->total_cents(), 'new_tax_cents' => $quote->tax_amount_cents(), 'new_fee_cents' => $quote->fee_amount_cents(), 'charge_snapshot' => $quote->charge_snapshot);
    }
    /**
     * Append audit rows for the applied modification.
     *
     * @param Booking              $booking         Booking aggregate.
     * @param int                  $property_id     Property scope.
     * @param int                  $actor_user_id   Actor id.
     * @param array<string, mixed> $plan            Modification plan.
     * @param int                  $new_total_cents New total.
     * @param int                  $diff_cents      Delta amount.
     */
    private function append_modification_audits(Booking $booking, int $property_id, int $actor_user_id, array $plan, int $new_total_cents, int $diff_cents): void
    {
        $actor_id = $actor_user_id > 0 ? $actor_user_id : null;
        $new_in = $plan['new_in']->format('Y-m-d');
        $new_out = $plan['new_out']->format('Y-m-d');
        if ($plan['old_in'] !== $new_in || $plan['old_out'] !== $new_out) {
            $this->audit_logs->append(new BookingAuditLog((int) $booking->id, $property_id, AuditEvent::BOOKING_DATES_MODIFIED, ActorType::admin(), $actor_id, array('old_check_in' => $plan['old_in'], 'old_check_out' => $plan['old_out'], 'new_check_in' => $new_in, 'new_check_out' => $new_out)));
        }
        if ($plan['old_rt'] !== $plan['new_rt']) {
            $this->audit_logs->append(new BookingAuditLog((int) $booking->id, $property_id, AuditEvent::BOOKING_ROOM_TYPE_CHANGED, ActorType::admin(), $actor_id, array('old_accommodation_type_id' => $plan['old_rt'], 'new_accommodation_type_id' => $plan['new_rt'])));
        }
        if (0 !== $diff_cents) {
            $this->audit_logs->append(new BookingAuditLog((int) $booking->id, $property_id, AuditEvent::BOOKING_PRICE_RECALCULATED, ActorType::admin(), $actor_id, array('old_total_cents' => $plan['old_total'], 'new_total_cents' => $new_total_cents, 'diff_cents' => $diff_cents)));
        }
    }
    /**
     * Build nightly line items from engine output.
     *
     * @param array<int, \AmeliaStay\Domain\Availability\ValueObject\NightlyRateAmount> $nightly_lines Lines.
     * @param int                                                                       $property_id   Property.
     * @param int                                                                       $rate_plan_id  Plan id.
     * @param int                                                                       $booking_id    Parent booking id.
     */
    private function build_items(array $nightly_lines, int $property_id, int $rate_plan_id, int $booking_id): BookingItemCollection
    {
        $items = array();
        foreach ($nightly_lines as $line) {
            $items[] = new BookingItem($property_id, $booking_id, $this->parse_hotel_date($line->date()), $line->amount_cents(), $rate_plan_id);
        }
        return new BookingItemCollection($items);
    }
    /**
     * Resolve property IANA timezone id from persisted property data.
     *
     * @param int $property_id Property PK.
     *
     * @throws BookingException When property or timezone id is missing.
     */
    private function property_timezone_id(int $property_id): string
    {
        if ($this->properties->find_by_id(new EntityId($property_id)) === null) {
            throw new BookingException(\esc_html__('Property not found.', 'amelia-stay'), 'ameliastay_property_not_found', 404);
        }
        $prop = $this->properties->find_by_id(new EntityId($property_id));
        $row = $prop->to_api_array();
        $id = isset($row['timezone']) && \is_string($row['timezone']) ? (string) $row['timezone'] : '';
        if ('' === $id) {
            $message = sprintf(
                /* translators: %d: property id. */
                \__('Property #%d has no timezone configured.', 'amelia-stay'),
                $property_id
            );
            $to_throw = new BookingException($message, 'ameliastay_property_timezone_missing', 422);
            throw $to_throw;
        }
        return $id;
    }
    /**
     * Parse a date-only hotel night into the domain's canonical UTC date value.
     *
     * A database DATE is not an instant. Parsing local midnight and converting it
     * to UTC shifts the stored date for positive and negative UTC offsets.
     *
     * @param string $ymd   Calendar date in Y-m-d format.
     * @param string $field Source field for error context.
     */
    private function parse_hotel_date(string $ymd, string $field = 'date'): DateTimeImmutable
    {
        return \AmeliaStay\Application\Booking\Service\AdminBookingStayValidator::parse_hotel_date($ymd, $field);
    }
}
