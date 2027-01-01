<?php

/**
 * A part of the database that belongs to an optional module.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Persistence\Schema;

defined( 'ABSPATH' ) || exit;

/** A table of the module ({@see AbstractModuleTable}) or its columns in a core table ({@see AbstractModuleColumns}). */
interface ModuleSchemaInterface
{
    /** Whether the module can work with what is stored. Reads only. */
    public function is_usable(): bool;
    /**
     * Create what is missing and change nothing else. Can run again after it failed partway.
     *
     * @throws \RuntimeException When something is still missing afterwards.
     */
    public function ensure(): void;
}
