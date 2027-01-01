<?php

/**
 * Hard-deletes a demo property and everything it owns.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Persistence\Setup;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Setup\Port\DemoDataPurgerInterface;
use AmeliaStay\Infrastructure\Persistence\Schema\ModuleTables;
use AmeliaStay\Infrastructure\Persistence\Schema\Tables\BookingsTable;
use AmeliaStay\Infrastructure\Persistence\Schema\Tables\GuestsTable;
use AmeliaStay\Infrastructure\Persistence\Schema\Tables\PropertiesTable;
use InvalidArgumentException;
use RuntimeException;
use wpdb;
/**
 * Deletes by `property_id`, children before parents, so the foreign keys that restrict (invoices,
 * obligations, the rate plan → policy link) never block and the tables without keys (payments,
 * nightly rates, the email queue, …) keep no orphans. The caller owns the transaction.
 */
final class WpdbDemoDataPurger implements DemoDataPurgerInterface
{
    /**
     * @var wpdb
     * @readonly
     */
    private wpdb $wpdb;
    /**
     * Tables with a `property_id` column, in deletion order. Those of a module are skipped on a site
     * that does not have them.
     *
     * @var list<string>
     */
    public const PROPERTY_TABLES = array('booking_obligations', 'invoices', 'invoice_sequences', 'payments', 'email_queue', 'email_templates', 'booking_audit_log', 'booking_confirm_keys', 'booking_extras', 'booking_items', 'booking_locks', 'bookings', 'restrictions', 'nightly_rates', 'pricing_changes', 'pricing_operations', 'rate_plan_setups', 'rate_plans', 'ical_sync_log', 'ical_blocks', 'ical_feeds', 'accommodation_service_periods', 'accommodation_type_amenities', 'accommodations', 'charge_rule_accommodation_types', 'extra_accommodation_types', 'extra_periods', 'extras', 'accommodation_types', 'charge_rules', 'cancellation_rules', 'cancellation_policies');
    /**
     * The tables of {@see self::PROPERTY_TABLES} that hold visitor data, in the same order. The
     * invoice number sequence stays: numbering carries on after a reset.
     *
     * @var list<string>
     */
    public const VISITOR_TABLES = array('booking_obligations', 'invoices', 'payments', 'email_queue', 'booking_audit_log', 'booking_confirm_keys', 'booking_extras', 'booking_items', 'booking_locks', 'bookings');
    /**
     * Constructor.
     *
     * @param wpdb $wpdb WordPress database.
     */
    public function __construct(wpdb $wpdb)
    {
        $this->wpdb = $wpdb;
    }
    /**
     * {@inheritDoc}
     *
     * @param int   $property_id Property.
     * @param int[] $guest_ids   Demo guests.
     *
     * @throws InvalidArgumentException When `$property_id` is not positive; RuntimeException when a statement fails.
     */
    public function purge(int $property_id, array $guest_ids): void
    {
        if ($property_id < 1) {
            throw new InvalidArgumentException('Demo property id must be positive.');
        }
        $all_guest_ids = \array_merge($guest_ids, $this->booking_guest_ids($property_id));
        $this->delete_rows(self::PROPERTY_TABLES, $property_id);
        $this->assert_ok($this->wpdb->delete($this->table(PropertiesTable::NAME), array('id' => $property_id), array('%d')), PropertiesTable::NAME);
        $this->delete_guests($all_guest_ids);
    }
    /**
     * {@inheritDoc}
     *
     * @param int $property_id Property.
     *
     * @throws InvalidArgumentException When `$property_id` is not positive; RuntimeException when a statement fails.
     */
    public function purge_visitor_data(int $property_id): void
    {
        if ($property_id < 1) {
            throw new InvalidArgumentException('Demo property id must be positive.');
        }
        $guest_ids = $this->booking_guest_ids($property_id);
        $this->delete_rows(self::VISITOR_TABLES, $property_id);
        $this->delete_guests($guest_ids);
    }
    /**
     * Delete the property's rows of each table the site has.
     *
     * @param string[] $tables      Table names in deletion order.
     * @param int      $property_id Property.
     */
    private function delete_rows(array $tables, int $property_id): void
    {
        foreach ($tables as $table) {
            if (\in_array($table, ModuleTables::NAMES, \true) && !ModuleTables::exists($this->wpdb, $table)) {
                continue;
            }
            $this->assert_ok($this->wpdb->delete($this->table($table), array('property_id' => $property_id), array('%d')), $table);
        }
    }
    /**
     * Guests linked to any booking of this property (covers interrupted seeds and bookings added during the demo).
     *
     * @param int $property_id Property.
     *
     * @return list<int>
     */
    private function booking_guest_ids(int $property_id): array
    {
        $wpdb = $this->wpdb;
        $rows = $wpdb->get_col($wpdb->prepare('SELECT DISTINCT guest_id FROM %i WHERE property_id = %d', $this->table(BookingsTable::NAME), $property_id));
        $this->assert_ok($rows, BookingsTable::NAME);
        return \is_array($rows) ? \array_values(\array_map('intval', $rows)) : array();
    }
    /**
     * Delete the demo guests that have no bookings left (a guest shared with a real booking stays).
     *
     * @param int[] $guest_ids Guests.
     */
    private function delete_guests(array $guest_ids): void
    {
        $ids = \array_values(\array_unique(\array_filter(\array_map('intval', $guest_ids), static fn(int $id): bool => $id > 0)));
        if (array() === $ids) {
            return;
        }
        $wpdb = $this->wpdb;
        $result = $wpdb->query($wpdb->prepare('DELETE g FROM %i g LEFT JOIN %i b ON b.guest_id = g.id WHERE b.id IS NULL AND g.id IN (' . \implode(', ', \array_fill(0, \count($ids), '%d')) . ')', \array_merge(array($this->table(GuestsTable::NAME), $this->table(BookingsTable::NAME)), $ids)));
        $this->assert_ok($result, GuestsTable::NAME);
    }
    /**
     * A failed statement stops the purge, so the transaction rolls back.
     *
     * @param mixed  $result `wpdb` result.
     * @param string $table  Table, for the message.
     *
     * @throws RuntimeException When the statement failed.
     */
    private function assert_ok($result, string $table): void
    {
        $error = (string) $this->wpdb->last_error;
        if (\false === $result || '' !== $error) {
            $detail = '' === $error ? '.' : ': ' . $error;
            throw new RuntimeException(\esc_html('Demo data removal failed on ' . $table . $detail));
        }
    }
    /**
     * Prefixed table name.
     *
     * @param string $name Name without prefix.
     */
    private function table(string $name): string
    {
        return $this->wpdb->prefix . 'amst_' . $name;
    }
}
