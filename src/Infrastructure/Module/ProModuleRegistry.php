<?php

/**
 * Validated, dependency-ordered optional modules.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Module;

defined( 'ABSPATH' ) || exit;

use AmeliaStayVendor\Psr\Log\LoggerInterface;
/** Holds one blog's accepted contributions, independently of service construction. */
final class ProModuleRegistry
{
    /**
     * @var ProModuleProvenance
     */
    private \AmeliaStay\Infrastructure\Module\ProModuleProvenance $provenance;
    /**
     * @var ProCompatibility
     */
    private \AmeliaStay\Infrastructure\Module\ProCompatibility $compatibility;
    /**
     * Candidate modules in registration order.
     *
     * @var array<class-string<ProModuleInterface>,ProModuleInterface>
     */
    private array $modules = array();
    /**
     * Rejections retained until the logger is available.
     *
     * @var array<string,string>
     */
    private array $rejections = array();
    /**
     * Request-wide deduplication survives a blog/container reset.
     *
     * @var array<string,true>
     */
    private static array $logged = array();
    /**
     * Constructor.
     *
     * @param ProModuleProvenance $provenance Active plugin location policy.
     * @param ProCompatibility    $compatibility Core/Pro version policy.
     */
    public function __construct(\AmeliaStay\Infrastructure\Module\ProModuleProvenance $provenance, \AmeliaStay\Infrastructure\Module\ProCompatibility $compatibility)
    {
        $this->provenance = $provenance;
        $this->compatibility = $compatibility;
    }
    /**
     * Whether the active Pro passed the handshake, before its listener autoloads module classes.
     *
     * Source opt-in uses register() separately; none and legacy are not accepted Pro builds.
     */
    public function accepts_modules(): bool
    {
        return 'accepted' === $this->compatibility->status();
    }
    /**
     * Request the development-only opt-in for this checkout, guarded by provenance.
     *
     * @param string $directory Source directory containing development modules.
     */
    public function allow_source_directory(string $directory): void
    {
        $this->provenance->allow_source_directory($directory);
    }
    /**
     * Queue a module whose provenance and compatibility are accepted.
     *
     * Dependencies are checked after all listeners have registered, not in hook order.
     *
     * @param ProModuleInterface $module Candidate module.
     */
    public function register(\AmeliaStay\Infrastructure\Module\ProModuleInterface $module): void
    {
        $class = \get_class($module);
        if (!$this->provenance->accepts($module)) {
            $this->rejections[$class] = 'Module class is outside the active Pro plugin directory.';
            return;
        }
        if (!$this->compatibility->allows_modules()) {
            $this->rejections[$class] = $this->compatibility->rejection_reason() ?? 'Pro is incompatible with core.';
            return;
        }
        $this->modules[$class] = $module;
    }
    /**
     * Leave out an accepted module that cannot work on this site, and the modules that need it.
     *
     * @param string $module_class Module class.
     * @param string $reason       Reason for the log.
     */
    public function refuse(string $module_class, string $reason): void
    {
        unset($this->modules[$module_class]);
        $this->rejections[$module_class] = $reason;
    }
    /**
     * Resolve dependency order without constructing services.
     *
     * Missing dependencies and cycles cannot leak contributions into core readers.
     *
     * @return list<ProModuleInterface>
     */
    public function all(): array
    {
        $accepted = array();
        $pending = $this->modules;
        do {
            $before = \count($pending);
            foreach ($pending as $class => $module) {
                if (array() !== \array_diff($module->depends_on(), \array_keys($accepted))) {
                    continue;
                }
                $accepted[$class] = $module;
                unset($pending[$class], $this->rejections[$class]);
            }
            $remaining = \count($pending);
        } while ($remaining < $before);
        foreach ($pending as $class => $module) {
            $this->rejections[$class] = 'Module dependency is missing, rejected, or cyclic: ' . \implode(', ', $module->depends_on());
        }
        return \array_values($accepted);
    }
    /**
     * Features the accepted modules add.
     *
     * @return list<string>
     */
    public function features(): array
    {
        return \array_map(static fn(\AmeliaStay\Infrastructure\Module\ProModuleInterface $module): string => $module->feature(), $this->all());
    }
    /** Whether boot has rejected any module. */
    public function has_rejections(): bool
    {
        return array() !== $this->rejections;
    }
    /**
     * Log each module/reason once per request, including across blog switches.
     *
     * @param LoggerInterface $logger Logger available after core definitions are installed.
     */
    public function report_rejections(LoggerInterface $logger): void
    {
        foreach ($this->rejections as $class => $reason) {
            $key = $class . ':' . $reason;
            if (isset(self::$logged[$key])) {
                continue;
            }
            self::$logged[$key] = \true;
            $logger->warning('Amelia Stay rejected a Pro module.', array('module' => $class, 'reason' => $reason));
        }
    }
}
