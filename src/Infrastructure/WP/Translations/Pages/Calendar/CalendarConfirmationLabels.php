<?php

/**
 * Booking drawer confirmation labels.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\WP\Translations\Pages\Calendar;

defined( 'ABSPATH' ) || exit;

/** Core calendar confirmation group. */
final class CalendarConfirmationLabels
{
    /**
     * Booking lifecycle confirmation.
     *
     * @return array<string,string>
     */
    public static function all(): array
    {
        return array('confirmTitle' => \__('Confirm booking', 'amelia-stay'), 'checkInTitle' => \__('Check in {guest}?', 'amelia-stay'), 'checkOutTitle' => \__('Check out {guest}?', 'amelia-stay'), 'roomDirty' => \__('{room} is marked dirty', 'amelia-stay'), 'roomOutOfService' => \__('{room} is out of service', 'amelia-stay'), 'outstandingBalance' => \__('{amount} balance due', 'amelia-stay'), 'warningCount' => \__('1 warning needs your confirmation | {count} warnings need your confirmation', 'amelia-stay'), 'idDocumentMissing' => \__('Guest has no ID document', 'amelia-stay'), 'idDocumentNotice' => \__('Add it below, or check in without it.', 'amelia-stay'), 'checkInAnyway' => \__('Check in anyway', 'amelia-stay'), 'checkOutAnyway' => \__('Check out anyway', 'amelia-stay'), 'balanceNotice' => \__('The balance will remain due after check-in.', 'amelia-stay'), 'roomNotice' => \__('Checking in does not change room status or settle the balance.', 'amelia-stay'), 'checkOutNotice' => \__('Checking out does not settle the balance due.', 'amelia-stay'), 'earlyCheckout' => \__('This is before the scheduled check-out date.', 'amelia-stay'));
    }
}
