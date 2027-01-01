<?php

/**
 * Shared room-assignment eligibility rules.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Booking\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Booking\Entity\Booking;
use AmeliaStay\Domain\Booking\ValueObject\BookingStatus;
use AmeliaStay\Domain\Exception\BookingException;
/**
 * Classifies a room target and enforces booking assignment preconditions.
 */
final class BookingAssignmentPolicy
{
    /**
     * Classify a physical room for a booking stay.
     *
     * @param bool                      $out_of_order  Whether an OOO period overlaps the stay.
     * @param bool                      $has_overlap   Whether another assigned booking overlaps the stay.
     * @param bool                      $out_of_service Whether an OOS period overlaps the stay.
     * @param bool                      $external_block Whether a room block overlaps the stay.
     * @param list<array<string,mixed>> $external_blocks Overlapping block rows, attached to the 409 so the UI can name the dates.
     *
     * @return array{eligibility:string,reasons:array<int,array{code:string,message:string,data?:array<string,mixed>}>,warnings:array<int,array{code:string,message:string}>}
     */
    public function evaluate(bool $out_of_order, bool $has_overlap, bool $out_of_service, bool $external_block = \false, array $external_blocks = array()): array
    {
        $reasons = array();
        if ($out_of_order) {
            $reasons[] = array('code' => 'ameliastay_booking_accommodation_out_of_order', 'message' => 'The accommodation is out of order for these dates.');
        }
        if ($has_overlap) {
            $reasons[] = array('code' => 'ameliastay_booking_assignment_conflict', 'message' => 'The accommodation already has an assigned booking for these dates.');
        }
        if ($external_block) {
            $reason = array('code' => 'ameliastay_booking_accommodation_external_block', 'message' => 'Room is blocked for these nights.');
            if (array() !== $external_blocks) {
                $reason['data'] = array('external_blocks' => self::external_block_details($external_blocks));
            }
            $reasons[] = $reason;
        }
        $warnings = $out_of_service ? array(array('code' => 'ameliastay_accommodation_out_of_service', 'message' => 'The accommodation is out of service but remains sellable.')) : array();
        return array('eligibility' => array() !== $reasons ? 'blocked' : (array() !== $warnings ? 'warning' : 'assignable'), 'reasons' => $reasons, 'warnings' => $warnings);
    }
    /**
     * Reject a target that the evaluation marked as blocked.
     *
     * @param array{reasons:array<int,array{code:string,message:string,data?:array<string,mixed>}>} $evaluation Evaluation result.
     *
     * @throws BookingException When the target is blocked.
     */
    public function assert_assignable(array $evaluation): void
    {
        $reason = $evaluation['reasons'][0] ?? null;
        if (null === $reason) {
            return;
        }
        $blocked = new BookingException(\esc_html($reason['message']), $reason['code'], 409, $reason['data'] ?? array());
        throw $blocked;
    }
    /**
     * Public shape of overlapping blocks. A reader may add public fields of its own under `details`.
     *
     * @param list<array<string,mixed>> $rows Block rows from the room-block lookup.
     *
     * @return list<array<string,mixed>>
     */
    private static function external_block_details(array $rows): array
    {
        return \array_map(static fn(array $row): array => array('id' => isset($row['id']) ? (int) $row['id'] : null, 'start_date' => isset($row['external_check_in']) ? \substr((string) $row['external_check_in'], 0, 10) : null, 'end_date' => isset($row['external_check_out']) ? \substr((string) $row['external_check_out'], 0, 10) : null) + (array) ($row['details'] ?? array()), \array_values($rows));
    }
    /**
     * Reject lifecycle states that cannot be manually assigned.
     *
     * @param Booking $booking Booking being assigned.
     *
     * @throws BookingException When lifecycle state is immutable.
     */
    public function assert_mutable_booking(Booking $booking): void
    {
        if (\in_array($booking->status, array(BookingStatus::Tentative(), BookingStatus::Confirmed(), BookingStatus::CheckedIn()), \true)) {
            return;
        }
        throw new BookingException('This booking status cannot be assigned.', 'ameliastay_booking_assignment_status_locked', 409);
    }
    /**
     * Reject an assignment based on stale option data.
     *
     * @param Booking     $booking          Locked booking.
     * @param string|null $expected_version Version returned by assignment options.
     *
     * @throws BookingException When another request changed the booking.
     */
    public function assert_version(Booking $booking, ?string $expected_version): void
    {
        $current_version = $booking->timestamps->updated_at->format('Y-m-d\TH:i:s\Z');
        if (null !== $expected_version && $expected_version !== $current_version) {
            throw new BookingException('The booking changed after room options were loaded. Review the latest assignment options.', 'ameliastay_booking_assignment_stale', 409);
        }
    }
}
