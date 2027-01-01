<?php

/**
 * Feature service.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Feature\Service;

defined( 'ABSPATH' ) || exit;

/**
 * The features of the registered modules, and the site setting that switches each of them off.
 *
 * A feature exists here because a module registered it. Every other key is unknown: it is not
 * listed, it is not on, and a value stored for it is neither read nor changed.
 */
final class FeatureService
{
    /**
     * Site setting of every registered feature.
     *
     * @var array<string, bool>
     */
    private array $settings = array();
    /**
     * Constructor.
     *
     * @param string[]            $features Features of the registered modules.
     * @param array<string, bool> $settings Stored site settings; a feature without one is on.
     */
    public function __construct(array $features = array(), array $settings = array())
    {
        foreach ($features as $feature) {
            $this->settings[$feature] = $settings[$feature] ?? \true;
        }
    }
    /**
     * Whether a module registered the feature and its site setting is on.
     *
     * @param string $feature Feature key.
     */
    public function is_enabled(string $feature): bool
    {
        return $this->settings[$feature] ?? \false;
    }
    /**
     * Whether a module registered the feature.
     *
     * @param string $feature Feature key.
     */
    public function is_available(string $feature): bool
    {
        return isset($this->settings[$feature]);
    }
    /**
     * Change the site setting of a registered feature for this request.
     *
     * @param string $feature Feature key.
     * @param bool   $enabled Site setting.
     */
    public function set_setting(string $feature, bool $enabled): void
    {
        if ($this->is_available($feature)) {
            $this->settings[$feature] = $enabled;
        }
    }
    /**
     * Whether each registered feature is on.
     *
     * @return array<string, bool>
     */
    public function to_array(): array
    {
        return $this->settings;
    }
    /**
     * Registered features.
     *
     * @return array<string, bool>
     */
    public function availability_to_array(): array
    {
        return \array_fill_keys(\array_keys($this->settings), \true);
    }
    /**
     * Site settings of the registered features.
     *
     * @return array<string, bool>
     */
    public function settings_to_array(): array
    {
        return $this->settings;
    }
    /**
     * No effect.
     *
     * @deprecated 1.2 Kept for Amelia Stay Pro 1.0 and 1.1, which call it on every request; removed in 2.0.
     *
     * @param iterable $features Ignored.
     */
    public function set_available_many(iterable $features): void
    {
        unset($features);
    }
    /**
     * No effect.
     *
     * @deprecated 1.2 Kept for Amelia Stay Pro 1.0 and 1.1, which call it on every request; removed in 2.0.
     *
     * @param iterable $features Ignored.
     */
    public function set_unavailable_many(iterable $features): void
    {
        unset($features);
    }
}
