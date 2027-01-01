<?php

/**
 * Core and Pro compatibility handshake.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Module;

defined( 'ABSPATH' ) || exit;

/** One result shared by module registration, notices and dist readers. */
final class ProCompatibility
{
    /** First Pro release whose modules use the current module API (ProBuildManifest::MODULE_API). */
    public const MINIMUM_PRO_VERSION = '1.3.1';
    /**
     * Active Pro's canonical directory, if any.
     *
     * @var string|null
     */
    private ?string $directory;
    /**
     * Result: none, legacy, accepted or incompatible.
     *
     * @var string
     */
    private string $result = 'none';
    /**
     * Update code for legacy Pro or an incompatible manifest.
     *
     * @var string|null
     */
    private ?string $reason = null;
    /**
     * Whether an otherwise accepted Pro was built for an older module API.
     *
     * @var bool
     */
    private bool $outdated_modules = \false;
    /**
     * Evaluate the active installation once for the current blog.
     *
     * @param string|null $core_version Core version override for tests.
     * @param string|null $plugin_directory Pro directory override; empty means no Pro.
     */
    public function __construct(?string $core_version = null, ?string $plugin_directory = null)
    {
        $this->directory = $plugin_directory ?? \AmeliaStay\Infrastructure\Module\ActiveProPlugin::directory();
        if (null === $this->directory || '' === $this->directory) {
            $this->directory = null;
            return;
        }
        $manifest_path = $this->directory . '/' . \AmeliaStay\Infrastructure\Module\ProBuildManifest::PATH;
        if (!\file_exists($manifest_path)) {
            $this->result = 'legacy';
            $this->reason = 'update_pro';
            return;
        }
        $manifest = \AmeliaStay\Infrastructure\Module\ProBuildManifest::read($manifest_path);
        $core = \AmeliaStay\Infrastructure\Module\ProBuildManifest::version_parts($core_version ?? \AMELIA_STAY_VERSION);
        $built = null === $manifest ? null : \AmeliaStay\Infrastructure\Module\ProBuildManifest::version_parts($manifest->core_version());
        $this->evaluate($core, $built);
        if ('accepted' === $this->result && null !== $manifest && $manifest->module_api() < \AmeliaStay\Infrastructure\Module\ProBuildManifest::MODULE_API) {
            // Modules built for an older module API (Pro 1.3.0 and older) do not fit this core: loading them could fail or register removed modules.
            $this->result = 'incompatible';
            $this->reason = 'update_pro';
            $this->outdated_modules = \true;
        }
    }
    /** Explicit compatibility result for PHP consumers. */
    public function status(): string
    {
        return $this->result;
    }
    /** Compatibility allows registration; provenance still decides where modules may come from. */
    public function allows_modules(): bool
    {
        return 'incompatible' !== $this->result;
    }
    /** Update target for legacy/incompatible Pro; null for none/accepted. Not a module rejection flag. */
    public function rejection_reason(): ?string
    {
        return $this->reason;
    }
    /**
     * Apply the handshake after all dist filters, so a later filter cannot bypass it.
     *
     * Manifest-less Pro uses core bundles and requests a Pro update.
     *
     * @param string $filtered Filter-selected dist path.
     * @param string $fallback Core dist path.
     */
    public function asset_dist_path(string $filtered, string $fallback): string
    {
        if ('incompatible' === $this->result || 'legacy' === $this->result) {
            return $fallback;
        }
        if ('accepted' !== $this->result || $filtered === $fallback) {
            return $filtered;
        }
        return \AmeliaStay\Infrastructure\Module\ProModuleProvenance::contains((string) $this->directory, $filtered) ? $filtered : $fallback;
    }
    /** Render a dismissible update notice only for administrators. */
    public function render_notice(): void
    {
        if (null === $this->reason || !\current_user_can('manage_options')) {
            return;
        }
        $message = 'update_core' === $this->reason ? \__('Update Amelia Stay to use this version of Amelia Stay Pro.', 'amelia-stay') : \__('Update Amelia Stay Pro to use it with this version of Amelia Stay.', 'amelia-stay');
        if ($this->outdated_modules) {
            $message = \sprintf(
                /* translators: 1: name and version of the installed add-on, e.g. Amelia Stay Pro 1.3.0. 2: lowest version of it that works with this version of Amelia Stay, e.g. 1.3.1. */
                \__('%1$s is not compatible with this version of Amelia Stay. Update it to %2$s or later.', 'amelia-stay'),
                \trim('Amelia Stay Pro ' . (\defined('AMELIA_STAY_PRO_VERSION') ? (string) \constant('AMELIA_STAY_PRO_VERSION') : '')),
                self::MINIMUM_PRO_VERSION
            );
        }
        echo '<div class="notice notice-warning is-dismissible"><p>' . \esc_html($message) . '</p></div>';
    }
    /**
     * Apply D20 within one major version; a major boundary has no previous minor contract.
     *
     * @param array{int, int}|null $core Installed core major/minor.
     * @param array{int, int}|null $built Pro build's core major/minor.
     */
    private function evaluate(?array $core, ?array $built): void
    {
        $this->result = 'incompatible';
        $this->reason = 'update_pro';
        if (null === $core || null === $built) {
            return;
        }
        if ($built[0] > $core[0] || $built[0] === $core[0] && $built[1] > $core[1]) {
            $this->reason = 'update_core';
            return;
        }
        if ($built[0] === $core[0] && $built[1] >= $core[1] - 1) {
            $this->result = 'accepted';
            $this->reason = null;
        }
    }
}
