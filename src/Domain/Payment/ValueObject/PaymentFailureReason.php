<?php

/**
 * Machine-readable reason a payment failed.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Payment\ValueObject;

defined( 'ABSPATH' ) || exit;

/**
 * Stored in the payment's note column, so no schema change is needed: online gateway
 * payments never carry a staff note while they are pending.
 */
final class PaymentFailureReason
{
    /**
     * The cleanup failed a pending online payment because its gateway was not registered,
     * so nobody could ask the gateway whether the guest paid.
     */
    public const GATEWAY_UNAVAILABLE = 'gateway_unavailable';
    /**
     * Reason of a stored payment row, or null when it has none.
     *
     * Only a failed row carries one: a late capture that later succeeds keeps the stored
     * value, but the payment was verified after all.
     *
     * @param string      $status Stored payment status.
     * @param string|null $note   Stored note.
     */
    public static function of(string $status, ?string $note): ?string
    {
        return \AmeliaStay\Domain\Payment\ValueObject\PaymentStatus::Failed()->value === $status && self::GATEWAY_UNAVAILABLE === $note ? self::GATEWAY_UNAVAILABLE : null;
    }
}
