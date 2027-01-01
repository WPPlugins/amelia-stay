<?php

/**
 * Shared serializer for booking abilities.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Abilities\Booking\Support;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Booking\DTO\BookingLosDiscountFields;
use AmeliaStay\Application\Booking\DTO\BookingSettlement;
use AmeliaStay\Application\Booking\DTO\SettlementExpectation;
use AmeliaStay\Application\Booking\Service\CalendarBookingDetailsService;
use AmeliaStay\Domain\Booking\Entity\Booking;
use AmeliaStay\Domain\Booking\Repository\BookingRepositoryInterface;
use AmeliaStay\Domain\Exception\BookingException;
use AmeliaStay\Infrastructure\WP\Abilities\Support\AbilityErrorMapper;
use AmeliaStay\Infrastructure\WP\Abilities\Support\MoneyOutputFormatter;
use WP_Error;
/**
 * Formats `Booking` aggregates and `BookingSettlement` DTOs consistently across booking abilities.
 */
final class BookingAbilitySerializer
{
    /**
     * Load a booking by `booking_id` or `booking_number` and enforce property scope when provided.
     *
     * @param BookingRepositoryInterface $bookings       Booking repository.
     * @param int|null                   $booking_id     Optional booking ID.
     * @param string|null                $booking_number Optional booking number (`AS-YYYYMMDD-NNN`).
     * @param int|null                   $property_id    Optional property scope check.
     *
     * @throws BookingException When neither identifier is supplied, booking is missing, or property mismatches.
     */
    public static function load_scoped_booking(BookingRepositoryInterface $bookings, ?int $booking_id, ?string $booking_number = null, ?int $property_id = null): Booking
    {
        $booking = null;
        if (null !== $booking_id) {
            $booking = $bookings->find_by_id($booking_id);
        } elseif (null !== $booking_number && '' !== $booking_number) {
            $booking = $bookings->find_by_booking_number(\strtoupper($booking_number));
        }
        if (null === $booking) {
            throw new BookingException('Booking not found.', 'ameliastay_booking_not_found', 404);
        }
        if (null !== $property_id && $booking->property_id !== $property_id) {
            throw new BookingException('The requested resource does not belong to the specified property.', 'ameliastay_cross_property_access', 403);
        }
        return $booking;
    }
    /**
     * Serialize a booking aggregate with dual-money totals and optional drawer details.
     *
     * @param Booking                            $booking Booking aggregate.
     * @param CalendarBookingDetailsService|null $details Optional drawer details service.
     *
     * @return array<string, mixed>
     */
    public static function booking_detail(Booking $booking, ?CalendarBookingDetailsService $details = null): array
    {
        $currency = $booking->financials->get_currency();
        $nights = (int) $booking->stay->check_in->diff($booking->stay->check_out)->days;
        $payload = array('id' => $booking->id, 'booking_number' => $booking->booking_number, 'property_id' => $booking->property_id, 'accommodation_type_id' => $booking->accommodation_type_id, 'accommodation_id' => $booking->calendar->accommodation_id, 'guest_id' => $booking->guest_id, 'rate_plan_id' => $booking->rate_plan_id, 'status' => $booking->status->value(), 'source' => $booking->source->value(), 'check_in' => $booking->stay->check_in->format('Y-m-d'), 'check_out' => $booking->stay->check_out->format('Y-m-d'), 'nights' => $nights, 'adults' => $booking->stay->adults, 'children' => $booking->stay->children, 'currency' => $currency, 'total' => MoneyOutputFormatter::format($booking->financials->get_total_amount_cents(), $currency), 'tax' => MoneyOutputFormatter::format($booking->financials->get_tax_amount_cents(), $currency), 'extras' => MoneyOutputFormatter::format($booking->financials->get_extras_amount_cents(), $currency), 'fee' => MoneyOutputFormatter::format($booking->financials->get_fee_amount_cents(), $currency), 'deposit' => MoneyOutputFormatter::format($booking->financials->get_deposit_amount_cents(), $currency), 'special_requests' => $booking->notes->special_requests(), 'admin_notes' => $booking->notes->admin_notes());
        if (null !== $details && null !== $booking->id) {
            $drawer = $details->for_booking($booking);
            $payload['guest'] = $drawer['guest'] ?? null;
            $payload['property_name'] = $drawer['property_name'] ?? null;
            $payload['payment_summary'] = $drawer['payment_summary'] ?? null;
            $payload['available_actions'] = $drawer['available_actions'] ?? array();
            $payload['conflicts'] = $drawer['conflicts'] ?? null;
        }
        return array_merge($payload, BookingLosDiscountFields::from_booking($booking));
    }
    /**
     * Format a settlement DTO with human-readable currency representations alongside minor units.
     *
     * @param BookingSettlement $settlement Settlement result.
     * @param string            $currency   ISO 4217 currency code.
     *
     * @return array<string, mixed>
     */
    public static function settlement_detail(BookingSettlement $settlement, string $currency): array
    {
        $raw = $settlement->to_array();
        return array('reason' => $settlement->reason, 'days_before_checkin' => $settlement->days_before_checkin, 'currency' => $currency, 'penalty' => MoneyOutputFormatter::format((int) ($raw['penalty_amount_cents'] ?? 0), $currency), 'refund' => MoneyOutputFormatter::format((int) ($raw['refund_amount_cents'] ?? 0), $currency), 'amount_due' => MoneyOutputFormatter::format((int) ($raw['amount_due_cents'] ?? 0), $currency), 'retained' => MoneyOutputFormatter::format((int) ($raw['retained_amount_cents'] ?? 0), $currency), 'refund_split' => $raw['refund_split'] ?? null, 'settlement_raw_cents' => array('penalty_amount_cents' => (int) ($raw['penalty_amount_cents'] ?? 0), 'refund_amount_cents' => (int) ($raw['refund_amount_cents'] ?? 0), 'amount_due_cents' => (int) ($raw['amount_due_cents'] ?? 0), 'retained_amount_cents' => (int) ($raw['retained_amount_cents'] ?? 0)));
    }
    /**
     * Parse optional `expected_*_cents` settlement guard fields from normalized input.
     *
     * @param array<string, mixed> $input Normalized input.
     * @return \AmeliaStay\Application\Booking\DTO\SettlementExpectation|null|\WP_Error
     */
    public static function parse_settlement_expectation(array $input)
    {
        $keys = array('expected_penalty_cents', 'expected_refund_cents', 'expected_amount_due_cents');
        $present = 0;
        foreach ($keys as $key) {
            if (isset($input[$key])) {
                ++$present;
            }
        }
        if (0 === $present) {
            return null;
        }
        if (3 !== $present) {
            return AbilityErrorMapper::invalid_field('expected_penalty_cents', \__('Provide all three expected_penalty_cents, expected_refund_cents, and expected_amount_due_cents together, or omit all three.', 'amelia-stay'));
        }
        return new SettlementExpectation(\max(0, (int) $input['expected_penalty_cents']), \max(0, (int) $input['expected_refund_cents']), \max(0, (int) $input['expected_amount_due_cents']));
    }
}
