<?php

/**
 * Canonical initial schema and dependency order.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\Persistence\Schema;

defined( 'ABSPATH' ) || exit;

/**
 * Baseline 1, reconciled with master 5750fe6f (migrations 001-047).
 *
 * Frozen at release 1.0.0: change the schema with a migration registered in
 * SchemaManager, never by editing a table definition (docs/schema/BASELINE_1.md).
 * The tables only an optional module uses come with that module since 1.3.1 (ModuleSchemaManager).
 */
final class CanonicalSchema
{
    public const VERSION = 1;
    /** Parent tables precede their dependants.
     *
     * @var list<class-string<AbstractSchemaTable>>
     */
    public const TABLES = array(\AmeliaStay\Infrastructure\Persistence\Schema\Tables\AccommodationTypesTable::class, \AmeliaStay\Infrastructure\Persistence\Schema\Tables\AmenityCategoriesTable::class, \AmeliaStay\Infrastructure\Persistence\Schema\Tables\EmailQueueTable::class, \AmeliaStay\Infrastructure\Persistence\Schema\Tables\GuestsTable::class, \AmeliaStay\Infrastructure\Persistence\Schema\Tables\NightlyRatesTable::class, \AmeliaStay\Infrastructure\Persistence\Schema\Tables\PaymentsTable::class, \AmeliaStay\Infrastructure\Persistence\Schema\Tables\PricingOperationsTable::class, \AmeliaStay\Infrastructure\Persistence\Schema\Tables\PropertiesTable::class, \AmeliaStay\Infrastructure\Persistence\Schema\Tables\RatePlanSetupsTable::class, \AmeliaStay\Infrastructure\Persistence\Schema\Tables\AccommodationsTable::class, \AmeliaStay\Infrastructure\Persistence\Schema\Tables\AmenitiesTable::class, \AmeliaStay\Infrastructure\Persistence\Schema\Tables\BookingLocksTable::class, \AmeliaStay\Infrastructure\Persistence\Schema\Tables\CancellationPoliciesTable::class, \AmeliaStay\Infrastructure\Persistence\Schema\Tables\CancellationRulesTable::class, \AmeliaStay\Infrastructure\Persistence\Schema\Tables\ChargeRulesTable::class, \AmeliaStay\Infrastructure\Persistence\Schema\Tables\RatePlansTable::class, \AmeliaStay\Infrastructure\Persistence\Schema\Tables\RestrictionsTable::class, \AmeliaStay\Infrastructure\Persistence\Schema\Tables\AccommodationServicePeriodsTable::class, \AmeliaStay\Infrastructure\Persistence\Schema\Tables\AccommodationTypeAmenitiesTable::class, \AmeliaStay\Infrastructure\Persistence\Schema\Tables\BookingsTable::class, \AmeliaStay\Infrastructure\Persistence\Schema\Tables\ChargeRuleAccommodationTypesTable::class, \AmeliaStay\Infrastructure\Persistence\Schema\Tables\IcalBlocksTable::class, \AmeliaStay\Infrastructure\Persistence\Schema\Tables\BookingAuditLogTable::class, \AmeliaStay\Infrastructure\Persistence\Schema\Tables\BookingItemsTable::class, \AmeliaStay\Infrastructure\Persistence\Schema\Tables\BookingObligationsTable::class, \AmeliaStay\Infrastructure\Persistence\Schema\Tables\BookingConfirmKeysTable::class);
    /** Create missing tables and validate before seeding required defaults. */
    public function install(): void
    {
        global $wpdb;
        $previous = $wpdb->suppress_errors();
        try {
            $this->create_tables();
            \AmeliaStay\Infrastructure\Persistence\Schema\AmenityCatalogDefaults::seed($wpdb);
        } finally {
            $wpdb->suppress_errors($previous);
        }
    }
    /** Create missing final tables in dependency order, validating each step. */
    private function create_tables(): void
    {
        foreach (self::TABLES as $class) {
            $table = new $class();
            if (!$table->exists()) {
                $table->create();
            }
            $table->assert_complete();
        }
    }
    /** Verify an adopted/current schema without changing user data. */
    public function assert_complete(): void
    {
        foreach (self::TABLES as $class) {
            (new $class())->assert_complete();
        }
    }
    /** Whether any plugin table already exists (including obsolete tables). */
    public function has_tables(): bool
    {
        global $wpdb;
        return null !== $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->esc_like($wpdb->prefix . 'amst_') . '%'));
    }
    /** Remove final tables in reverse dependency order without disabling constraints. */
    public function drop(): void
    {
        foreach (array_reverse(self::TABLES) as $class) {
            (new $class())->drop();
        }
    }
}
