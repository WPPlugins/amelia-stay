<?php

/**
 * Creates a booking lock and returns a session token + price summary.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Application\Booking\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Booking\DTO\BookingInitiationRequest;
use AmeliaStay\Application\Booking\DTO\PreviousCheckout;
use AmeliaStay\Domain\Availability\Service\AvailabilityEngineInterface;
use AmeliaStay\Domain\Availability\ValueObject\AvailabilityQuery;
use AmeliaStay\Domain\Booking\Repository\BookingLockRepositoryInterface;
use AmeliaStay\Domain\Booking\ValueObject\CheckoutSessionToken;
use AmeliaStay\Domain\Exception\BookingException;
use AmeliaStay\Domain\Shared\Port\TransactionManagerInterface;
use DateInterval;
use DateTimeImmutable;
use DateTimeZone;
/**
 * Step 1 of the public booking flow: check availability under the inventory lock, then insert a
 * temporary lock row with a session token. A session that already holds a stay passes
 * its token, and the new hold replaces the old one. The payment hold of a pending booking
 * opened from that token is released only when the request names the booking.
 */
class BookingInitiationService
{
    /**
     * @var AvailabilityEngineInterface
     */
    private AvailabilityEngineInterface $availability;
    /**
     * @var BookingLockRepositoryInterface
     */
    private BookingLockRepositoryInterface $locks;
    /**
     * @var StayQuoteService
     */
    private \AmeliaStay\Application\Booking\Service\StayQuoteService $quotes;
    /**
     * @var TransactionManagerInterface
     */
    private TransactionManagerInterface $transactions;
    /**
     * @var CheckoutSessionHold
     */
    private \AmeliaStay\Application\Booking\Service\CheckoutSessionHold $session_hold;
    /**
     * @var PublicRatePlanPicker
     */
    private \AmeliaStay\Application\Booking\Service\PublicRatePlanPicker $rate_plans;
    /**
     * How long a lock remains valid (minutes).
     *
     * @var int
     */
    private const LOCK_TTL_MINUTES = 15;
    /**
     * Constructor.
     *
     * @param AvailabilityEngineInterface    $availability Availability engine.
     * @param BookingLockRepositoryInterface $locks        Lock persistence.
     * @param StayQuoteService               $quotes       Stay pricing shared with the search results.
     * @param TransactionManagerInterface    $transactions DB transactions.
     * @param CheckoutSessionHold            $session_hold Locks the accommodation type and releases the session's previous hold.
     * @param PublicRatePlanPicker           $rate_plans   Public plan selection.
     */
    public function __construct(AvailabilityEngineInterface $availability, BookingLockRepositoryInterface $locks, \AmeliaStay\Application\Booking\Service\StayQuoteService $quotes, TransactionManagerInterface $transactions, \AmeliaStay\Application\Booking\Service\CheckoutSessionHold $session_hold, \AmeliaStay\Application\Booking\Service\PublicRatePlanPicker $rate_plans)
    {
        $this->availability = $availability;
        $this->locks = $locks;
        $this->quotes = $quotes;
        $this->transactions = $transactions;
        $this->session_hold = $session_hold;
        $this->rate_plans = $rate_plans;
    }
    /**
     * Validate availability and create a temporary lock.
     *
     * The requested and previous accommodation types are locked first, so the availability check and the new hold are
     * one step: another checkout of the type waits until this one has committed or rolled back,
     * and what is counted here includes everything committed before the lock was granted.
     *
     * The session hold this session already has is then released, so it does not count against
     * its own session, together with the payment hold of the booking the request abandons by
     * name. The new hold is created in the same transaction: when the stay is unavailable or the
     * quote fails, the rollback leaves the previous holds in place.
     *
     * @param BookingInitiationRequest $request Request.
     *
     * @return array<string, mixed>
     *
     * @throws BookingException When the previous hold changes scope again after one retry.
     * @throws \Throwable Every other failure is rethrown after the rollback.
     */
    public function initiate(BookingInitiationRequest $request): array
    {
        $previous = $request->previous_checkout ?? new PreviousCheckout('');
        $previous_token = $previous->session_token;
        for ($attempt = 0; $attempt < 2; ++$attempt) {
            // Read before the transaction: only the type identity is used to choose its first locks.
            $previous_hold = '' === $previous_token ? null : $this->locks->find_by_session_token($previous_token);
            $this->transactions->begin();
            try {
                if ($this->session_hold->replace($request->property_id, $request->accommodation_type_id, $previous_token, $previous_hold, $previous->abandoned_booking)) {
                    $response = $this->hold_and_quote($request);
                    $this->transactions->commit();
                    return $response;
                }
                // A hold appeared in another type: release the locks and discover its scope again.
                $this->transactions->rollback();
            } catch (\Throwable $exception) {
                $this->transactions->rollback();
                throw $exception;
            }
        }
        throw new BookingException('The requested stay is not available.', 'ameliastay_booking_unavailable', 409);
    }
    /**
     * Check availability, quote the stay and insert the hold.
     *
     * @param BookingInitiationRequest $request Request.
     *
     * @return array<string, mixed>
     *
     * @throws BookingException When the stay is not available.
     */
    private function hold_and_quote(BookingInitiationRequest $request): array
    {
        if ($request->rate_plan_id < 1) {
            $picked = $this->rate_plans->pick_or_fail(new AvailabilityQuery($request->property_id, $request->accommodation_type_id, 0, $request->check_in, $request->check_out, $request->adults, $request->children));
            $request = clone $request;
            $request->rate_plan_id = $picked;
        }
        $query = new AvailabilityQuery($request->property_id, $request->accommodation_type_id, $request->rate_plan_id, $request->check_in, $request->check_out, $request->adults, $request->children);
        $result = $this->availability->check_single($query);
        if (!$result->is_available()) {
            throw new BookingException('The requested stay is not available.', 'ameliastay_booking_unavailable', 409, array('reason' => \esc_html((string) $result->unavailable_reason()), 'held' => (bool) $result->held_only()));
        }
        $utc = new DateTimeZone('UTC');
        $now = new DateTimeImmutable('now', $utc);
        $expires_at = $now->add(new DateInterval('PT' . self::LOCK_TTL_MINUTES . 'M'));
        $quote = $this->quotes->quote($request, $result, $this->quotes->context($request->property_id, $request->quote_options->currency));
        $quote_fields = $quote->to_quote_fields();
        $session_token = CheckoutSessionToken::issue(\wp_generate_password(48, \false), (int) $quote_fields['total_amount_cents']);
        $this->locks->create_lock($request->property_id, $request->accommodation_type_id, $request->check_in, $request->check_out, $session_token, $expires_at, null, $request->rate_plan_id);
        return \array_merge(array('rate_plan_id' => $request->rate_plan_id, 'session_token' => $session_token, 'currency' => $quote->currency, 'expires_at' => $expires_at->format('Y-m-d\TH:i:s\Z')), $quote_fields);
    }
}
