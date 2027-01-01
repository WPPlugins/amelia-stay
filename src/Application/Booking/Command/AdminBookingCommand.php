<?php

/**
 * Admin manual booking creation payload.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Booking\Command;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Guest\Entity\GuestData;
use DateTimeImmutable;
/**
 * Parameter object for staff-created bookings (no session lock).
 */
final class AdminBookingCommand
{
    /**
     * @var AdminBookingStaySection
     */
    public \AmeliaStay\Application\Booking\Command\AdminBookingStaySection $stay;
    /**
     * @var GuestData
     */
    public GuestData $guest_data;
    /**
     * @var AdminBookingMetaSection
     */
    public \AmeliaStay\Application\Booking\Command\AdminBookingMetaSection $meta;
    /**
     * @var string
     */
    public string $initial_status = 'confirmed';
    /**
     * @var DateTimeImmutable|null
     */
    public ?DateTimeImmutable $hold_expires_at = null;
    /**
     * @var int|null
     */
    public ?int $guest_id = null;
    /**
     * @var int|null
     */
    public ?int $guest_match_id = null;
    /**
     * Constructor.
     *
     * @param AdminBookingStaySection $stay       Stay identifiers and dates.
     * @param GuestData               $guest_data Guest identity for find-or-create.
     * @param AdminBookingMetaSection $meta       Source, currency, and notes.
     * @param string                  $initial_status confirmed or tentative.
     * @param DateTimeImmutable|null  $hold_expires_at Optional tentative expiry.
     * @param int|null                $guest_id   Existing guest picked by staff; null to find-or-create by email.
     * @param int|null                $guest_match_id Email match reviewed by staff; zero for no match, null for legacy clients.
     */
    public function __construct(\AmeliaStay\Application\Booking\Command\AdminBookingStaySection $stay, GuestData $guest_data, \AmeliaStay\Application\Booking\Command\AdminBookingMetaSection $meta, string $initial_status = 'confirmed', ?DateTimeImmutable $hold_expires_at = null, ?int $guest_id = null, ?int $guest_match_id = null)
    {
        $this->stay = $stay;
        $this->guest_data = $guest_data;
        $this->meta = $meta;
        $this->initial_status = $initial_status;
        $this->hold_expires_at = $hold_expires_at;
        $this->guest_id = $guest_id;
        $this->guest_match_id = $guest_match_id;
    }
}
