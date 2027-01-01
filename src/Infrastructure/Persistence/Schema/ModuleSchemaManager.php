<?php

/**
 * Tables of the optional modules, and their columns in core tables.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Persistence\Schema;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\Module\ProModuleInterface;
use AmeliaStay\Infrastructure\Module\SchemaProviderInterface;
use Throwable;
/**
 * Creates the tables and columns of the registered modules on the current site and remembers which
 * version of them it has. One option read is all it costs a request on a site that has them.
 */
final class ModuleSchemaManager
{
    /** Installed table versions, keyed by the module's feature. */
    public const OPTION = 'ameliastay_module_schema_versions';
    /**
     * Modules whose tables this site may lack.
     *
     * @param ProModuleInterface[] $modules Registered modules.
     * @return list<ProModuleInterface&SchemaProviderInterface>
     */
    public function pending(array $modules): array
    {
        $installed = $this->installed();
        $pending = array();
        foreach ($modules as $module) {
            if ($module instanceof SchemaProviderInterface && ($installed[$module->feature()] ?? 0) < $module->get_schema_version()) {
                $pending[] = $module;
            }
        }
        return $pending;
    }
    /**
     * Bring the tables of the modules into place.
     *
     * Tables that are complete already, as after an update from a version that created them itself,
     * are only read, so requests that run at the same time all keep their modules.
     *
     * @param array<ProModuleInterface&SchemaProviderInterface> $pending Modules from {@see self::pending()}.
     * @return array{failed:array<class-string,string>,locked:list<class-string>} Error messages of the
     *               modules whose tables failed, and the modules another request is working on.
     */
    public function install(array $pending): array
    {
        global $wpdb;
        $previous = $wpdb->suppress_errors();
        try {
            $ready = array();
            $missing = array();
            foreach ($pending as $module) {
                if ($this->is_usable($module)) {
                    $ready[] = $module;
                } else {
                    $missing[] = $module;
                }
            }
            $this->remember($ready);
            return $this->create_missing($missing);
        } finally {
            $wpdb->suppress_errors($previous);
        }
    }
    /**
     * Create tables under the lock that core's own schema changes take.
     *
     * @param array<ProModuleInterface&SchemaProviderInterface> $missing Modules without complete tables.
     * @return array{failed:array<class-string,string>,locked:list<class-string>}
     */
    private function create_missing(array $missing): array
    {
        $result = array('failed' => array(), 'locked' => array());
        if (array() === $missing) {
            return $result;
        }
        if (!\AmeliaStay\Infrastructure\Persistence\Schema\SchemaLock::acquire()) {
            $result['locked'] = \array_map('get_class', $missing);
            return $result;
        }
        try {
            foreach ($missing as $module) {
                try {
                    foreach ($module->get_schema_tables() as $table) {
                        (new $table())->ensure();
                    }
                    $this->remember(array($module));
                } catch (Throwable $exception) {
                    $result['failed'][\get_class($module)] = $exception->getMessage();
                }
            }
        } finally {
            \AmeliaStay\Infrastructure\Persistence\Schema\SchemaLock::release();
        }
        return $result;
    }
    /**
     * Whether every table of the module is complete.
     *
     * @param SchemaProviderInterface $module Module.
     */
    private function is_usable(SchemaProviderInterface $module): bool
    {
        foreach ($module->get_schema_tables() as $table) {
            if (!(new $table())->is_usable()) {
                return \false;
            }
        }
        return \true;
    }
    /**
     * Store the table versions of these modules next to those of the others.
     *
     * @param array<ProModuleInterface&SchemaProviderInterface> $modules Modules whose tables are complete.
     */
    private function remember(array $modules): void
    {
        if (array() === $modules) {
            return;
        }
        $installed = $this->installed();
        foreach ($modules as $module) {
            $installed[$module->feature()] = $module->get_schema_version();
        }
        \update_option(self::OPTION, $installed, \true);
    }
    /**
     * Stored versions.
     *
     * @return array<string,int>
     */
    private function installed(): array
    {
        $stored = \get_option(self::OPTION, array());
        return \is_array($stored) ? \array_map('intval', $stored) : array();
    }
}
