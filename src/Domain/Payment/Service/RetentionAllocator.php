<?php

/**
 * Spreads a retained amount across refundable payments, newest first.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Payment\Service;

defined( 'ABSPATH' ) || exit;

/**
 * The first payment keeps as much of the retained amount as its refundable balance allows,
 * the next one keeps the remainder, and so on. Whatever a payment does not keep is refunded.
 *
 * The order is the caller's (gateway payments come newest first). Allocation is not proportional.
 */
final class RetentionAllocator
{
    /**
     * Retained amount per payment, in the order of the balances.
     *
     * @param int[] $refundable_balances Refundable balance of each payment (minor units).
     * @param int   $retained_cents      Total amount to keep.
     *
     * @return list<int>
     */
    public static function retained_per_payment(array $refundable_balances, int $retained_cents): array
    {
        $remaining = \max(0, $retained_cents);
        $retained = array();
        foreach ($refundable_balances as $balance) {
            $kept = \min($remaining, \max(0, $balance));
            $retained[] = $kept;
            $remaining -= $kept;
        }
        return $retained;
    }
    /**
     * Total refunded across the payments after keeping the retained amount.
     *
     * @param int[] $refundable_balances Refundable balance of each payment (minor units).
     * @param int   $retained_cents      Total amount to keep.
     */
    public static function refund_total(array $refundable_balances, int $retained_cents): int
    {
        $balances = \array_values($refundable_balances);
        $kept = self::retained_per_payment($balances, $retained_cents);
        $refund = 0;
        foreach ($balances as $index => $balance) {
            $refund += \max(0, $balance) - $kept[$index];
        }
        return $refund;
    }
}
