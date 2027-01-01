<?php

/**
 * Booking physical-room assignment audit writer.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Booking\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Accommodation\Repository\AccommodationRepositoryInterface;
use AmeliaStay\Domain\Booking\Entity\Booking;
use AmeliaStay\Domain\Booking\Repository\BookingAuditLogRepositoryInterface;
use AmeliaStay\Domain\Booking\ValueObject\ActorType;
use AmeliaStay\Domain\Booking\ValueObject\AuditEvent;
use AmeliaStay\Domain\Booking\ValueObject\BookingAuditLog;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
/**
 * Produces one consistent room assignment event for every mutation path.
 */
final class BookingRoomAssignmentAuditService
{
    /**
     * @var BookingAuditLogRepositoryInterface
     */
    private BookingAuditLogRepositoryInterface $audit_logs;
    /**
     * @var AccommodationRepositoryInterface
     */
    private AccommodationRepositoryInterface $accommodations;
    /**
     * Constructor.
     *
     * @param BookingAuditLogRepositoryInterface $audit_logs     Audit storage.
     * @param AccommodationRepositoryInterface   $accommodations Physical-room lookup.
     */
    public function __construct(BookingAuditLogRepositoryInterface $audit_logs, AccommodationRepositoryInterface $accommodations)
    {
        $this->audit_logs = $audit_logs;
        $this->accommodations = $accommodations;
    }
    /**
     * Append an event when the physical-room assignment changed.
     *
     * @param Booking   $booking                 Updated booking.
     * @param int|null  $old_accommodation_id     Previous room id.
     * @param int|null  $new_accommodation_id     Current room id.
     * @param ActorType $actor_type              Actor category.
     * @param int|null  $actor_id                 Acting WP user id when available.
     */
    public function append_if_changed(Booking $booking, ?int $old_accommodation_id, ?int $new_accommodation_id, ActorType $actor_type, ?int $actor_id): void
    {
        if ($old_accommodation_id === $new_accommodation_id) {
            return;
        }
        $this->audit_logs->append(new BookingAuditLog((int) $booking->id, $booking->property_id, AuditEvent::BOOKING_ROOM_CHANGED, $actor_type, $actor_id, array('old_accommodation_id' => $old_accommodation_id, 'old_accommodation_number' => $this->accommodation_number($old_accommodation_id), 'new_accommodation_id' => $new_accommodation_id, 'new_accommodation_number' => $this->accommodation_number($new_accommodation_id))));
    }
    /**
     * Resolve a stable display snapshot for one room.
     *
     * @param int|null $accommodation_id Physical room id.
     */
    private function accommodation_number(?int $accommodation_id): ?string
    {
        if (null === $accommodation_id) {
            return null;
        }
        $accommodation = $this->accommodations->find_by_id(new EntityId($accommodation_id));
        if (null === $accommodation) {
            return null;
        }
        $number = (string) ($accommodation->to_array()['accommodation_number'] ?? '');
        return '' !== $number ? $number : null;
    }
}
