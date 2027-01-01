<?php

/**
 * First step of the two checkout transactions that touch a session's hold.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Booking\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Booking\Command\BookingRequest;
use AmeliaStay\Domain\Availability\Service\StayUnitAvailabilityInterface;
use AmeliaStay\Domain\Booking\Repository\BookingLockRepositoryInterface;
use AmeliaStay\Domain\Exception\BookingException;
use AmeliaStay\Domain\Booking\Entity\Booking;
use AmeliaStay\Domain\Booking\Repository\ConfirmKeyRepositoryInterface;
use AmeliaStay\Domain\Booking\Repository\BookingConfirmationTokenRepositoryInterface;
use AmeliaStay\Domain\Booking\Service\ConfirmKeyErrors;
use AmeliaStay\Domain\Booking\ValueObject\BookingConfirmationToken;
use AmeliaStay\Domain\Booking\ValueObject\ConfirmClaim;
/**
 * Locks the accommodation type and then deals with the hold the session already has: `initiate`
 * releases its session hold to take a new one (and the payment hold of a booking the guest
 * abandons by name), `confirm` checks it and lets the booking take its place.
 *
 * In both, type locks are the first statements of the transaction, before anything is read.
 * A replacement locks the previous and requested types in property/type order, so a confirm
 * on the previous type cannot replace its session hold while this transaction releases it.
 * Whatever is counted afterwards then includes every booking committed while the request
 * waited for the lock, and two checkouts of one type never hold rows the other needs.
 */
