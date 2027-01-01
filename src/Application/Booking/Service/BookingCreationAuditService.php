<?php

/**
 * Booking creation audit writer.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Booking\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Booking\Entity\Booking;
use AmeliaStay\Domain\Booking\Repository\BookingAuditLogRepositoryInterface;
use AmeliaStay\Domain\Booking\ValueObject\ActorType;
use AmeliaStay\Domain\Booking\ValueObject\AuditEvent;
use AmeliaStay\Domain\Booking\ValueObject\BookingAuditLog;
/**
 * Appends immutable booking-created and booking-confirmed markers.
 */
final class BookingCreationAuditService
{
    /**
     * @var BookingAuditLogRepositoryInterface
     */
    private BookingAuditLogRepositoryInterface $audit_logs;
    /**
     * Constructor.
     *
     * @param BookingAuditLogRepositoryInterface $audit_logs Audit trail.
     */
    public function __construct(BookingAuditLogRepositoryInterface $audit_logs)
    {
        $this->audit_logs = $audit_logs;
    }
    /**
     * Append the immutable booking creation marker inside the active transaction.
     *
     * @param Booking  $booking       Persisted booking aggregate.
     * @param int|null $actor_user_id Acting WordPress user id for staff creation.
     */
    public function append_created(Booking $booking, ?int $actor_user_id = null): void
    {
        if (null === $booking->id) {
            return;
        }
        $source = $booking->source->value();
        $actor_type = $this->creation_actor_type($source);
        $actor_id = $this->admin_actor_id($actor_type, $actor_user_id);
        $this->audit_logs->append(new BookingAuditLog((int) $booking->id, $booking->property_id, AuditEvent::BOOKING_CREATED, $actor_type, $actor_id, array('booking_number' => $booking->booking_number, 'source' => $source, 'total_amount_cents' => $booking->financials->get_total_amount_cents(), 'currency' => $booking->financials->get_currency())));
    }
    /**
     * Append the booking confirmation marker inside the active transaction.
     *
     * @param Booking   $booking       Persisted booking aggregate.
     * @param ActorType $actor_type    Confirmation actor category.
     * @param int|null  $actor_user_id Acting WordPress user id for staff confirmation.
     */
    public function append_confirmed(Booking $booking, ActorType $actor_type, ?int $actor_user_id = null): void
    {
        if ('confirmed' !== $booking->status->value() || null === $booking->id) {
            return;
        }
        $this->audit_logs->append(new BookingAuditLog((int) $booking->id, $booking->property_id, AuditEvent::BOOKING_CONFIRMED, $actor_type, $this->admin_actor_id($actor_type, $actor_user_id), array('booking_number' => $booking->booking_number)));
    }
    /**
     * Resolve the creation actor category from the booking source.
     *
     * @param string $source Booking source.
     */
    private function creation_actor_type(string $source): ActorType
    {
        if ('online' === $source) {
            return ActorType::guest();
        }
        return ActorType::admin();
    }
    /**
     * Keep a WordPress user id only for staff-authored activity.
     *
     * @param ActorType $actor_type    Actor category.
     * @param int|null  $actor_user_id WordPress user id.
     */
    private function admin_actor_id(ActorType $actor_type, ?int $actor_user_id): ?int
    {
        return ActorType::Admin() === $actor_type && null !== $actor_user_id && $actor_user_id > 0 ? $actor_user_id : null;
    }
}
