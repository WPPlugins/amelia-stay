<?php

/**
 * Audit log event names (stable string contract).
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Booking\ValueObject;

defined( 'ABSPATH' ) || exit;

/**
 * Event strings stored in amst_booking_audit_log.event.
 */
final class AuditEvent
{
    public const BOOKING_CREATED = 'booking.created';
    public const BOOKING_CONFIRMED = 'booking.confirmed';
    public const BOOKING_DATES_MODIFIED = 'booking.dates_modified';
    public const BOOKING_ROOM_TYPE_CHANGED = 'booking.accommodation_type_changed';
    public const BOOKING_PRICE_RECALCULATED = 'booking.price_recalculated';
    /** A staff member changed optional items on an existing stay. */
    public const BOOKING_EXTRAS_CHANGED = 'booking.extras_changed';
    public const BOOKING_CANCELLED = 'booking.cancelled';
    public const BOOKING_REFUND_CALCULATED = 'booking.refund_calculated';
    public const BOOKING_CHECKED_IN = 'booking.checked_in';
    public const BOOKING_CHECKED_OUT = 'booking.checked_out';
    public const BOOKING_NO_SHOW = 'booking.no_show';
    public const BOOKING_NO_SHOW_CHARGE = 'booking.no_show_charge_applied';
    public const BOOKING_FEE_CHARGED = 'booking.fee_charged';
    public const BOOKING_BALANCE_ADJUSTED = 'booking.balance_adjusted';
    /** An adjustment waiting for the gateway to confirm the refund it came with (AMST-159). */
    public const BOOKING_BALANCE_ADJUSTMENT_PENDING = 'booking.balance_adjustment_pending';
    /** A waiting adjustment that was never recorded because the refund failed or nothing was due. */
    public const BOOKING_BALANCE_ADJUSTMENT_DROPPED = 'booking.balance_adjustment_dropped';
    public const BOOKING_ADMIN_NOTE_UPDATED = 'booking.admin_note_updated';
    public const BOOKING_ROOM_CHANGED = 'booking.accommodation_changed';
    public const BOOKING_OCCUPANCY_CHANGED = 'booking.occupancy_changed';
    public const BOOKING_PRICING_CHANGED = 'booking.pricing_method_changed';
    public const BOOKING_HOLD_CHANGED = 'booking.hold_expiry_changed';
    public const BOOKING_REQUESTS_UPDATED = 'booking.special_requests_updated';
    public const PAYMENT_CAPTURED_AFTER_CANCELLATION = 'payment.captured_after_cancellation';
    public const PAYMENT_CAPTURED_AFTER_HOLD_EXPIRED = 'payment.captured_after_hold_expired';
    public const PAYMENT_AMOUNT_UNVERIFIED = 'payment.amount_unverified';
    public const PAYMENT_AMOUNT_MISMATCH = 'payment.amount_mismatch';
    public const PAYMENT_SUCCEEDED = 'payment.succeeded';
    public const PAYMENT_FAILED = 'payment.failed';
    public const PAYMENT_REFUNDED = 'payment.refunded';
    public const PAYMENT_PARTIALLY_REFUNDED = 'payment.partially_refunded';
    public const PAYMENT_VOIDED = 'payment.voided';
    public const PAYMENT_REFUND_REQUESTED = 'payment.refund_requested';
    public const PAYMENT_REFUND_FAILED = 'payment.refund_failed';
    public const PAYMENT_TRANSFER_EXPECTED = 'payment.transfer_expected';
}
