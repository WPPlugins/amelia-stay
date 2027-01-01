<?php

/**
 * Blocked dates labels.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\WP\Translations\Pages\Calendar;

defined( 'ABSPATH' ) || exit;

/**
 * Labels for blocked dates on the calendar and conflict navigation.
 */
final class CalendarExternalBlockLabels
{
    /**
     * Get external block labels.
     *
     * @return array<string, mixed>
     */
    public static function all(): array
    {
        return array('lane' => array('title' => \__('Unassigned', 'amelia-stay'), 'subtitle' => \__('Pooled', 'amelia-stay'), 'accessible' => \__('Unassigned · Pooled', 'amelia-stay'), 'accessibleUnassigned' => \__('Unassigned', 'amelia-stay')), 'bar' => array('label' => \__('{provider} · {nights}', 'amelia-stay'), 'conflict' => \__('Conflict', 'amelia-stay')), 'preview' => array('footer' => \__('Click for details', 'amelia-stay')), 'conflictSummary' => \__('{range}: {count} accommodation short in {target} | {range}: {count} accommodations short in {target}', 'amelia-stay'), 'drawer' => array('stay' => \__('Stay', 'amelia-stay'), 'room' => \__('Accommodation', 'amelia-stay'), 'pooledRoom' => \__('Unassigned · uses 1 {type} (pooled)', 'amelia-stay'), 'conflict' => \__('Conflict', 'amelia-stay'), 'showOnCalendar' => \__('Show on Calendar', 'amelia-stay'), 'notBooking' => \__('Not a booking: no guest, price or payment.', 'amelia-stay')));
    }
}
