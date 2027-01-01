<?php

/**
 * Shared translation helpers.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\WP\Translations;

defined( 'ABSPATH' ) || exit;

/**
 * Provides safe checks around WordPress translation availability.
 */
final class TranslationSupport
{
    /** Locale for browser display, including the script used by our Serbian catalog. */
    public static function display_locale(): string
    {
        $locale = (string) \determine_locale();
        return 'sr_RS' === $locale ? 'sr-Latn-RS' : $locale;
    }
    /**
     * Whether WordPress textdomains are ready for translation calls.
     */
    public static function can_translate(): bool
    {
        return \function_exists('did_action') && \function_exists('__') && 0 < \did_action('init');
    }
}