final class CheckoutSessionHold
{
    /**
     * @var BookingLockRepositoryInterface
     */
    private BookingLockRepositoryInterface $locks;
    /**
     * @var StayUnitAvailabilityInterface
     */
    private StayUnitAvailabilityInterface $units;
    /**
     * @var ConfirmKeyRepositoryInterface
     */
    private ConfirmKeyRepositoryInterface $confirm_keys;
    /**
     * @var BookingConfirmationTokenRepositoryInterface
     */
    private BookingConfirmationTokenRepositoryInterface $confirmation_tokens;
    /**
     * Constructor.
     *
     * @param BookingLockRepositoryInterface              $locks Hold storage.
     * @param StayUnitAvailabilityInterface               $units Lock of the accommodation type.
     * @param ConfirmKeyRepositoryInterface               $confirm_keys Public confirm attempts.
     * @param BookingConfirmationTokenRepositoryInterface $confirmation_tokens Confirmation hashes.
     */
    public function __construct(BookingLockRepositoryInterface $locks, StayUnitAvailabilityInterface $units, ConfirmKeyRepositoryInterface $confirm_keys, BookingConfirmationTokenRepositoryInterface $confirmation_tokens)
    {
        $this->locks = $locks;
        $this->units = $units;
        $this->confirm_keys = $confirm_keys;
        $this->confirmation_tokens = $confirmation_tokens;
    }
    /**
     * For `initiate`: lock both accommodation types and release the session's previous hold.
     *
     * The previous session hold is released so that it does not count against its own session;
     * a rollback puts it back. A payment hold opened from the same token is released only when
     * the request names its booking by the confirmation token: the page that shows that booking
     * is giving it up. A duplicated tab shares the session token but not the booking, and must
     * not put the unit of a booking that is being paid back on sale (V-01).
     *
     * The candidate was read before the transaction; the row is read again only after both type
     * locks, so a payment hold committed while waiting is seen too.
     *
     * @param int                           $property_id           Property of the requested stay.
     * @param int                           $accommodation_type_id Accommodation type of the requested stay.
     * @param string                        $previous_token        Token from an earlier initiate, or an empty string.
     * @param array<string,mixed>|null      $previous_hold         Candidate read before the transaction.
     * @param BookingConfirmationToken|null $abandoned_booking     Confirmation token of the pending booking the guest gives up.
     * @return bool False when the current hold belongs to an unlocked type; the caller must roll back and retry.
     */
    public function replace(int $property_id, int $accommodation_type_id, string $previous_token, ?array $previous_hold, ?BookingConfirmationToken $abandoned_booking = null): bool
    {
        $types = $this->lock_types($property_id, $accommodation_type_id, $previous_hold);
        if ('' === $previous_token) {
            return \true;
        }
        $current = $this->locks->find_by_session_token($previous_token);
        if (null === $current) {
            return \true;
        }
        if (!\in_array($this->type_of($current), $types, \true)) {
            return \false;
        }
        $this->locks->delete_by_session_token($previous_token);
        $this->release_abandoned_booking($previous_token, $abandoned_booking);
        return \true;
    }
    /**
     * Release the payment hold of the booking the guest names, when it was opened from the token.
     *
     * Read after the type locks, like every other read of the transaction. A confirmation token
     * of another booking, or of no booking, releases nothing.
     *
     * @param string                        $previous_token    Token the payment hold carries.
     * @param BookingConfirmationToken|null $abandoned_booking Confirmation token of that booking.
     */
    private function release_abandoned_booking(string $previous_token, ?BookingConfirmationToken $abandoned_booking): void
    {
        if (null === $abandoned_booking) {
            return;
        }
        $booking_id = $this->confirmation_tokens->find_booking_id($abandoned_booking->hash());
        if (null !== $booking_id) {
            $this->locks->delete_payment_hold($previous_token, $booking_id);
        }
    }
    /**
     * Lock each distinct type in the same order, including when two sessions swap types.
     *
     * @param int                      $property_id           Requested property.
     * @param int                      $accommodation_type_id Requested type.
     * @param array<string,mixed>|null $previous_hold         Previous hold read before the transaction.
     * @return array<int,array{int,int}> Locked property/type pairs.
     */
    private function lock_types(int $property_id, int $accommodation_type_id, ?array $previous_hold): array
    {
        $types = array(array($property_id, $accommodation_type_id));
        if (null !== $previous_hold && $this->type_of($previous_hold) !== $types[0]) {
            $types[] = $this->type_of($previous_hold);
        }
        \sort($types);
        foreach ($types as [$property, $type]) {
            $this->units->lock($property, $type);
        }
        return $types;
    }
    /**
     * Inventory identity of a session or payment hold.
     *
     * @param array<string,mixed> $hold Persisted hold.
     * @return array{int,int} Property and accommodation type.
     */
    private function type_of(array $hold): array
    {
        return array((int) $hold['property_id'], (int) $hold['accommodation_type_id']);
    }
    /**
     * For `confirm`: lock the accommodation type, check the session's hold and release it.
     *
     * The hold is released before availability is checked because the booking takes its place:
     * it must not count against its own session. Holds of other sessions still count, and a
     * rollback puts this one back.
     *
     * @param BookingRequest    $request Checkout being confirmed.
     * @param ConfirmClaim|null $claim Public attempt, when supplied.
     *
     * @throws BookingException When the hold is missing, expired or for another stay.
     */
    public function consume(BookingRequest $request, ?ConfirmClaim $claim = null): void
    {
        $this->units->lock($request->property_id, $request->accommodation_type_id);
        if (null !== $claim && !$this->confirm_keys->claim($claim)) {
            $exception = ConfirmKeyErrors::in_progress();
            throw $exception;
        }
        \AmeliaStay\Application\Booking\Service\BookingLockValidator::validate($this->locks, $request);
        $this->locks->delete_by_session_token($request->session_token);
    }
    /**
     * Bind the created booking before committing the attempt.
     *
     * @param ConfirmClaim|null $claim   Public attempt; null for admin creation.
     * @param Booking           $booking Created booking.
     */
    public function bind(?ConfirmClaim $claim, Booking $booking): void
    {
        if (null !== $claim) {
            $this->confirm_keys->bind($claim, (int) $booking->id);
            if (null !== $claim->confirmation_token) {
                $this->confirmation_tokens->assign((int) $booking->id, $claim->confirmation_token->hash());
            }
        }
    }
}
