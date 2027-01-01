<?php

/**
 * Rules for deciding an existing public confirmation key.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Booking\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Booking\ValueObject\ConfirmKeyDecision;
use AmeliaStay\Domain\Booking\ValueObject\ConfirmKeyRecord;
use AmeliaStay\Domain\Booking\ValueObject\RequestFingerprint;
use DateTimeImmutable;
/** R4: expiry, payload identity, lease, then stored answer eligibility. */
final class ConfirmKeyPolicy
{
    /** Time after which an unanswered attempt requires a restart. */
    public const IN_PROGRESS_LEASE_SECONDS = 300;
    /**
     * Decide without reading inventory or extending a hold.
     *
     * @param ConfirmKeyRecord|null $row            Stored attempt.
     * @param RequestFingerprint    $fingerprint    Current sanitized payload.
     * @param string|null           $booking_status Null for a missing or soft-deleted booking.
     * @param DateTimeImmutable     $now            Current instant.
     */
    public function decide(?ConfirmKeyRecord $row, RequestFingerprint $fingerprint, ?string $booking_status, DateTimeImmutable $now): ConfirmKeyDecision
    {
        if (null === $row) {
            return ConfirmKeyDecision::Run();
        }
        if ($now >= $row->expires_at) {
            return ConfirmKeyDecision::Expired();
        }
        if (!$row->request_hash->equals($fingerprint)) {
            return ConfirmKeyDecision::Reused();
        }
        if (!$row->has_answer()) {
            return $now->getTimestamp() - $row->created_at->getTimestamp() >= self::IN_PROGRESS_LEASE_SECONDS ? ConfirmKeyDecision::Incomplete() : ConfirmKeyDecision::InProgress();
        }
        if ($row->answered_success() && (null === $booking_status || 'cancelled' === $booking_status)) {
            return ConfirmKeyDecision::Expired();
        }
        return ConfirmKeyDecision::Replay();
    }
}
