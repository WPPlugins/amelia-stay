<?php

/**
 * Hook that rebuilds the scheduled guest emails after a booking change.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Booking\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Booking\DTO\BookingEditPlan;
/**
 * A scheduled guest email can print the dates, the type and the price.
 *
 * A change of any of them names the hook that deletes and re-queues the emails of the booking.
 */
final class ScheduledGuestEmailEvent
{
    public const DATES_CHANGED = 'ameliastay_booking_dates_changed';
    public const DETAILS_CHANGED = 'ameliastay_booking_details_changed';
    /**
     * Hook after a staff edit.
     *
     * @param BookingEditPlan $plan Committed edit plan.
     *
     * @return string|null Details hook when the dates, the type or the price changed; otherwise null.
     */
    public static function after_edit(BookingEditPlan $plan): ?string
    {
        return $plan->changes_price() ? self::DETAILS_CHANGED : null;
    }
    /**
     * Hook after a calendar or lifecycle modification.
     *
     * @param array<string,mixed> $plan Modification plan with old_in, old_out, old_rt, new_in, new_out and new_rt.
     *
     * @return string|null Dates hook, details hook for another type on the same dates, or null.
     */
    public static function after_modification(array $plan): ?string
    {
        if (array($plan['old_in'], $plan['old_out']) !== array($plan['new_in']->format('Y-m-d'), $plan['new_out']->format('Y-m-d'))) {
            return self::DATES_CHANGED;
        }
        return $plan['old_rt'] !== $plan['new_rt'] ? self::DETAILS_CHANGED : null;
    }
}
