<?php

/**
 * Stable public confirm errors; translated at the REST boundary.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Booking\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\BookingException;
/** Conflict answers for a resend that cannot be replayed. */
final class ConfirmKeyErrors
{
    public const IN_PROGRESS = 'ameliastay_booking_confirm_in_progress';
    public const KEY_REUSED = 'ameliastay_booking_confirm_key_reused';
    public const INCOMPLETE = 'ameliastay_booking_confirm_incomplete';
    public const EXPIRED = 'ameliastay_booking_confirm_expired';
    /** Another request owns the attempt and is still running. */
    public static function in_progress(): BookingException
    {
        return new BookingException('This booking is still being confirmed. Try again in a moment.', self::IN_PROGRESS, 409, array('retry_after' => 2));
    }
    /** A key cannot identify two different checkout payloads. */
    public static function key_reused(): BookingException
    {
        return new BookingException('This booking was already sent with different details. Start the booking again.', self::KEY_REUSED, 409);
    }
    /** The writer did not store an answer within its lease. */
    public static function incomplete(): BookingException
    {
        return new BookingException('We could not finish confirming this booking. Start the booking again.', self::INCOMPLETE, 409);
    }
    /** The key or the booking is no longer eligible for replay. */
    public static function expired(): BookingException
    {
        return new BookingException('This booking session has expired. Start the booking again.', self::EXPIRED, 409);
    }
}
