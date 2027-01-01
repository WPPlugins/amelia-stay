<?php

/**
 * Option names and readers for `wp_options` (non-autoloaded where possible).
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Options;

defined( 'ABSPATH' ) || exit;

/**
 * Central option keys; values are read at runtime, not cached in constants.
 */
final class PluginOptions
{
    /**
     * Languages available for guest communications.
     *
     * Currently this mirrors the selected WordPress locale. When Amelia Stay
     * gets its own language settings, merge those configured locales here.
     *
     * @return array{default_language:string,languages:list<array{code:string,label:string}>}
     */
    public static function guest_communication_languages(): array
    {
        $locale = self::normalize_locale((string) \get_locale());
        return array('default_language' => $locale, 'languages' => array(array('code' => $locale, 'label' => self::language_label($locale))));
    }
    /**
     * Normalize WordPress locale codes for API responses.
     *
     * @param string $locale Locale code.
     */
    private static function normalize_locale(string $locale): string
    {
        $locale = \trim($locale);
        return '' !== $locale ? $locale : 'en_US';
    }
    /**
     * Human-readable language label for a locale.
     *
     * @param string $locale Locale code.
     */
    private static function language_label(string $locale): string
    {
        $translations = \function_exists('wp_get_available_translations') ? \wp_get_available_translations() : array();
        if (isset($translations[$locale]) && \is_array($translations[$locale])) {
            $translation = $translations[$locale];
            $native_name = isset($translation['native_name']) ? \trim((string) $translation['native_name']) : '';
            if ('' !== $native_name) {
                return $native_name;
            }
            $english_name = isset($translation['english_name']) ? \trim((string) $translation['english_name']) : '';
            if ('' !== $english_name) {
                return $english_name;
            }
        }
        if ('en_US' === $locale) {
            return \__('English (United States)', 'amelia-stay');
        }
        return '';
    }
}
