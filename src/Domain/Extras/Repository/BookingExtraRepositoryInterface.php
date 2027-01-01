<?php

/**
 * Extras a booking recorded.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Extras\Repository;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Extras\ValueObject\BookingExtraLines;
/** Read only: the lines on bookings are written by the separate extras add-on. */
interface BookingExtraRepositoryInterface
{
    /**
     * Read snapshots in display order.
     *
     * @param int  $property_id Property id.
     * @param int  $booking_id Booking id.
     * @param bool $display Allow stored totals on read-only surfaces.
     */
    public function find_by_booking(int $property_id, int $booking_id, bool $display = \false): BookingExtraLines;
}
