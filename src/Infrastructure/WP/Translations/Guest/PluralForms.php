<?php

/**
 * Gettext plural forms for the script module.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Translations\Guest;

defined( 'ABSPATH' ) || exit;

/** Sends translated forms and the site's gettext index function as a small lookup table. */
final class PluralForms
{
    /**
     * Plural indexes for counts 0 through 199.
     *
     * @param object|null $translations Optional translations object for deterministic tests.
     * @return list<int>
     */
    public static function index_table(?object $translations = null): array
    {
        $translations ??= \get_translations_for_domain('amelia-stay');
        $header = (string) ($translations->headers['Plural-Forms'] ?? '');
        if (1 !== \preg_match('/plural\s*=\s*([^;]+)/i', $header, $match)) {
            return \array_map(static fn(int $count): int => 1 === $count ? 0 : 1, \range(0, 199));
        }
        if (!\class_exists('\Plural_Forms')) {
            require_once \ABSPATH . 'wp-includes/pomo/plural-forms.php';
        }
        $rule = new \Plural_Forms($match[1]);
        return \array_map(static fn(int $count): int => (int) $rule->get($count), \range(0, 199));
    }
    /**
     * Translated forms, in gettext index order.
     *
     * @param list<int>|null $indexes Precomputed index table.
     * @return array<string, list<string>>
     */
    public static function messages(?array $indexes = null): array
    {
        $messages = self::sample_messages($indexes);
        $sources = \AmeliaStay\Infrastructure\WP\Translations\Guest\BookingPluralMessages::sources();
        foreach (self::untranslated_keys($messages) as $key) {
            $messages[$key] = array($sources[$key]['singular'], $sources[$key]['plural']);
        }
        return $messages;
    }
    /**
     * Messages whose source English needs the English count rule on the client.
     *
     * @param list<int>|null $indexes Precomputed index table.
     * @return list<string>
     */
    public static function english_keys(?array $indexes = null): array
    {
        return self::untranslated_keys(self::sample_messages($indexes));
    }
    /**
     * Find messages with no translated sample.
     *
     * @param array<string, list<string>> $messages Samples in gettext order.
     * @return list<string>
     */
    private static function untranslated_keys(array $messages): array
    {
        $keys = array();
        foreach (\AmeliaStay\Infrastructure\WP\Translations\Guest\BookingPluralMessages::sources() as $key => $source) {
            if (array() === \array_diff($messages[$key], array($source['singular'], $source['plural']))) {
                $keys[] = $key;
            }
        }
        return $keys;
    }
    /**
     * Translate at the smallest representative count for each locale index.
     *
     * @param list<int>|null $indexes Precomputed index table.
     * @return array<string, list<string>>
     */
    private static function sample_messages(?array $indexes): array
    {
        $indexes ??= self::index_table();
        $samples = array();
        foreach ($indexes as $count => $index) {
            $samples[$index] ??= $count;
        }
        \ksort($samples);
        $messages = array();
        foreach ($samples as $index => $count) {
            foreach (\AmeliaStay\Infrastructure\WP\Translations\Guest\BookingPluralMessages::for_count($count) as $key => $text) {
                $messages[$key][$index] = $text;
            }
        }
        return $messages;
    }
}
