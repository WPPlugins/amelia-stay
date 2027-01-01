<?php

/**
 * Versioned schema manager.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\Persistence\Schema;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\Persistence\DatabaseEngine;
use AmeliaStay\Infrastructure\Scheduler\TaskRegistry;
use AmeliaStay\Infrastructure\WP\AiSetup\WpAiSetupStorage;
use AmeliaStay\Infrastructure\WP\Bootstrap\AccessBootstrap;
use AmeliaStay\Infrastructure\Persistence\Guest\GuestPiiKeyInspector;
use AmeliaStay\Infrastructure\WP\Bootstrap\PiiKeyAlert;
use AmeliaStay\Infrastructure\WP\Options\PluginSettings;
use AmeliaStay\Infrastructure\WP\Plugin;
use AmeliaStay\Infrastructure\WP\Frontend\BookingPage;
/**
 * Tracks the installed schema version and runs pending migrations in order.
 *
 * Each site (or blog on multisite) stores its own version in wp_options.
 * The activation hook, the admin upgrade check, and the uninstall routine all
 * delegate to this class so the migration logic lives in a single place.
 */
final class SchemaManager
{
    /**
     * Option key that stores the integer schema version for this site.
     *
     * @var string
     */
    public const OPTION_SCHEMA_VERSION = 'ameliastay_schema_version_v1';
    /** Pre-consolidation versions 1-47, never compared with the canonical sequence. */
    public const OPTION_LEGACY_SCHEMA_VERSION = 'ameliastay_schema_version';
    /**
     * Option key used as a lightweight mutex to prevent concurrent migrations.
     *
     * @var string
     */
    public const LOCK_KEY = \AmeliaStay\Infrastructure\Persistence\Schema\SchemaLock::OPTION;
    /** Marks only a baseline installation started by this installer. */
    public const OPTION_INSTALLING = 'ameliastay_schema_installing';
    /** Core tables that go first: those a migration created, and the blocks, which can refer to a module's table. */
    private const DROPPED_FIRST = array('guest_id_documents', 'ical_blocks');
    /**
     * Ordered map of schema versions to migration classes.
     *
     * Add new migrations in version order, matching each class's get_version().
     * Class names keep version checks free of migration construction and autoloading. Versions 4, 6, 11
     * and 12 are used up: they changed stored email texts and a table the plugin no longer has.
     *
     * @var array<int, class-string<MigrationInterface>>
     */
    private array $migrations = array(2 => \AmeliaStay\Infrastructure\Persistence\Schema\Migrations\Migration_002_Initialize_Accommodation_Type_Order::class, 3 => \AmeliaStay\Infrastructure\Persistence\Schema\Migrations\Migration_003_Length_Of_Stay_Discounts::class, 5 => \AmeliaStay\Infrastructure\Persistence\Schema\Migrations\Migration_005_Email_Queue_Expired_Status::class, 7 => \AmeliaStay\Infrastructure\Persistence\Schema\Migrations\Migration_007_Rate_Plan_Meal_Plan::class, 8 => \AmeliaStay\Infrastructure\Persistence\Schema\Migrations\Migration_008_ICal_Sync_Cron_Hook_Prefix::class, 9 => \AmeliaStay\Infrastructure\Persistence\Schema\Migrations\Migration_009_Guest_Id_Documents::class, 10 => \AmeliaStay\Infrastructure\Persistence\Schema\Migrations\Migration_010_Extras::class, 13 => \AmeliaStay\Infrastructure\Persistence\Schema\Migrations\Migration_013_Ordinary_Blocks::class);
    /**
     * Return the schema version currently stored in the database.
     */
    public function get_current_version(): int
    {
        return (int) \get_option(self::OPTION_SCHEMA_VERSION, 0);
    }
    /**
     * Return the highest version number defined in code.
     */
    public function get_latest_version(): int
    {
        if (array() === $this->migrations) {
            return \AmeliaStay\Infrastructure\Persistence\Schema\CanonicalSchema::VERSION;
        }
        return max(\AmeliaStay\Infrastructure\Persistence\Schema\CanonicalSchema::VERSION, (int) max(array_keys($this->migrations)));
    }
    /**
     * Whether the database schema is behind the code-defined version.
     */
    public function needs_upgrade(): bool
    {
        return $this->get_current_version() < $this->get_latest_version();
    }
    /**
     * Install fresh databases or upgrade existing ones; current activation is read-only.
     *
     * @throws \RuntimeException When another schema operation holds the lock.
     */
    public function install(): void
    {
        if (0 > $this->run_pending_migrations()) {
            throw new \RuntimeException(\esc_html__('Another Amelia Stay schema operation is running. Retry activation shortly.', 'amelia-stay'));
        }
        if ($this->get_latest_version() === $this->get_current_version()) {
            (new \AmeliaStay\Infrastructure\Persistence\Schema\CanonicalSchema())->assert_complete();
        }
    }
    /**
     * Explicit missing-table recovery; never performs historical conversions or resets data.
     *
     * @throws \RuntimeException When recovery is unsafe for the current schema version.
     */
    public function recover(): void
    {
        if (\AmeliaStay\Infrastructure\Persistence\Schema\CanonicalSchema::VERSION !== $this->get_current_version() || !\AmeliaStay\Infrastructure\Persistence\Schema\SchemaLock::acquire()) {
            throw new \RuntimeException(\esc_html__('Recovery requires canonical schema 1 and no other schema operation in progress.', 'amelia-stay'));
        }
        try {
            (new \AmeliaStay\Infrastructure\Persistence\Schema\CanonicalSchema())->install();
        } finally {
            \AmeliaStay\Infrastructure\Persistence\Schema\SchemaLock::release();
        }
    }
    /**
     * Start or retry only a known fresh installation.
     *
     * @throws \RuntimeException When a development database needs the pre-baseline release.
     */
    private function install_baseline(): void
    {
        $schema = new \AmeliaStay\Infrastructure\Persistence\Schema\CanonicalSchema();
        $legacy = (int) \get_option(self::OPTION_LEGACY_SCHEMA_VERSION, 0);
        if (47 === $legacy) {
            $schema->assert_complete();
        } else {
            $this->create_baseline($schema, $legacy);
        }
        \update_option(self::OPTION_SCHEMA_VERSION, \AmeliaStay\Infrastructure\Persistence\Schema\CanonicalSchema::VERSION, \true);
        if (\AmeliaStay\Infrastructure\Persistence\Schema\CanonicalSchema::VERSION !== $this->get_current_version()) {
            throw new \RuntimeException(\esc_html__('Could not save the canonical schema version. Retry installation.', 'amelia-stay'));
        }
        // The canonical option is authoritative before the historical marker is removed.
        \delete_option(self::OPTION_LEGACY_SCHEMA_VERSION);
        \delete_option(self::OPTION_INSTALLING);
    }
    /**
     * Create only a fresh schema or a known interrupted canonical installation.
     *
     * @param CanonicalSchema $schema Final table definitions.
     * @param int             $legacy Pre-consolidation schema version.
     * @throws \RuntimeException When a database requires the historical release first.
     */
    private function create_baseline(\AmeliaStay\Infrastructure\Persistence\Schema\CanonicalSchema $schema, int $legacy): void
    {
        if (0 !== $legacy || $schema->has_tables() && 'canonical-v1' !== \get_option(self::OPTION_INSTALLING)) {
            throw new \RuntimeException(\esc_html__('The existing Amelia Stay tables are from a version that cannot be updated directly. Nothing was changed. Restore the version you used before, or contact support.', 'amelia-stay'));
        }
        \update_option(self::OPTION_INSTALLING, 'canonical-v1', \false);
        $schema->install();
    }
    /**
     * Execute every migration whose version exceeds the stored version.
     *
     * Acquires a transient-based lock to prevent two requests from running
     * migrations simultaneously (e.g. activation + admin_init race).
     *
     * @return int Number of migrations executed, or -1 if the lock was held.
     */
    public function run_pending_migrations(): int
    {
        if (!$this->needs_upgrade()) {
            return 0;
        }
        if (!\AmeliaStay\Infrastructure\Persistence\Schema\SchemaLock::acquire()) {
            return -1;
        }
        try {
            $current = $this->get_current_version();
            $executed = 0;
            if ($current < \AmeliaStay\Infrastructure\Persistence\Schema\CanonicalSchema::VERSION) {
                $this->install_baseline();
                $current = \AmeliaStay\Infrastructure\Persistence\Schema\CanonicalSchema::VERSION;
                ++$executed;
            }
            \ksort($this->migrations);
            foreach ($this->migrations as $version => $class) {
                if ($version <= $current) {
                    continue;
                }
                (new $class())->up();
                \update_option(self::OPTION_SCHEMA_VERSION, $version, \true);
                ++$executed;
            }
            return $executed;
        } finally {
            \AmeliaStay\Infrastructure\Persistence\Schema\SchemaLock::release();
        }
    }
    /**
     * Remove the final schema in dependency order, with the tables of modules, installed or not.
     *
     * Tables are dropped by name, never by prefix: another site in the same database may have a
     * prefix that begins with this one's.
     *
     * @throws \RuntimeException When cleanup fails.
     */
    public function drop_all_tables(): void
    {
        global $wpdb;
        foreach (array_merge(self::DROPPED_FIRST, \AmeliaStay\Infrastructure\Persistence\Schema\ModuleTables::NAMES) as $table) {
            if (!DatabaseEngine::drop_table($wpdb, $wpdb->prefix . 'amst_' . $table)) {
                throw new \RuntimeException('Could not drop an Amelia Stay table.');
            }
        }
        (new \AmeliaStay\Infrastructure\Persistence\Schema\CanonicalSchema())->drop();
    }
    /**
     * Delete every wp_options row owned by this plugin.
     */
    public static function delete_all_options(): void
    {
        foreach (self::get_all_option_keys() as $key) {
            \delete_option($key);
        }
    }
    /**
     * The named option keys this plugin writes to wp_options.
     *
     * Uninstall removes them only when the site opted into data deletion; runtime
     * rows with generated names (locks, rate-limiter buckets, transients) are
     * listed in {@see \AmeliaStay\Infrastructure\WP\Uninstall\PluginDataInventory}.
     *
     * @return string[]
     */
    public static function get_all_option_keys(): array
    {
        return array_merge(array(
            self::OPTION_SCHEMA_VERSION,
            self::OPTION_LEGACY_SCHEMA_VERSION,
            self::OPTION_INSTALLING,
            \AmeliaStay\Infrastructure\Persistence\Schema\ModuleSchemaManager::OPTION,
            self::LOCK_KEY,
            'ameliastay_version',
            'ameliastay_installed_at',
            PluginSettings::OPTION_KEY,
            BookingPage::OPTION,
            Plugin::PII_ENCRYPTION_KEY_OPTION,
            PiiKeyAlert::OPTION,
            GuestPiiKeyInspector::CHECK_OPTION,
            AccessBootstrap::VERSION_OPTION,
            'ameliastay_payment_ledger_migration',
            'ameliastay_payment_currency_mismatches',
            'ameliastay_gateway_currency_aligned',
            // AI setup state, including the installation token and plan signing secret.
            WpAiSetupStorage::OPTION,
            // Id of the store product that stands for a reservation (AMST-400). The product itself stays: orders reference it.
            \AmeliaStay\Infrastructure\Persistence\Payment\StorePaymentKeys::RESERVATION_PRODUCT,
        ), TaskRegistry::scheduler_option_keys());
    }
}
