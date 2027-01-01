<?php

/**
 * Settings fields registered by the modules accepted on the current blog.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Options;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\Container\ContainerFactory;
use AmeliaStay\Infrastructure\Module\SettingsFieldProviderInterface;
/**
 * The plugin's own settings are listed by {@see PluginSettingsNormalizer::defaults()} and
 * {@see PluginSettingsSections}; this registry adds the keys modules own. A key no accepted module
 * registers is not read, validated or output: its stored value stays in the JSON as it is, so it
 * is there again when the module comes back.
 */
final class PluginSettingsFields
{
    /**
     * Registered fields by key, in module order. A module cannot take over a core key.
     *
     * @return array<string, PluginSettingsField>
     */
    public static function registered(): array
    {
        $core = \AmeliaStay\Infrastructure\WP\Options\PluginSettingsNormalizer::defaults();
        $fields = array();
        foreach (ContainerFactory::get_module_registry()->all() as $module) {
            if (!$module instanceof SettingsFieldProviderInterface) {
                continue;
            }
            foreach ($module->settings_fields() as $field) {
                if (!\array_key_exists($field->key, $core) && !isset($fields[$field->key])) {
                    $fields[$field->key] = $field;
                }
            }
        }
        return $fields;
    }
    /**
     * Registered field of one key, or null.
     *
     * @param string $key Settings key.
     */
    public static function get(string $key): ?\AmeliaStay\Infrastructure\WP\Options\PluginSettingsField
    {
        return self::registered()[$key] ?? null;
    }
    /**
     * Registered fields returned and written by one section of the admin settings REST.
     *
     * @param string $section Section name.
     * @return array<string, PluginSettingsField>
     */
    public static function for_section(string $section): array
    {
        return \array_filter(self::registered(), static fn(\AmeliaStay\Infrastructure\WP\Options\PluginSettingsField $field): bool => $section === $field->section);
    }
    /**
     * Registered defaults by key.
     *
     * @return array<string, mixed>
     */
    public static function defaults(): array
    {
        return \array_map(static fn(\AmeliaStay\Infrastructure\WP\Options\PluginSettingsField $field) => $field->fallback, self::registered());
    }
    /**
     * Normalize the registered keys of a merged settings array; every other key is kept as it is.
     *
     * @param array<string, mixed> $settings Merged settings.
     * @return array<string, mixed>
     */
    public static function normalize(array $settings): array
    {
        foreach (self::registered() as $key => $field) {
            $settings[$key] = $field->normalize(\array_key_exists($key, $settings) ? $settings[$key] : $field->fallback);
        }
        return $settings;
    }
    /**
     * Sanitize the registered keys of a written fragment; keys no module registers are dropped.
     *
     * @param array<string, mixed> $input Raw fragment.
     * @return array<string, mixed>
     */
    public static function sanitize_fragment(array $input): array
    {
        $out = array();
        foreach (self::registered() as $key => $field) {
            if (\array_key_exists($key, $input)) {
                $out[$key] = $field->normalize($input[$key]);
            }
        }
        return $out;
    }
    /**
     * Overrides of the registered fields that have one, by key.
     *
     * @return array<string, mixed>
     */
    public static function overrides(): array
    {
        $out = array();
        foreach (self::registered() as $key => $field) {
            if ($field->has_override()) {
                $out[$key] = $field->override();
            }
        }
        return $out;
    }
}
