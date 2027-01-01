<?php

/**
 * Names of the tables optional modules create.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Persistence\Schema;

defined( 'ABSPATH' ) || exit;

/**
 * Core creates none of them and adds no rows. It works only with tables a module left on the site:
 * a migration may update their rows or tables that refer to them, bookings show the lines recorded
 * for them, and core deletes what they hold
 * together with the property, room or site it belongs to, also after the module has been removed.
 */
final class ModuleTables
{
    /** Unprefixed names, children before parents. */
    public const NAMES = array('ical_sync_log', 'ical_feeds', 'invoices', 'invoice_sequences', 'pricing_changes', 'coupons', 'email_templates', 'booking_extras', 'extra_accommodation_types', 'extra_periods', 'extras');
    /**
     * Whether the site has the table.
     *
     * @param object $wpdb WordPress database connection.
     * @param string $name Unprefixed name.
     * @throws \RuntimeException When the database cannot answer: that is not a missing table.
     */
    public static function exists(object $wpdb, string $name): bool
    {
        $table = $wpdb->prefix . 'amst_' . $name;
        $found = $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->esc_like($table)));
        if ('' !== (string) $wpdb->last_error) {
            throw new \RuntimeException('Cannot inspect the Amelia Stay tables.');
        }
        return null !== $found;
    }
}
