<?php

/**
 * Shared read/merge/write path for the consolidated plugin settings option.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Options;

defined( 'ABSPATH' ) || exit;

/**
 * Every writer of {@see PluginSettings::OPTION_KEY} that accepts a partial fragment
 * (Settings API sanitize callback, admin REST) goes through {@see merge_fragment()},
 * so the stored result cannot depend on the entry point.
 */
final class PluginSettingsStore
{
    /**
     * Current normalized settings array (defaults + stored) without persisting repairs.
     *
     * @return array<string, mixed>
     */
    public function read(): array
    {
        return self::merge_fragment(array());
    }
    /**
     * Persist a partial fragment merged over the stored values.
     *
     * @param array<string, mixed> $fragment Keys to change; everything else is kept.
     * @return array<string, mixed> Normalized full settings array as stored.
     */
    public function update(array $fragment): array
    {
        $normalized = self::merge_fragment($fragment);
        \update_option(\AmeliaStay\Infrastructure\WP\Options\PluginSettings::OPTION_KEY, (string) \wp_json_encode($normalized), \false);
        return $normalized;
    }
    /**
     * Merge a partial fragment over defaults and the stored values, then normalize.
     *
     * @param mixed $value Associative array, JSON string, or anything else (ignored).
     * @return array<string, mixed> Normalized full settings array (not persisted).
     */
    public static function merge_fragment($value): array
    {
        $prev = \AmeliaStay\Infrastructure\WP\Options\PluginSettingsNormalizer::decode_stored(\get_option(\AmeliaStay\Infrastructure\WP\Options\PluginSettings::OPTION_KEY, \false));
        $incoming = array();
        if (\is_array($value)) {
            $incoming = \AmeliaStay\Infrastructure\WP\Options\PluginSettingsNormalizer::sanitize_array_fragment($value);
        } elseif (\is_string($value) && '' !== $value) {
            $maybe = \json_decode($value, \true);
            if (\is_array($maybe)) {
                $incoming = \AmeliaStay\Infrastructure\WP\Options\PluginSettingsNormalizer::sanitize_array_fragment($maybe);
            }
        }
        return \AmeliaStay\Infrastructure\WP\Options\PluginSettingsNormalizer::normalize(\array_merge(\AmeliaStay\Infrastructure\WP\Options\PluginSettings::defaults(), $prev, $incoming));
    }
    /**
     * Keep the saved layouts of pages no module registers now, across settings writes.
     *
     * A module's page (calendar sync) is in {@see PluginPageColumnSettingsNormalizer::defaults()}
     * only while the module is registered. Its saved layout is copied from the stored option as it
     * is, never from a write, and is not output ({@see PluginPageColumnSettingsNormalizer::registered_pages()}).
     *
     * @param array<string,list<array<string,mixed>>> $pages Validated layouts of the registered pages.
     * @return array<string,list<array<string,mixed>>>
     */
    public static function with_retained_columns(array $pages): array
    {
        $stored = \AmeliaStay\Infrastructure\WP\Options\PluginSettingsNormalizer::decode_stored(\get_option(\AmeliaStay\Infrastructure\WP\Options\PluginSettings::OPTION_KEY, \false));
        $saved = \is_array($stored['page_column_settings'] ?? null) ? $stored['page_column_settings'] : array();
        foreach ($saved as $page => $columns) {
            if (\is_string($page) && !isset($pages[$page]) && \is_array($columns)) {
                $pages[$page] = $columns;
            }
        }
        return $pages;
    }
}
