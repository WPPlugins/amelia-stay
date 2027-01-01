<?php

/**
 * Property-local balance due date rule.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Finance\Service;

defined( 'ABSPATH' ) || exit;

use DateTimeImmutable;
/**
 * One date rule for public quotes and persisted booking summaries.
 *
 * The balance is due the policy offset before arrival, but never before the day the stay
 * is booked: a stay booked inside the offset owes the balance on its booking day (AMST-38
 * D-2). Only the date moves; the amounts stay as they are. Both days are property-local
 * calendar dates, compared as Y-m-d like the bank transfer deadline (AMST-160).
 */
final class BalanceDueDateCalculator
{
    /**
     * Subtract the policy offset only when a remaining balance and offset exist, and keep the
     * date on or after the booking day.
     *
     * @param DateTimeImmutable $check_in    Property-local arrival date.
     * @param int|null          $days_before Configured policy offset; null when the balance is paid at the property.
     * @param int               $balance_due Remaining amount in cents.
     * @param DateTimeImmutable $booked_on   Day the stay is booked, in the property timezone: today for a quote, the creation day for a stored booking.
     *
     * @return string|null Y-m-d; null when nothing is left to pay or no offset is set.
     */
    public static function calculate(DateTimeImmutable $check_in, ?int $days_before, int $balance_due, DateTimeImmutable $booked_on): ?string
    {
        if (0 === $balance_due || null === $days_before) {
            return null;
        }
        return \max($check_in->modify(\sprintf('-%d days', $days_before))->format('Y-m-d'), $booked_on->format('Y-m-d'));
    }
}
