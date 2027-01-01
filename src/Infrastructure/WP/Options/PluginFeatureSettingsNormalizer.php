<?php

/**
 * Feature setting normalization helpers.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Options;

defined( 'ABSPATH' ) || exit;

/**
 * Normalizes the switches of module features stored inside the plugin settings JSON.
 *
 * Keys belong to the modules. A stored switch stays as it is while its module is not registered;
 * only {@see \AmeliaStay\Application\Feature\Service\FeatureService} decides which ones are read.
 */
final class PluginFeatureSettingsNormalizer
{
    /**
     * Normalize stored switches.
     *
     * @param mixed $input Raw feature settings.
     * @return array<string, array{enabled: bool}>
     */
    public static function normalize($input): array
    {
        $settings = array();
        foreach (\is_array($input) ? $input : array() as $feature => $setting) {
            if (\is_string($feature) && 1 === \preg_match('/^[A-Z][A-Z0-9_]*$/D', $feature) && \is_array($setting) && \array_key_exists('enabled', $setting)) {
                $settings[$feature] = array('enabled' => \AmeliaStay\Infrastructure\WP\Options\PluginSettingsNormalizer::coerce_bool($setting['enabled']));
            }
        }
        return $settings;
    }
    /**
     * Convert stored switches into a boolean map.
     *
     * @param mixed $settings Raw feature settings.
     * @return array<string, bool>
     */
    public static function to_bool_map($settings): array
    {
        return \array_map(static fn(array $setting): bool => $setting['enabled'], self::normalize($settings));
    }
}
