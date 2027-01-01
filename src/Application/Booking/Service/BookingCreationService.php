<?php

/**
 * Atomic booking creation flow.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Application\Booking\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Extras\ValueObject\BookingExtraLines;
use AmeliaStay\Application\Booking\DTO\BookingCouponCode;
use AmeliaStay\Application\Booking\Command\AdminBookingCommand;
use AmeliaStay\Application\Booking\Command\BookingRequest;
use AmeliaStay\Domain\Booking\ValueObject\ConfirmClaim;
use AmeliaStay\Application\Booking\DTO\BookingCreationResult;
use AmeliaStay\Application\Payment\Service\BankTransferService;
use AmeliaStay\Application\Payment\Service\BookingPaymentService;
use AmeliaStay\Application\Payment\Service\PaymentService;
use AmeliaStay\Domain\Availability\Service\AvailabilityEngineInterface;
use AmeliaStay\Domain\Availability\ValueObject\AvailabilityQuery;
use AmeliaStay\Domain\Availability\ValueObject\AvailabilityQueryContext;
use AmeliaStay\Domain\Availability\ValueObject\AvailabilityReasons;
use AmeliaStay\Domain\Availability\ValueObject\AvailabilityResult;
use AmeliaStay\Domain\Availability\ValueObject\NightlyRateAmount;
use AmeliaStay\Domain\Booking\Entity\Booking;
use AmeliaStay\Domain\Booking\Repository\BookingAuditLogRepositoryInterface;
use AmeliaStay\Domain\Booking\Repository\BookingRepositoryInterface;
use AmeliaStay\Domain\Booking\Service\BookingNumberGenerator;
use AmeliaStay\Domain\Booking\ValueObject\ActorType;
use AmeliaStay\Domain\Booking\ValueObject\BookingFinancials;
use AmeliaStay\Domain\Booking\ValueObject\BookingItem;
use AmeliaStay\Domain\Booking\ValueObject\BookingItemCollection;
use AmeliaStay\Domain\Booking\ValueObject\StayDetails;
use AmeliaStay\Domain\Exception\BookingException;
use AmeliaStay\Domain\Exception\PaymentException;
use AmeliaStay\Domain\Finance\ValueObject\ChargeCalculationResult;
use AmeliaStay\Domain\Guest\Repository\GuestRepositoryInterface;
use AmeliaStay\Domain\Restriction\Service\RestrictionEvaluator;
use AmeliaStay\Domain\Shared\Service\CurrencyMinorUnits;
use AmeliaStay\Domain\Shared\ValueObject\CurrencyCode;
use AmeliaStay\Domain\Shared\ValueObject\Money;
use DateInterval;
use DateTimeImmutable;
use DateTimeZone;
use Closure;
use RuntimeException;
/**
 * Orchestrates the full transactional booking creation.
 */
