<?php

/**
 * Module origin checks.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Module;

defined( 'ABSPATH' ) || exit;

/**
 * Accepts module classes from the active Pro installation.
 *
 * This is not a security boundary: anyone with the GPL source can edit it.
 * Only a local/development source checkout can opt its own source directory in;
 * the unshipped development mu-plugin requests that opt-in. Canonical paths prevent sibling and symlink escapes.
 */
final class ProModuleProvenance
{
    /**
     * Canonical Pro installation directory.
     *
     * @var string|null
     */
    private ?string $directory;
    /** Explicit source roots supplied by the development mu-plugin.
     *
     * @var list<string>
     */
    private array $source_directories = array();
    /**
     * Resolve the installation for this blog.
     *
     * @param string|null $plugin_directory Optional explicit directory for tests.
     */
    public function __construct(?string $plugin_directory = null)
    {
        $this->directory = $plugin_directory ?? \AmeliaStay\Infrastructure\Module\ActiveProPlugin::directory();
    }
    /**
     * Opt only the canonical core source checkout in on local/development sites.
     *
     * @param string $directory Source directory.
     */
    public function allow_source_directory(string $directory): void
    {
        if (!\in_array(\wp_get_environment_type(), array('local', 'development'), \true) || !\is_file(\AMELIA_STAY_PATH . '/composer.json')) {
            return;
        }
        $source = \realpath(\AMELIA_STAY_PATH . '/src');
        if (\false !== $source && \realpath($directory) === $source) {
            $this->source_directories = array($source);
        }
    }
    /**
     * Check the class declaration, not a caller-supplied path or namespace.
     *
     * @param object $module Module instance.
     */
    public function accepts(object $module): bool
    {
        $file = (new \ReflectionClass($module))->getFileName();
        if (\false === $file) {
            return \false;
        }
        foreach (\array_merge(array((string) $this->directory), $this->source_directories) as $directory) {
            if (self::contains($directory, $file)) {
                return \true;
            }
        }
        return \false;
    }
    /**
     * Test canonical containment with a path-separator boundary.
     *
     * @param string $directory Allowed directory.
     * @param string $path Candidate file or directory.
     */
    public static function contains(string $directory, string $path): bool
    {
        if ('' === $directory || '' === $path) {
            return \false;
        }
        $root = \realpath($directory);
        $candidate = \realpath($path);
        return \false !== $root && \false !== $candidate && strncmp($candidate, $root . \DIRECTORY_SEPARATOR, strlen($root . \DIRECTORY_SEPARATOR)) === 0;
    }
}
