<?php

/**
 * Composes internal admin notes for manual bookings.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Booking\Service;

defined( 'ABSPATH' ) || exit;

/**
 * Prepares the staff note of a new booking without touching persistence.
 *
 * How the guest pays is recorded in the payment ledger, never in the note.
 */
final class AdminBookingNotesFormatter
{
    /**
     * Trimmed, escaped staff note; null when empty.
     *
     * @param BookingWorkflowPorts $ports       HTML escaping and workflow ports.
     * @param string|null          $admin_notes Staff notes.
     */
    public static function compose(\AmeliaStay\Application\Booking\Service\BookingWorkflowPorts $ports, ?string $admin_notes): ?string
    {
        if (null === $admin_notes || '' === \trim($admin_notes)) {
            return null;
        }
        return $ports->html->escape(\trim($admin_notes));
    }
}
