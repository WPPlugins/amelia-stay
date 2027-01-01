<?php

/**
 * Shared booking attention membership, independent of UI date ranges.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Booking\Service;

defined( 'ABSPATH' ) || exit;

/** Evaluates Dashboard and Bookings attention using the same clock and conflicts. */
final class BookingAttentionRules
{
    /**
     * Classify an active calendar booking.
     *
     * @param array<string,mixed> $booking Booking projection.
     * @param string              $today Property-local date.
     * @param string              $now UTC SQL timestamp.
     * @param bool                $conflict Calendar conflict membership.
     * @return list<string> Any of unassigned, on_hold, calendar_conflict, transfer_overdue.
     */
    public static function issues(array $booking, string $today, string $now, bool $conflict): array
    {
        $status = (string) $booking['status'];
        if (!in_array($status, array('tentative', 'confirmed', 'checked_in', 'checked_out'), \true)) {
            return array();
        }
        if ('tentative' === $status && !empty($booking['hold_expires_at']) && $booking['hold_expires_at'] <= $now) {
            return array();
        }
        return array_keys(array_filter(array('unassigned' => null === $booking['accommodation_id'] && $booking['check_in'] === $today, 'on_hold' => 'tentative' === $status, 'calendar_conflict' => $conflict, 'transfer_overdue' => self::transfer_overdue($booking, $today))));
    }
    /**
     * An expected bank transfer is overdue from the day after its due date (AMST-160).
     *
     * The due day itself is not overdue, and a transfer without a due date never is.
     *
     * @param array<string,mixed> $booking Booking projection with the earliest due date of its pending transfers.
     * @param string              $today   Property-local date.
     */
    private static function transfer_overdue(array $booking, string $today): bool
    {
        $due_date = (string) ($booking['transfer_due_date'] ?? '');
        return '' !== $due_date && $due_date < $today;
    }
    /**
     * Map room overlaps and OOO conflicts to booking IDs.
     *
     * @param array<int,array<string,mixed>> $events Calendar conflict events.
     * @return int[]
     */
    public static function conflict_ids(array $events): array
    {
        $ids = array();
        $rooms = array();
        foreach ($events as $event) {
            if ('service_period' === $event['kind']) {
                $ids = array_merge($ids, $event['booking_conflicts'] ?? array());
            } elseif (null !== $event['accommodation_id']) {
                $rooms[$event['accommodation_id']][] = $event;
            }
        }
        foreach ($rooms as $bookings) {
            foreach ($bookings as $index => $booking) {
                foreach (array_slice($bookings, $index + 1) as $other) {
                    if ($booking['start_date'] < $other['end_date'] && $other['start_date'] < $booking['end_date']) {
                        $ids = array_merge($ids, self::pair_ids($booking, $other));
                    }
                }
            }
        }
        return array_values(array_unique($ids));
    }
    /**
     * External event ids must never become booking ids.
     *
     * @param array<string,mixed> $left First occupant.
     * @param array<string,mixed> $right Second occupant.
     * @return int[]
     */
    private static function pair_ids(array $left, array $right): array
    {
        $bookings = array_filter(array($left, $right), static fn(array $event): bool => 'booking' === $event['kind']);
        return array_map(static fn(array $event): int => (int) $event['id'], $bookings);
    }
}
