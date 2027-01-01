<?php

/**
 * Discards the booking of an abandoned online checkout.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Booking\Port;

defined( 'ABSPATH' ) || exit;

/**
 * One implementation for the cleanup task and for gateways that learn of an abandoned order themselves (AMST-400, R13).
 */
interface AbandonedCheckoutDiscarderInterface
{
    /**
     * Soft-delete a still-pending booking without a captured payment under its row lock.
     * True only when committed; false (logged) on any DB error, a captured payment, or a booking
     * no longer pending. Never throws.
     *
     * @param int $booking_id Booking primary key.
     */
    public function discard(int $booking_id): bool;
}