class BookingCreationService
{
    /**
     * Availability engine.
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
     * Atomic booking number generator.
     *
     * @var BookingNumberGenerator
     */
    private BookingNumberGenerator $number_gen;
    /**
     * Guest repository.
     *
     * @var GuestRepositoryInterface
     */
    private GuestRepositoryInterface $guests;
    /**
     * Charge rules, calculator, and lock repository for creation.
     *
     * @var BookingChargeLockPorts
     */
    private \AmeliaStay\Application\Booking\Service\BookingChargeLockPorts $tax_locks;
    /**
     * Pricing collaborators.
     *
     * @var BookingPricingPorts
     */
    private \AmeliaStay\Application\Booking\Service\BookingPricingPorts $pricing_ports;
    /**
     * Booking policy snapshot applicator.
     *
     * @var BookingPolicySnapshotService
     */
    private \AmeliaStay\Application\Booking\Service\BookingPolicySnapshotService $policy_snapshot;
    /**
     * Booking creation audit writer.
     *
     * @var BookingCreationAuditService
     */
    private \AmeliaStay\Application\Booking\Service\BookingCreationAuditService $creation_audit;
    /**
     * Transactions, events, and HTML escaping for this workflow.
     *
     * @var BookingWorkflowPorts
     */
    private \AmeliaStay\Application\Booking\Service\BookingWorkflowPorts $workflow_ports;
    /**
     * Payment initiation (null when no online gateway is wired up).
     *
     * @var PaymentService|null
     */
    private ?PaymentService $payment_service = null;
    /**
     * Optional physical-room guard executed inside the admin creation transaction.
     *
     * @var Closure(AdminBookingCommand): void|null
     */
    private ?Closure $admin_assignment_guard = null;
    /**
     * Opens the pending payment for bookings paid by bank transfer.
     *
     * @var BankTransferService|null
     */
    private ?BankTransferService $bank_transfers = null;
    /**
     * Records payments the gateway completed at once.
     *
     * @var BookingPaymentService|null
     */
    private ?BookingPaymentService $booking_payments = null;
    /**
     * Constructor.
     *
     * @param AvailabilityEngineInterface        $availability    Engine.
     * @param BookingRepositoryInterface         $bookings        Persistence.
     * @param BookingNumberGenerator             $number_gen      Number generator.
     * @param GuestRepositoryInterface           $guests          Guest dedup.
     * @param BookingChargeLockPorts             $tax_locks       Charge rules, calculator, locks.
     * @param BookingPricingPorts                $pricing_ports   Pricing collaborators.
     * @param BookingPolicySnapshotService       $policy_snapshot Snapshot/deposit applicator.
     * @param BookingAuditLogRepositoryInterface $audit_logs      Audit trail.
     * @param BookingWorkflowPorts               $workflow_ports  Transactions, hooks, escaping.
     */
    public function __construct(AvailabilityEngineInterface $availability, BookingRepositoryInterface $bookings, BookingNumberGenerator $number_gen, GuestRepositoryInterface $guests, \AmeliaStay\Application\Booking\Service\BookingChargeLockPorts $tax_locks, \AmeliaStay\Application\Booking\Service\BookingPricingPorts $pricing_ports, \AmeliaStay\Application\Booking\Service\BookingPolicySnapshotService $policy_snapshot, BookingAuditLogRepositoryInterface $audit_logs, \AmeliaStay\Application\Booking\Service\BookingWorkflowPorts $workflow_ports)
    {
        $this->availability = $availability;
        $this->bookings = $bookings;
        $this->number_gen = $number_gen;
        $this->guests = $guests;
        $this->tax_locks = $tax_locks;
        $this->pricing_ports = $pricing_ports;
        $this->policy_snapshot = $policy_snapshot;
        $this->creation_audit = new \AmeliaStay\Application\Booking\Service\BookingCreationAuditService($audit_logs);
        $this->workflow_ports = $workflow_ports;
    }
    /**
     * Wire in the payment service after construction.
     *
     * @param PaymentService $service Payment initiation service.
     */
    public function set_payment_service(PaymentService $service): void
    {
        $this->payment_service = $service;
    }
    /**
     * Wire in the bank transfer service after construction.
     *
     * @param BankTransferService $service Bank transfer lifecycle.
     */
    public function set_bank_transfer_service(BankTransferService $service): void
    {
        $this->bank_transfers = $service;
    }
    /**
     * Wire in the service that records payments the gateway completed at once.
     *
     * @param BookingPaymentService $service Booking payment state machine.
     */
    public function set_booking_payment_service(BookingPaymentService $service): void
    {
        $this->booking_payments = $service;
    }
    /**
     * Set the physical-room validator used by staff-created bookings.
     *
     * @param callable(AdminBookingCommand): void $guard Transactional assignment guard.
     */
    public function set_admin_assignment_guard(callable $guard): void
    {
        $this->admin_assignment_guard = Closure::fromCallable($guard);
    }
    /**
     * Execute the full booking creation flow inside a single DB transaction.
     *
     * @param BookingRequest    $request Booking parameters.
     * @param ConfirmClaim|null $claim Public attempt; absent for admin creation.
     *
     * @return BookingCreationResult Booking and optional PaymentIntent for frontend.
     *
     * @throws BookingException On validation failure or unavailability.
     */
    public function create(BookingRequest $request, ?ConfirmClaim $claim = null): BookingCreationResult
    {
        $result = $this->in_transaction(function () use ($request, $claim): BookingCreationResult {
            // First statement of the transaction: the accommodation type lock. Then the session's
            // hold is checked and released, because the booking takes its place.
            $this->tax_locks->session_hold->consume($request, $claim);
            $result = $this->create_within_transaction($request);
            $this->tax_locks->session_hold->bind($claim, $result->booking);
            return $result;
        });
        $booking = $result->booking;
        try {
            $payment_intent = \AmeliaStay\Application\Booking\Service\BookingPaymentInitiator::initiate_for_booking($booking, $request, $this->payment_service, $result->payment_method, ($nullsafeVariable1 = $claim) ? $nullsafeVariable1->confirmation_token : null, ($nullsafeVariable2 = $claim) ? $nullsafeVariable2->return_page_url : null, $this->workflow_ports->logger);
        } catch (\Throwable $exception) {
            $this->discard_failed_checkout($booking, $exception);
        }
        $this->announce_confirmed($booking);
        if (null !== (($nullsafeVariable3 = $payment_intent) ? $nullsafeVariable3->charge_id : null) && null !== $this->booking_payments) {
            $booking = $this->booking_payments->confirm_completed_checkout($booking, (string) $result->payment_method, $payment_intent);
        }
        return new BookingCreationResult($booking, $payment_intent, $result->payment_method, $result->payment_hold_expires_at, $result->extras);
    }
    /**
     * A failed post-commit gateway call removes the booking and keeps the gateway error.
     *
     * @param Booking    $booking   Committed checkout.
     * @param \Throwable $exception Initiation failure.
     * @throws PaymentException Original gateway error, or a wrapped unexpected failure.
     * @return never
     */
    private function discard_failed_checkout(Booking $booking, \Throwable $exception)
    {
        // A Square charge whose outcome is unknown keeps the booking pending for the cleanup task.
        $charge_unknown = (bool) (($nullsafeVariable4 = $this->booking_payments) ? $nullsafeVariable4->has_unresolved_charge($booking->property_id, (int) $booking->id) : null);
        (new \AmeliaStay\Application\Booking\Service\BookingCheckoutFailureHandler($this->bookings, $this->workflow_ports))->discard($booking, $exception, $charge_unknown);
    }
    /**
     * Staff-created booking: no session lock, always confirmed after commit.
     *
     * @param AdminBookingCommand $cmd           Admin payload.
     * @param int                 $actor_user_id Acting WordPress user id.
     *
     * @return Booking Persisted booking.
     *
     * @throws BookingException On validation failure or unavailability.
     */
    public function create_from_admin(AdminBookingCommand $cmd, int $actor_user_id): Booking
    {
        $booking = $this->in_transaction(fn(): Booking => $this->create_from_admin_within_transaction($cmd, $actor_user_id));
        $this->announce_confirmed($booking);
        return $booking;
    }
    /**
     * Run the creation in one transaction; any failure rolls it back.
     *
     * @template T
     * @param callable():T $work Creation steps.
     * @return T Result of the committed work.
     *
     * @throws BookingException The refusal itself, or a wrapped unexpected failure.
     */
    private function in_transaction(callable $work)
    {
        $this->workflow_ports->transactions->begin();
        try {
            $result = $work();
            $this->workflow_ports->transactions->commit();
            return $result;
        } catch (BookingException $booking_exception) {
            $this->workflow_ports->transactions->rollback();
            throw $booking_exception;
        } catch (\Throwable $exception) {
            $this->workflow_ports->transactions->rollback();
            $message = \sprintf(
                /* translators: %s: underlying error message (HTML-escaped). */
                'Booking creation failed: %s',
                $this->workflow_ports->html->escape($exception->getMessage())
            );
            $to_throw = new BookingException($message, 'ameliastay_booking_creation_failed', 500);
            throw $to_throw;
        }
    }
    /**
     * Tell the listeners about a booking confirmed at creation; their failure keeps the booking.
     *
     * @param Booking $booking Committed booking.
     */
    private function announce_confirmed(Booking $booking): void
    {
        if ('confirmed' !== $booking->status->value()) {
            return;
        }
        try {
            $this->workflow_ports->events->dispatch('ameliastay_booking_confirmed', $booking);
        } catch (\Throwable $exception) {
            $this->workflow_ports->events->dispatch('ameliastay_booking_post_commit_error', $exception, $booking);
        }
    }
    /**
     * Inner creation logic executed within the DB transaction.
     *
     * @param BookingRequest $request Booking parameters.
     *
     * @return BookingCreationResult Saved booking and selected gateway.
     *
     * @throws BookingException On unavailability.
     */
    private function create_within_transaction(BookingRequest $request): BookingCreationResult
    {
        $avail_result = $this->availability->check_single(new AvailabilityQuery($request->property_id, $request->accommodation_type_id, $request->rate_plan_id, $request->check_in, $request->check_out, $request->adults, $request->children, new AvailabilityQueryContext(\true)));
        $this->throw_if_public_availability_failed($avail_result);
        $property_currency = $this->pricing_ports->currency_resolver->resolve_property_currency($request->property_id);
        $price = $this->pricing_ports->accommodation_pricing->price($avail_result->nightly_rates(), $request->rate_plan_id, new BookingCouponCode($request->price_terms->coupon_code, $request->guest_data->email), null, null, $property_currency);
        $accommodation_subtotal_cents = $price->coupon->subtotal_cents;
        $this->pricing_ports->currency_resolver->assert_request_currency_matches_property($request->currency, $property_currency);
        $this->pricing_ports->currency_resolver->assert_gateway_currency_matches_property($request, $property_currency);
        $currency_code = new CurrencyCode($property_currency);
        $accommodation_subtotal = Money::from_minor_units($accommodation_subtotal_cents, $currency_code);
        $charge_quote = $this->pricing_ports->charge_pricing->quote($request->property_id, $accommodation_subtotal_cents, $property_currency, $request->check_in, $request->check_out, $request->adults, $request->children, $request->accommodation_type_id, $price->nightly_rates());
        $extras = $this->pricing_ports->extras->quote($request, $property_currency);
        $extra_lines = $extras->lines ?? BookingExtraLines::none();
        $total_amount_cents = $charge_quote->total_amount_cents() + $extra_lines->total_cents();
        // Hold validation has bound the total the guest accepted; nothing is booked at another one.
        if ($request->price_terms->accepted_total_cents !== $total_amount_cents) {
            $to_throw = BookingException::price_changed($total_amount_cents);
            throw $to_throw;
        }
        $tax_amount_cents = $charge_quote->tax_amount_cents();
        $fee_amount_cents = $charge_quote->fee_amount_cents();
        $guest = $this->guests->find_or_create_by_email($request->guest_data);
        $this->workflow_ports->register_guest_document($guest, $request->id_document);
        $utc = new DateTimeZone('UTC');
        $now = new DateTimeImmutable('now', $utc);
        $number = $this->number_gen->generate($request->property_id, $now);
        $items = $this->build_items($avail_result->nightly_rates(), $request->property_id, $request->rate_plan_id);
        $stay = new StayDetails($request->check_in, $request->check_out, $request->adults, $request->children);
        $booking = Booking::create($number, $request->property_id, $request->accommodation_type_id, (int) $guest->get_id(), $request->rate_plan_id, $stay, $request->source);
        $financials = new BookingFinancials($total_amount_cents, $tax_amount_cents, $fee_amount_cents, 0, $property_currency, 0, $extra_lines->total_cents());
        $booking->fill_financial($financials, $request->special_requests, $items);
        $price->apply($booking);
        $this->policy_snapshot->apply($booking, $request->property_id, $accommodation_subtotal, $currency_code);
        $payment_method = \AmeliaStay\Application\Booking\Service\BookingPaymentMethodSelector::select_chargeable($request->payment_methods, $request->payment_method, $booking->financials->get_deposit_amount_cents(), $property_currency, $this->pricing_ports->gateways);
        $booking->snapshots->charge = $charge_quote->charge_snapshot;
        if (\AmeliaStay\Application\Booking\Service\BookingBankTransferCheckout::confirms_at_creation($payment_method)) {
            $booking->confirm();
        }
        $this->assert_tax_financials_match_tax_result($booking, $charge_quote->result);
        $booking = $this->bookings->save($booking);
        $this->pricing_ports->extras->persist($booking, $extra_lines);
        $this->pricing_ports->accommodation_pricing->save_booked($price, $booking, $this->bookings);
        // A booking that waits for an online payment keeps its unit through its own hold.
        $hold_expires_at = $this->tax_locks->payment_hold->open($booking, $request->session_token);
        $this->creation_audit->append_created($booking);
        $this->creation_audit->append_confirmed($booking, ActorType::system());
        ($nullsafeVariable5 = $this->workflow_ports->room_assigner) ? $nullsafeVariable5->assign_if_enabled($booking) : null;
        \AmeliaStay\Application\Booking\Service\BookingBankTransferCheckout::open($this->bank_transfers, $booking, $payment_method);
        return new BookingCreationResult($booking, null, $payment_method, $hold_expires_at, $extras);
    }
    /**
     * Refuse a guest checkout whose stay is not available any more.
     *
     * @param AvailabilityResult $avail_result Availability outcome.
     *
     * @throws BookingException When unavailable.
     */
    private function throw_if_public_availability_failed(AvailabilityResult $avail_result): void
    {
        if ($avail_result->is_available()) {
            return;
        }
        $to_throw = new BookingException('The requested stay is no longer available.', 'ameliastay_booking_unavailable', 409, array('reason' => $this->workflow_ports->html->escape((string) $avail_result->unavailable_reason()), 'held' => $avail_result->held_only()));
        throw $to_throw;
    }
    /**
     * Admin booking persistence and audit inside the active transaction.
     *
     * @param AdminBookingCommand $cmd           Command.
     * @param int                 $actor_user_id Acting WordPress user id.
     *
     * @return Booking Saved booking.
     *
     * @throws BookingException When unavailable or rate plan invalid.
     */
    private function create_from_admin_within_transaction(AdminBookingCommand $cmd, int $actor_user_id): Booking
    {
        $booking = $this->build_admin_booking_within_transaction($cmd);
        $this->creation_audit->append_created($booking, $actor_user_id);
        $this->creation_audit->append_confirmed($booking, ActorType::admin(), $actor_user_id);
        ($nullsafeVariable6 = $this->workflow_ports->room_assigner) ? $nullsafeVariable6->assign_if_enabled($booking) : null;
        ($nullsafeVariable7 = $this->bank_transfers) ? $nullsafeVariable7->open_for_choice($booking, $cmd->meta->payment_method, $actor_user_id) : null;
        return $booking;
    }
    /**
     * Build and persist an admin booking inside the active transaction.
     *
     * @param AdminBookingCommand $cmd Command.
     *
     * @return Booking Saved booking.
     *
     * @throws BookingException When unavailable or rate plan invalid.
     */
    private function build_admin_booking_within_transaction(AdminBookingCommand $cmd): Booking
    {
        if (null !== $this->admin_assignment_guard) {
            ($this->admin_assignment_guard)($cmd);
        }
        $use_override = $cmd->stay->uses_nightly_override();
        $avail_result = $this->run_admin_availability_query($cmd, $use_override);
        $this->throw_if_admin_availability_failed($avail_result, $use_override);
        return $this->persist_admin_booking($cmd, $use_override, $avail_result);
    }
    /**
     * Availability probe for staff bookings (transactional, admin flags).
     *
     * @param AdminBookingCommand $cmd          Command payload.
     * @param bool                $use_override Whether a nightly override replaces the plan grid.
     */
    private function run_admin_availability_query(AdminBookingCommand $cmd, bool $use_override): AvailabilityResult
    {
        return $this->availability->check_single(new AvailabilityQuery($cmd->stay->property_id, $cmd->stay->accommodation_type_id, $use_override ? 0 : (int) $cmd->stay->rate_plan_id, $cmd->stay->check_in, $cmd->stay->check_out, $cmd->stay->adults, $cmd->stay->children, new AvailabilityQueryContext(\true, null, $use_override, \true)));
    }
    /**
     * Throws when the admin availability probe failed.
     *
     * @param AvailabilityResult $avail_result Availability outcome.
     * @param bool               $use_override Whether nightly override mode is active.
     *
     * @throws BookingException When unavailable.
     */
    private function throw_if_admin_availability_failed(AvailabilityResult $avail_result, bool $use_override): void
    {
        if ($avail_result->is_available()) {
            return;
        }
        $reason = (string) $avail_result->unavailable_reason();
        if (!$use_override && AvailabilityReasons::INVALID_RATE_PLAN === $reason) {
            $to_throw = new BookingException('The selected rate plan is not valid for this stay.', 'ameliastay_booking_rate_plan_not_found', 422);
            throw $to_throw;
        }
        $message = $this->admin_unavailability_message($reason);
        $escaped_reason = $this->workflow_ports->html->escape($reason);
        $to_throw = new BookingException($message, 'ameliastay_booking_unavailable', 409, array('reason' => $escaped_reason));
        throw $to_throw;
    }
    /**
     * Staff-facing explanation for the first failed availability rule.
     *
     * @param string $reason Machine-readable availability or restriction code.
     */
    private function admin_unavailability_message(string $reason): string
    {
        $messages = array(AvailabilityReasons::INVALID_OCCUPANCY => 'The guest count exceeds this accommodation type capacity.', AvailabilityReasons::NO_ACCOMMODATIONS => 'No accommodation is available for the selected dates, including preparation and turnover nights.', AvailabilityReasons::MISSING_NIGHTLY_RATES => 'A nightly rate is missing for one or more selected dates.', AvailabilityReasons::BUFFER_NIGHT_CONFLICT => 'Preparation or turnover nights conflict with an existing booking.', RestrictionEvaluator::VIOLATION_MIN_LOS => 'The stay is shorter than the minimum length of stay for the arrival date.', RestrictionEvaluator::VIOLATION_MAX_LOS => 'The stay exceeds the maximum length of stay for the arrival date.', RestrictionEvaluator::VIOLATION_CTA => 'Check-in is closed on the selected arrival date.', RestrictionEvaluator::VIOLATION_CTD => 'Check-out is closed on the selected departure date.', RestrictionEvaluator::VIOLATION_STOP_SELL => 'The selected rate plan is closed for one or more stay dates.');
        return $messages[$reason] ?? 'The requested stay is no longer available.';
    }
    /**
     * Persists a confirmed admin booking after availability succeeded.
     *
     * @param AdminBookingCommand $cmd          Command payload.
     * @param bool                $use_override Whether nightly override mode is active.
     * @param AvailabilityResult  $avail_result Successful availability snapshot.
     */
    private function persist_admin_booking(AdminBookingCommand $cmd, bool $use_override, AvailabilityResult $avail_result): Booking
    {
        $property_currency = $this->pricing_ports->currency_resolver->resolve_property_currency($cmd->stay->property_id);
        $nightly_lines = $use_override ? self::build_nightly_override_lines($cmd->stay->check_in, $cmd->stay->check_out, CurrencyMinorUnits::round((int) $cmd->stay->nightly_rate_override_cents, $property_currency)) : $avail_result->nightly_rates();
        $price = $this->pricing_ports->accommodation_pricing->price($nightly_lines, $use_override ? null : $cmd->stay->rate_plan_id, null, null, null, $property_currency);
        $accommodation_subtotal_cents = $price->coupon->subtotal_cents;
        $currency_code = new CurrencyCode($property_currency);
        $accommodation_subtotal = Money::from_minor_units($accommodation_subtotal_cents, $currency_code);
        $charge_quote = $this->pricing_ports->charge_pricing->quote($cmd->stay->property_id, $accommodation_subtotal_cents, $property_currency, $cmd->stay->check_in, $cmd->stay->check_out, $cmd->stay->adults, $cmd->stay->children, $cmd->stay->accommodation_type_id, $price->nightly_rates());
        $total_amount_cents = $charge_quote->total_amount_cents();
        $tax_amount_cents = $charge_quote->tax_amount_cents();
        $fee_amount_cents = $charge_quote->fee_amount_cents();
        $guest = (new \AmeliaStay\Application\Booking\Service\AdminBookingGuestResolver($this->guests))->resolve($cmd);
        $utc = new DateTimeZone('UTC');
        $now = new DateTimeImmutable('now', $utc);
        $number = $this->number_gen->generate($cmd->stay->property_id, $now);
        $effective_plan_id = $use_override ? null : $cmd->stay->rate_plan_id;
        $item_plan_id = $use_override ? null : (int) $cmd->stay->rate_plan_id;
        $items = $this->build_items($nightly_lines, $cmd->stay->property_id, $item_plan_id);
        $stay = new StayDetails($cmd->stay->check_in, $cmd->stay->check_out, $cmd->stay->adults, $cmd->stay->children);
        $booking = Booking::create($number, $cmd->stay->property_id, $cmd->stay->accommodation_type_id, (int) $guest->get_id(), $effective_plan_id, $stay, $cmd->meta->source);
        $financials = new BookingFinancials($total_amount_cents, $tax_amount_cents, $fee_amount_cents, 0, $property_currency);
        $admin_note = \AmeliaStay\Application\Booking\Service\AdminBookingNotesFormatter::compose($this->workflow_ports, $cmd->meta->admin_notes);
        $booking->fill_financial($financials, $cmd->meta->special_requests, $items, $admin_note);
        $price->apply($booking);
        $this->policy_snapshot->apply($booking, $cmd->stay->property_id, $accommodation_subtotal, $currency_code);
        $booking->snapshots->charge = $charge_quote->charge_snapshot;
        if (null !== $cmd->stay->accommodation_id) {
            $booking->calendar->assign($cmd->stay->accommodation_id);
        }
        if ('tentative' === $cmd->initial_status) {
            $booking->mark_tentative($cmd->hold_expires_at);
        } else {
            $booking->confirm();
        }
        $this->assert_tax_financials_match_tax_result($booking, $charge_quote->result);
        $booking = $this->bookings->save($booking);
        $this->pricing_ports->accommodation_pricing->save_booked($price, $booking, $this->bookings);
        return $booking;
    }
    /**
     * Build flat nightly lines for a manual rate override.
     *
     * @param DateTimeImmutable $check_in  Inclusive arrival (date used).
     * @param DateTimeImmutable $check_out Exclusive departure.
     * @param int               $cents     Per-night amount.
     *
     * @return array<int, NightlyRateAmount>
     */
    private static function build_nightly_override_lines(DateTimeImmutable $check_in, DateTimeImmutable $check_out, int $cents): array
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
    /**
     * Convert nightly rate amounts into BookingItem value objects.
     *
     * @param array<int, \AmeliaStay\Domain\Availability\ValueObject\NightlyRateAmount> $nightly_lines Rate lines.
     * @param int                                                                       $property_id   Property scope.
     * @param int                                                                       $rate_plan_id  Rate plan FK.
     *
     * @return BookingItemCollection Per-night items.
     */
    private function build_items(array $nightly_lines, int $property_id, ?int $rate_plan_id): BookingItemCollection
    {
        $utc = new DateTimeZone('UTC');
        $items = array();
        foreach ($nightly_lines as $line) {
            $items[] = new BookingItem($property_id, 0, new DateTimeImmutable($line->date(), $utc), $line->amount_cents(), $rate_plan_id);
        }
        return new BookingItemCollection($items);
    }
    /**
     * Ensure persisted tax cents match the calculator output before save.
     *
     * @param Booking                 $booking Aggregate root.
     * @param ChargeCalculationResult $tax_res Tax calculation result.
     *
     * @throws RuntimeException When financials disagree with the tax engine.
     */
    private function assert_tax_financials_match_tax_result(Booking $booking, ChargeCalculationResult $tax_res): void
    {
        $expected = $tax_res->exclusive_taxes_total()->amount_cents();
        $actual = $booking->financials->get_tax_amount_cents();
        $expected_fee = $tax_res->fees_total()->amount_cents();
        $actual_fee = $booking->financials->get_fee_amount_cents();
        if ($expected !== $actual || $expected_fee !== $actual_fee) {
            $booking_id = null !== $booking->id ? (string) $booking->id : 'pending';
            $message = \sprintf('Booking charge invariant failed: booking_number=%s booking_id=%s property_id=%s accommodation_type_id=%s expected_tax_amount_cents=%s actual_tax_amount_cents=%s expected_fee_amount_cents=%s actual_fee_amount_cents=%s.', $this->workflow_ports->html->escape($booking->booking_number), $this->workflow_ports->html->escape((string) $booking_id), $this->workflow_ports->html->escape((string) $booking->property_id), $this->workflow_ports->html->escape((string) $booking->accommodation_type_id), $this->workflow_ports->html->escape((string) $expected), $this->workflow_ports->html->escape((string) $actual), $this->workflow_ports->html->escape((string) $expected_fee), $this->workflow_ports->html->escape((string) $actual_fee));
            $to_throw = new RuntimeException($message);
            throw $to_throw;
        }
    }
}
