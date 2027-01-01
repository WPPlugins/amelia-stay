<?php

/**
 * Pro build compatibility metadata.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Module;

defined( 'ABSPATH' ) || exit;

/** Validated compatibility and module entry points for the Pro artifact. */
final class ProBuildManifest
{
    /** Relative path inside the Pro ZIP, shared with the P0.6 producer. */
    public const PATH = 'modules/build-manifest.json';
    /**
     * Module API this core loads. Raised when an older Pro artifact can no longer run on this core;
     * an artifact built for another number is not loaded. A manifest without `module_api` counts as 1.
     */
    public const MODULE_API = 3;
    /**
     * Core source version used by the build.
     *
     * @var string
     */
    private string $core_version;
    /**
     * Module entry classes shipped by this artifact.
     *
     * @var list<string>
     */
    private array $modules;
    /**
     * Module API the shipped module code was built for.
     *
     * @var int
     */
    private int $module_api;
    /**
     * Store validated build metadata.
     *
     * @param string $core_version Core source version.
     * @param array  $modules Module entry classes.
     * @param int    $module_api Module API of the build.
     * @phpstan-param list<string> $modules
     */
    private function __construct(string $core_version, array $modules, int $module_api)
    {
        $this->core_version = $core_version;
        $this->modules = $modules;
        $this->module_api = $module_api;
    }
    /** Module API the build's module code was written for; 1 when the manifest predates the field. */
    public function module_api(): int
    {
        return $this->module_api;
    }
    /** Return the immutable source version recorded by the build. */
    public function core_version(): string
    {
        return $this->core_version;
    }
    /**
     * Return validated module entry classes without autoloading any class.
     *
     * @return list<string>
     */
    public function modules(): array
    {
        return $this->modules;
    }
    /**
     * Read a manifest; malformed or unreadable files are never legacy Pro.
     *
     * @param string $path Manifest path.
     */
    public static function read(string $path): ?self
    {
        $contents = self::contents($path);
        if (null === $contents) {
            return null;
        }
        $data = \json_decode($contents);
        if (!$data instanceof \stdClass || !\is_string($data->core_version ?? null) || null === self::version_parts($data->core_version)) {
            return null;
        }
        if (!\is_array($data->modules ?? null)) {
            return null;
        }
        foreach ($data->modules as $module) {
            if (!\is_string($module)) {
                return null;
            }
        }
        $module_api = self::module_api_of($data);
        if (null === $module_api) {
            return null;
        }
        return new self($data->core_version, $data->modules, $module_api);
    }
    /**
     * Module API of decoded manifest data: 1 when absent, null when not a positive integer.
     *
     * @param \stdClass $data Decoded manifest.
     */
    private static function module_api_of(\stdClass $data): ?int
    {
        $module_api = \property_exists($data, 'module_api') ? $data->module_api : 1;
        return \is_int($module_api) && $module_api >= 1 ? $module_api : null;
    }
    /**
     * Read the manifest file, or null when it is missing or cannot be opened or read.
     *
     * @param string $path Manifest path.
     */
    private static function contents(string $path): ?string
    {
        if (!\is_readable($path) || !\is_file($path)) {
            return null;
        }
        try {
            $file = new \SplFileObject($path);
            return (string) $file->fread(\max(1, $file->getSize()));
        } catch (\RuntimeException|\LogicException $exception) {
            // The file can vanish or become unreadable after the checks above.
            unset($exception);
            return null;
        }
    }
    /**
     * Parse a release version; patches and prerelease suffixes do not change the minor window.
     *
     * @param string $version Release version.
     * @return array{int, int}|null
     */
    public static function version_parts(string $version): ?array
    {
        if (1 !== \preg_match('/^(0|[1-9][0-9]*)\.(0|[1-9][0-9]*)\.(0|[1-9][0-9]*)(?:[-+][0-9A-Za-z.+-]+)?$/D', $version, $matches)) {
            return null;
        }
        return array((int) $matches[1], (int) $matches[2]);
    }
}
