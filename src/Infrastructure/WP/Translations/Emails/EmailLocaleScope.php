<?php

/**
 * Exception-safe locale scopes for site emails and English source definitions.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Translations\Emails;

defined( 'ABSPATH' ) || exit;

/** Follows WordPress site-email locale selection, including an outer locale switch. */
final class EmailLocaleScope
{
    /**
     * Execute in the locale read on entry, or an explicit source locale.
     *
     * @template T
     * @param callable(): T $callback Scoped work.
     * @param string|null   $locale Explicit source locale, otherwise get_locale().
     * @return T
     */
    public static function run(callable $callback, ?string $locale = null)
    {
        $switched = \switch_to_locale($locale ?? \get_locale());
        try {
            return $callback();
        } finally {
            if ($switched) {
                \restore_previous_locale();
            }
        }
    }
}
