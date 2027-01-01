<?php

/**
 * Booking edit capability policy.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Booking\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Booking\Entity\Booking;
use AmeliaStay\Domain\Booking\ValueObject\BookingStatus;
/**
 * Describes which booking fields staff may edit in each booking status.
 */
final class BookingEditPolicy
{
    /** Commercial fields editable before arrival. @var list<string> */
    private const COMMERCIAL_FIELDS = array('check_in', 'check_out', 'accommodation_type_id', 'accommodation_id', 'adults', 'children', 'rate_plan_id', 'nightly_rate_override_cents', 'special_requests', 'admin_notes');
    /** Operational fields editable after check-in. @var list<string> */
    private const CHECKED_IN_FIELDS = array('check_out', 'accommodation_type_id', 'accommodation_id', 'special_requests', 'admin_notes');
    /**
     * Return the public capability contract for one booking.
     *
     * @param Booking $booking Booking aggregate.
     *
     * @return array{available:bool,editable_fields:list<string>,unavailable_reason:string|null}
     */
    public function for_booking(Booking $booking): array
    {
        if (!\in_array($booking->status, array(BookingStatus::Tentative(), BookingStatus::Confirmed(), BookingStatus::CheckedIn()), \true)) {
            return array('available' => \false, 'editable_fields' => array(), 'unavailable_reason' => 'invalid_status');
        }
        if (BookingStatus::CheckedIn() === $booking->status) {
            return $this->available(self::CHECKED_IN_FIELDS);
        }
        $fields = self::COMMERCIAL_FIELDS;
        if (BookingStatus::Tentative() === $booking->status) {
            $fields[] = 'hold_expires_at';
        }
        return $this->available($fields);
    }
    /**
     * Whether a field can change for this booking.
     *
     * @param Booking $booking Booking aggregate.
     * @param string  $field   Normalized target field.
     */
    public function can_edit(Booking $booking, string $field): bool
    {
        return \in_array($field, $this->for_booking($booking)['editable_fields'], \true);
    }
    /**
     * Build an available capability response.
     *
     * @param array $fields Editable fields.
     *
     * @phpstan-param list<string> $fields
     * @return array{available:bool,editable_fields:list<string>,unavailable_reason:null}
     */
    private function available(array $fields): array
    {
        return array('available' => \true, 'editable_fields' => $fields, 'unavailable_reason' => null);
    }
}
