<?php

/**
 * Frozen booking policy wording shared by guest confirmations and emails.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Booking\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Booking\Entity\Booking;
use AmeliaStay\Application\Finance\DTO\BookingPolicySummary;
use DateTimeImmutable;
/** Keeps the email's name fallback when a snapshot cannot be read. */
final class BookingPolicyText
{
    /**
     * @var FrozenBookingPolicySummary
     * @readonly
     */
    private \AmeliaStay\Application\Booking\Service\FrozenBookingPolicySummary $policy_summary;
    /**
     * Constructor.
     *
     * @param FrozenBookingPolicySummary $policy_summary Frozen terms and dates.
     */
    public function __construct(\AmeliaStay\Application\Booking\Service\FrozenBookingPolicySummary $policy_summary)
    {
        $this->policy_summary = $policy_summary;
    }
    /**
     * Read the frozen parts as they stand on a day, or null for an unreadable snapshot.
     *
     * The cancellation part tells only the periods still open on that day, like the booking
     * form before booking; {@see self::text()} tells the same periods when given the same day.
     *
     * @param Booking           $booking Booking with frozen policy.
     * @param DateTimeImmutable $today   Today in the property timezone.
     */
    public function summary_on(Booking $booking, DateTimeImmutable $today): ?BookingPolicySummary
    {
        return $this->policy_summary->for_booking($booking, $today);
    }
    /**
     * Cancellation terms still open on a day, with what cancelling costs, as the booking form
     * told them before booking; null for an unreadable snapshot.
     *
     * @param Booking           $booking Booking with frozen policy.
     * @param DateTimeImmutable $today   Today in the property timezone.
     */
    public function cancellation_on(Booking $booking, DateTimeImmutable $today): ?string
    {
        return $this->policy_summary->cancellation_on($booking, $today);
    }
    /**
     * Name and terms of the policy the booking was made under.
     *
     * The terms are the text the booking form shows for the rate plan, with the deadlines
     * as dates of this stay. Given a day, periods that already ended on it are left out, so
     * an email and the confirmation step tell the same terms (AMST-38 D-1). A snapshot that
     * cannot be read gives the policy name only.
     *
     * @param Booking                $booking Booking with its frozen policy.
     * @param DateTimeImmutable|null $today   Today in the property timezone; null keeps every period.
     */
    public function text(Booking $booking, ?DateTimeImmutable $today = null): string
    {
        $summary = $this->policy_summary->for_booking($booking, $today);
        return null === $summary ? $booking->snapshots->policy_name() : $summary->named_line;
    }
}
