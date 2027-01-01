<?php

/**
 * Optional module contract: database tables of the module and its columns in core tables.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Module;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\Persistence\Schema\ModuleSchemaInterface;
/** Core creates the tables and columns, after its own, before it uses anything the module contributes. */
interface SchemaProviderInterface
{
    /** Version of the tables and columns, from 1. Raise it when they change, so that every site checks them again. */
    public function get_schema_version(): int;
    /**
     * The module's tables, parents before children, and its columns in core tables. The names of the
     * tables also belong in {@see \AmeliaStay\Infrastructure\Persistence\Schema\ModuleTables::NAMES}.
     *
     * @return list<class-string<ModuleSchemaInterface>>
     */
    public function get_schema_tables(): array;
}
