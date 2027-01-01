<?php

/**
 * Guest-facing text of the policy a booking was made under.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Booking\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Finance\DTO\BookingPolicySummary;
use AmeliaStay\Application\Finance\Service\BookingPolicySummaryService;
use AmeliaStay\Domain\Booking\Entity\Booking;
use AmeliaStay\Domain\Finance\Port\CancellationPolicySnapshotSerializerInterface;
use AmeliaStay\Domain\Finance\ValueObject\BookingPolicySnapshot;
use AmeliaStay\Domain\Shared\Port\PriceFormatProviderInterface;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
use DateTimeImmutable;
use DateTimeZone;
/**
 * Reads the policy frozen on the booking, never the live one, and prints its deadlines
 * as dates of that stay. A balance is mentioned only when the frozen deposit leaves one. The sentences are the ones the public catalog shows before
 * booking (AMST-290), so the email and the booking form agree.
 */
final class FrozenBookingPolicySummary
{
    /**
     * @var CancellationPolicySnapshotSerializerInterface
     * @readonly
     */
    private CancellationPolicySnapshotSerializerInterface $snapshots;
    /**
     * @var BookingPolicySummaryService
     * @readonly
     */
    private BookingPolicySummaryService $summaries;
    /**
     * @var BookingPolicySummaryBuilder
     * @readonly
     */
    private \AmeliaStay\Application\Booking\Service\BookingPolicySummaryBuilder $stay_terms;
    /**
     * @var PriceFormatProviderInterface
     * @readonly
     */
    private PriceFormatProviderInterface $price_format;
    /**
     * Constructor.
     *
     * @param CancellationPolicySnapshotSerializerInterface $snapshots    Frozen policy reader.
     * @param BookingPolicySummaryService                   $summaries    Policy text.
     * @param BookingPolicySummaryBuilder                   $stay_terms   Policy text with the amounts of the stay, as the booking form tells it.
     * @param PriceFormatProviderInterface                  $price_format Price format from Settings.
     */
    public function __construct(CancellationPolicySnapshotSerializerInterface $snapshots, BookingPolicySummaryService $summaries, \AmeliaStay\Application\Booking\Service\BookingPolicySummaryBuilder $stay_terms, PriceFormatProviderInterface $price_format)
    {
        $this->snapshots = $snapshots;
        $this->summaries = $summaries;
        $this->stay_terms = $stay_terms;
        $this->price_format = $price_format;
    }
    /**
     * Summary of the booking's frozen policy.
     *
     * Without a day it tells every cancellation period of the policy, as the confirmation
     * email does. With one it tells only the periods still open on that day, so a booking
     * made after its free cancellation deadline is not shown that deadline.
     *
     * @param Booking                $booking Booking with its policy snapshot.
     * @param DateTimeImmutable|null $today   Today in the property timezone; null for every period.
     *
     * @return BookingPolicySummary|null Null when the booking has no snapshot or it cannot be read.
     */
    public function for_booking(Booking $booking, ?DateTimeImmutable $today = null): ?BookingPolicySummary
    {
        $frozen = $this->frozen($booking);
        if (null === $frozen) {
            return null;
        }
        $check_in = $booking->stay->check_in;
        // The balance is never due before the booking day, read in the property timezone of the given day (AMST-38 D-2).
        $booked_on = $booking->timestamps->created_at->setTimezone(null === $today ? new DateTimeZone('UTC') : $today->getTimezone());
        return $this->summaries->for_snapshot($frozen, $check_in, null === $today ? null : self::days_left($today, $check_in), $booked_on);
    }
    /**
     * Cancellation terms still open on a day, in the sentences the booking form showed before
     * booking: with the dates of the stay and what cancelling costs after each deadline
     * (AMST-352), e.g. "Free cancellation until June 7, 2027. From June 8, 2027 cancelling costs €100.00."
     *
     * @param Booking           $booking Booking with its policy snapshot.
     * @param DateTimeImmutable $today   Today in the property timezone.
     *
     * @return string|null Null when the booking has no snapshot or it cannot be read.
     */
    public function cancellation_on(Booking $booking, DateTimeImmutable $today): ?string
    {
        $frozen = $this->frozen($booking);
        if (null === $frozen) {
            return null;
        }
        $check_in = $booking->stay->check_in;
        return $this->stay_terms->build($frozen, $check_in, self::days_left($today, $check_in), $this->price_format->price_format())['cancellation'];
    }
    /**
     * Policy and amounts frozen on the booking.
     *
     * @param Booking $booking Booking with its policy snapshot.
     *
     * @return BookingPolicySnapshot|null Null when the booking has no snapshot or it cannot be read.
     */
    private function frozen(Booking $booking): ?BookingPolicySnapshot
    {
        $snapshot = $booking->snapshots->cancellation_policy;
        if (null === $snapshot || '' === \trim($snapshot)) {
            return null;
        }
        try {
            return $this->snapshots->deserialize($snapshot, new EntityId($booking->property_id));
        } catch (\Throwable $e) {
            // An old or damaged snapshot must not stop an email; the caller falls back to the policy name.
            return null;
        }
    }
    /**
     * Whole calendar days from a day to arrival; 0 on or after the arrival day.
     *
     * Both are calendar dates: the day as the property sees it and the stored check-in date.
     *
     * @param DateTimeImmutable $today    Today in the property timezone.
     * @param DateTimeImmutable $check_in Stored check-in date.
     */
    private static function days_left(DateTimeImmutable $today, DateTimeImmutable $check_in): int
    {
        $utc = new DateTimeZone('UTC');
        $day = new DateTimeImmutable($today->format('Y-m-d'), $utc);
        $arrival = new DateTimeImmutable($check_in->format('Y-m-d'), $utc);
        return $arrival > $day ? (int) $day->diff($arrival)->days : 0;
    }
}
