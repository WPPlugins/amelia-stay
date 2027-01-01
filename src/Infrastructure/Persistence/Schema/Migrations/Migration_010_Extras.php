<?php

/**
 * Store what a booking was charged for extras.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Persistence\Schema\Migrations;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\Persistence\Schema\AbstractMigration;
/** Each DDL operation can be retried after a partial upgrade. */
final class Migration_010_Extras extends AbstractMigration
{
    /** Schema version. */
    public function get_version(): int
    {
        return 10;
    }
    /** Migration purpose. */
    public function get_description(): string
    {
        return 'Store the extras total of bookings';
    }
    /**
     * Whether bookings have the column.
     *
     * @throws \RuntimeException On inspection failure.
     */
    private function has_total(): bool
    {
        $wpdb = $this->wpdb;
        $found = $wpdb->get_var($wpdb->prepare('SHOW COLUMNS FROM %i WHERE Field = %s', $this->table('bookings'), 'extras_amount_cents'));
        if ('' !== $wpdb->last_error) {
            throw new \RuntimeException('Cannot inspect extras schema.');
        }
        return null !== $found;
    }
    /**
     * Add the total. The catalogue and the booking lines come with the module that manages them (up to
     * 1.3.0 this migration created them too; those sites keep them).
     *
     * @throws \RuntimeException On invalid input or failure.
     */
    public function up(): void
    {
        $wpdb = $this->wpdb;
        if (!$this->has_total() && \false === $wpdb->query($wpdb->prepare("ALTER TABLE %i ADD COLUMN extras_amount_cents bigint unsigned NOT NULL DEFAULT '0'", $this->table('bookings')))) {
            throw new \RuntimeException('Cannot add booking extras total.');
        }
    }
    /**
     * Remove children before parents.
     *
     * @throws \RuntimeException On invalid input or failure.
     */
    public function down(): void
    {
        $wpdb = $this->wpdb;
        foreach (array('booking_extras', 'extra_accommodation_types', 'extra_periods', 'extras') as $name) {
            if (\false === $wpdb->query($wpdb->prepare('DROP TABLE IF EXISTS %i', $this->table($name)))) {
                throw new \RuntimeException('Cannot drop extras table.');
            }
        }
        if ($this->has_total() && \false === $wpdb->query($wpdb->prepare('ALTER TABLE %i DROP COLUMN extras_amount_cents', $this->table('bookings')))) {
            throw new \RuntimeException('Cannot drop booking extras total.');
        }
    }
}
