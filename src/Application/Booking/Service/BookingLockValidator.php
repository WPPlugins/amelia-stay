<?php

/**
 * Booking lock validator.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Booking\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Booking\Command\BookingRequest;
use AmeliaStay\Domain\Booking\Repository\BookingLockRepositoryInterface;
use AmeliaStay\Domain\Booking\ValueObject\CheckoutSessionToken;
use AmeliaStay\Domain\Exception\BookingException;
use DateTimeImmutable;
use DateTimeZone;
/**
 * Validates the booking hold and binds the request to its quoted plan and price.
 */
final class BookingLockValidator
{
    /**
     * Validate the locked session hold and bind an omitted plan and accepted total to the quoted ones.
     *
     * @param BookingLockRepositoryInterface $locks   Booking lock repository.
     * @param BookingRequest                 $request Booking request.
     *
     * @throws BookingException When lock is missing, expired, or mismatched.
     */
    public static function validate(BookingLockRepositoryInterface $locks, BookingRequest $request): void
    {
        $lock = $locks->find_by_session_token_for_update($request->session_token);
        if (null === $lock) {
            throw new BookingException(\esc_html__('Booking lock not found or already consumed.', 'amelia-stay'), 'ameliastay_booking_lock_expired', 409);
        }
        $utc = new DateTimeZone('UTC');
        $now = new DateTimeImmutable('now', $utc);
        try {
            $exp = new DateTimeImmutable((string) $lock['expires_at'], $utc);
        } catch (\Throwable $exception) {
            throw new BookingException(\esc_html__('Booking lock has expired. Please start over.', 'amelia-stay'), 'ameliastay_booking_lock_expired', 409);
        }
        if ($now > $exp) {
            throw new BookingException(\esc_html__('Booking lock has expired. Please start over.', 'amelia-stay'), 'ameliastay_booking_lock_expired', 409);
        }
        $lock_property = (int) ($lock['property_id'] ?? 0);
        $lock_accommodation_type = (int) ($lock['accommodation_type_id'] ?? 0);
        $lock_check_in = (string) ($lock['check_in'] ?? '');
        $lock_check_out = (string) ($lock['check_out'] ?? '');
        if ($lock_property !== $request->property_id || $lock_accommodation_type !== $request->accommodation_type_id || $lock_check_in !== $request->check_in->format('Y-m-d') || $lock_check_out !== $request->check_out->format('Y-m-d')) {
            throw new BookingException(\esc_html__('Booking lock does not match the requested stay.', 'amelia-stay'), 'ameliastay_booking_lock_mismatch', 409);
        }
        self::bind_rate_plan($request, (int) ($lock['rate_plan_id'] ?? 0));
        self::bind_accepted_total($request);
    }
    /**
     * Bind an omitted accepted total to the total quoted with the hold.
     *
     * A hold of a release before 1.3.1 did not record what the guest saw, so it cannot stand for the
     * guest's consent: the form is told that the hold ended and quotes the stay again, which shows
     * the current price. Forms of those releases handle this answer too.
     *
     * @param BookingRequest $request Request whose omitted accepted total is bound in place.
     * @throws BookingException When no accepted total is known.
     */
    private static function bind_accepted_total(BookingRequest $request): void
    {
        $request->price_terms->accepted_total_cents ??= CheckoutSessionToken::quoted_total_cents($request->session_token);
        if (null === $request->price_terms->accepted_total_cents) {
            throw new BookingException(\esc_html__('Booking lock has expired. Please start over.', 'amelia-stay'), 'ameliastay_booking_lock_expired', 409);
        }
    }
    /**
     * Keep confirmation on the quoted plan, including compatibility with legacy holds.
     *
     * @param BookingRequest $request Request whose omitted plan is bound in place.
     * @param int            $held_plan Quoted plan, or zero for a legacy hold.
     * @throws BookingException When the legacy hold needs a new quote or the plans differ.
     */
    private static function bind_rate_plan(BookingRequest $request, int $held_plan): void
    {
        if ($request->rate_plan_id < 1) {
            if ($held_plan < 1) {
                throw new BookingException(\esc_html__('Booking lock has expired. Please start over.', 'amelia-stay'), 'ameliastay_booking_lock_expired', 409);
            }
            $request->rate_plan_id = $held_plan;
            return;
        }
        if ($held_plan > 0 && $request->rate_plan_id !== $held_plan) {
            throw new BookingException(\esc_html__('Booking lock does not match the requested stay.', 'amelia-stay'), 'ameliastay_booking_lock_mismatch', 409);
        }
    }
}
