<?php

/**
 * Booking room-assignment result.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Booking\DTO;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Booking\Entity\Booking;
/**
 * Persisted booking plus non-fatal admin warnings.
 */
final class BookingAssignmentResult
{
    /**
     * @var Booking
     * @readonly
     */
    public Booking $booking;
    /**
     * @var array<int, array<string, string>>
     * @readonly
     */
    public array $warnings = array();
    /**
     * @var bool
     * @readonly
     */
    public bool $changed = \true;
    /**
     * Construct an assignment result.
     *
     * @param Booking                           $booking  Updated booking.
     * @param array<int, array<string, string>> $warnings OOS warnings.
     * @param bool                              $changed  Whether persistence changed.
     */
    public function __construct(Booking $booking, array $warnings = array(), bool $changed = \true)
    {
        $this->booking = $booking;
        $this->warnings = $warnings;
        $this->changed = $changed;
    }
}
