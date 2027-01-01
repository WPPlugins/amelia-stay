<?php

/**
 * Booking edit audit writer.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Booking\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Booking\DTO\BookingEditPlan;
use AmeliaStay\Domain\Booking\Entity\Booking;
use AmeliaStay\Domain\Booking\Repository\BookingAuditLogRepositoryInterface;
use AmeliaStay\Domain\Booking\ValueObject\ActorType;
use AmeliaStay\Domain\Booking\ValueObject\AuditEvent;
use AmeliaStay\Domain\Booking\ValueObject\BookingAuditLog;
/**
 * Appends field-specific audit records without persisting free-text contents.
 */
final class BookingEditAuditService
{
    /**
     * @var BookingAuditLogRepositoryInterface
     */
    private BookingAuditLogRepositoryInterface $audit_logs;
    /**
     * @var BookingRoomAssignmentAuditService
     */
    private \AmeliaStay\Application\Booking\Service\BookingRoomAssignmentAuditService $room_audit;
    /**
     * Constructor.
     *
     * @param BookingAuditLogRepositoryInterface $audit_logs Audit storage.
     * @param BookingRoomAssignmentAuditService  $room_audit Physical-room audit writer.
     */
    public function __construct(BookingAuditLogRepositoryInterface $audit_logs, \AmeliaStay\Application\Booking\Service\BookingRoomAssignmentAuditService $room_audit)
    {
        $this->audit_logs = $audit_logs;
        $this->room_audit = $room_audit;
    }
    /**
     * Append audit rows for one committed edit.
     *
     * @param Booking             $booking       Updated booking.
     * @param BookingEditPlan     $plan          Validated edit plan.
     * @param array<string,mixed> $before        Persisted before-values.
     * @param int                 $actor_user_id Acting administrator.
     */
    public function append(Booking $booking, BookingEditPlan $plan, array $before, int $actor_user_id): void
    {
        $actor_id = $actor_user_id > 0 ? $actor_user_id : null;
        $this->append_structured_changes($booking, $plan, $before, $actor_id);
        $this->append_note_markers($booking, $plan, $actor_id);
    }
    /**
     * Append structured before/after changes.
     *
     * @param Booking             $booking  Updated booking.
     * @param BookingEditPlan     $plan     Validated edit plan.
     * @param array<string,mixed> $before   Persisted before-values.
     * @param int|null            $actor_id Acting administrator.
     */
    private function append_structured_changes(Booking $booking, BookingEditPlan $plan, array $before, ?int $actor_id): void
    {
        $this->append_if_changed($booking, $plan, $actor_id, array('check_in', 'check_out'), AuditEvent::BOOKING_DATES_MODIFIED, array('before' => array('check_in' => $before['check_in'], 'check_out' => $before['check_out']), 'after' => array('check_in' => $plan->target->check_in, 'check_out' => $plan->target->check_out)));
        $this->room_audit->append_if_changed($booking, isset($before['accommodation_id']) ? (int) $before['accommodation_id'] : null, $plan->target->accommodation_id, ActorType::admin(), $actor_id);
        $this->append_if_changed($booking, $plan, $actor_id, array('accommodation_type_id'), AuditEvent::BOOKING_ROOM_TYPE_CHANGED, array('old_accommodation_type_id' => $before['accommodation_type_id'], 'new_accommodation_type_id' => $plan->target->accommodation_type_id));
        $this->append_if_changed($booking, $plan, $actor_id, array('adults', 'children'), AuditEvent::BOOKING_OCCUPANCY_CHANGED, array('before' => array('adults' => $before['adults'], 'children' => $before['children']), 'after' => array('adults' => $plan->target->adults, 'children' => $plan->target->children)));
        $this->append_if_changed($booking, $plan, $actor_id, array('rate_plan_id', 'nightly_rate_override_cents'), AuditEvent::BOOKING_PRICING_CHANGED, array('before' => array('rate_plan_id' => $before['rate_plan_id'], 'nightly_rate_override_cents' => $before['nightly_rate_override_cents']), 'after' => array('rate_plan_id' => $plan->target->rate_plan_id, 'nightly_rate_override_cents' => $plan->target->nightly_rate_override_cents)));
        $this->append_if_changed($booking, $plan, $actor_id, array('hold_expires_at'), AuditEvent::BOOKING_HOLD_CHANGED, array('before' => $before['hold_expires_at'], 'after' => $plan->target->hold_expires_at));
        $new_total_cents = $booking->financials->get_total_amount_cents();
        $old_total_cents = (int) $before['total_amount_cents'];
        if ($plan->changes_price() && ($new_total_cents !== $old_total_cents || $booking->financials->get_extras_amount_cents() !== ($before['extras_amount_cents'] ?? 0))) {
            $this->append_log($booking, AuditEvent::BOOKING_PRICE_RECALCULATED, $actor_id, array('old_extras_amount_cents' => $before['extras_amount_cents'] ?? 0, 'new_extras_amount_cents' => $booking->financials->get_extras_amount_cents(), 'old_total_cents' => $old_total_cents, 'new_total_cents' => $new_total_cents, 'diff_cents' => $new_total_cents - $old_total_cents));
        }
    }
    /**
     * Append non-sensitive markers for changed free-text fields.
     *
     * @param Booking         $booking  Updated booking.
     * @param BookingEditPlan $plan     Validated edit plan.
     * @param int|null        $actor_id Acting administrator.
     */
    private function append_note_markers(Booking $booking, BookingEditPlan $plan, ?int $actor_id): void
    {
        if (\in_array('special_requests', $plan->changed_fields, \true)) {
            $this->append_log($booking, AuditEvent::BOOKING_REQUESTS_UPDATED, $actor_id, array('changed' => \true));
        }
        if (\in_array('admin_notes', $plan->changed_fields, \true)) {
            $this->append_log($booking, AuditEvent::BOOKING_ADMIN_NOTE_UPDATED, $actor_id, array('changed' => \true));
        }
    }
    /**
     * Append an event when any watched field changed.
     *
     * @param Booking             $booking  Updated booking.
     * @param BookingEditPlan     $plan     Validated edit plan.
     * @param int|null            $actor_id Acting administrator.
     * @param array               $fields   Fields that trigger the event.
     * @param string              $event    Audit event name.
     * @param array<string,mixed> $payload Structured before/after values.
     *
     * @phpstan-param list<string> $fields
     */
    private function append_if_changed(Booking $booking, BookingEditPlan $plan, ?int $actor_id, array $fields, string $event, array $payload): void
    {
        if (array() !== \array_intersect($fields, $plan->changed_fields)) {
            $this->append_log($booking, $event, $actor_id, $payload);
        }
    }
    /**
     * Persist one audit record.
     *
     * @param Booking             $booking  Updated booking.
     * @param string              $event    Audit event name.
     * @param int|null            $actor_id Acting administrator.
     * @param array<string,mixed> $payload  Structured audit payload.
     */
    private function append_log(Booking $booking, string $event, ?int $actor_id, array $payload): void
    {
        $this->audit_logs->append(new BookingAuditLog((int) $booking->id, $booking->property_id, $event, ActorType::admin(), $actor_id, $payload));
    }
}
