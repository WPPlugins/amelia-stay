<?php

/**
 * Booking notes value object.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Booking\ValueObject;

defined( 'ABSPATH' ) || exit;

/**
 * Holds guest-facing and internal booking notes.
 */
final class BookingNotes
{
    /**
     * Guest-provided free-text notes.
     *
     * @var string|null
     */
    private ?string $special_requests;
    /**
     * Internal staff-only notes.
     *
     * @var string|null
     */
    private ?string $admin_notes;
    /**
     * Constructor.
     *
     * @param string|null $special_requests Guest notes.
     * @param string|null $admin_notes      Internal notes.
     */
    public function __construct(?string $special_requests, ?string $admin_notes)
    {
        $this->special_requests = $special_requests;
        $this->admin_notes = $admin_notes;
    }
    /**
     * Guest-provided notes.
     */
    public function special_requests(): ?string
    {
        return $this->special_requests;
    }
    /**
     * Internal staff notes.
     */
    public function admin_notes(): ?string
    {
        return $this->admin_notes;
    }
}
