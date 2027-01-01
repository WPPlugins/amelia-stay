<?php

/**
 * Transactional persistence of public confirm attempts.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Booking\Repository;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Booking\ValueObject\ConfirmClaim;
use AmeliaStay\Domain\Booking\ValueObject\ConfirmKeyRecord;
use AmeliaStay\Domain\Booking\ValueObject\IdempotencyKey;
use DateTimeImmutable;
/** Claims are inserted and bound inside the booking creation transaction. */
interface ConfirmKeyRepositoryInterface
{
    /**
     * Plain read outside the creation transaction.
     *
     * @param IdempotencyKey $key Attempt identity.
     */
    public function find(IdempotencyKey $key): ?ConfirmKeyRecord;
    /**
     * Insert under the unique key; false only for a duplicate.
     *
     * @param ConfirmClaim $claim Attempt to own.
     * @throws \RuntimeException On any other persistence failure.
     */
    public function claim(ConfirmClaim $claim): bool;
    /**
     * Bind the booking before committing the claim.
     *
     * @param ConfirmClaim $claim      Owned claim.
     * @param int          $booking_id Created booking.
     * @throws \RuntimeException Unless exactly one row changed.
     */
    public function bind(ConfirmClaim $claim, int $booking_id): void;
    /**
     * Store the owner's first answer once, after commit.
     *
     * @param ConfirmClaim        $claim  Owned claim.
     * @param int                 $status HTTP status.
     * @param array<string,mixed> $body   Whole JSON envelope.
     * @param DateTimeImmutable   $now    Completion instant.
     * @return bool Whether the owned in-progress row changed.
     */
    public function complete(ConfirmClaim $claim, int $status, array $body, DateTimeImmutable $now): bool;
    /**
     * Purge keys past their retention deadline.
     *
     * @param DateTimeImmutable $now Current instant.
     * @return int Rows deleted.
     */
    public function delete_expired(DateTimeImmutable $now): int;
}
