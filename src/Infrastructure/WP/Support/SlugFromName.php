<?php

/**
 * Slugs derived from display names.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Support;

defined( 'ABSPATH' ) || exit;

/**
 * Turns a display name into the ASCII slug the domain validators accept
 * (`^[a-z0-9]+(-[a-z0-9]+)*$`, or joined with `_` for the amenity catalog).
 *
 * `sanitize_title()` alone is not enough: it percent-encodes every letter `remove_accents()` does
 * not know ("Вила Јадран" becomes "%d0%b2…"), which the validators reject. Here Latin accents go
 * through `remove_accents()`, Cyrillic letters through a small transliteration map, whatever is
 * still not ASCII is dropped, and a name with nothing left (Greek, CJK, symbols) gets the
 * caller's default.
 */
final class SlugFromName
{
    /**
     * Lower-case Cyrillic letters (Serbian, Macedonian, Russian, Ukrainian, Belarusian) to Latin.
     *
     * @var array<string,string>
     */
    private const CYRILLIC = array('а' => 'a', 'б' => 'b', 'в' => 'v', 'г' => 'g', 'д' => 'd', 'ђ' => 'dj', 'е' => 'e', 'ж' => 'z', 'з' => 'z', 'и' => 'i', 'ј' => 'j', 'к' => 'k', 'л' => 'l', 'љ' => 'lj', 'м' => 'm', 'н' => 'n', 'њ' => 'nj', 'о' => 'o', 'п' => 'p', 'р' => 'r', 'с' => 's', 'т' => 't', 'ћ' => 'c', 'у' => 'u', 'ф' => 'f', 'х' => 'h', 'ц' => 'c', 'ч' => 'c', 'џ' => 'dz', 'ш' => 's', 'ѓ' => 'g', 'ќ' => 'k', 'ѕ' => 'dz', 'ё' => 'e', 'й' => 'j', 'щ' => 'sch', 'ъ' => '', 'ы' => 'y', 'ь' => '', 'э' => 'e', 'ю' => 'yu', 'я' => 'ya', 'і' => 'i', 'ї' => 'i', 'є' => 'e', 'ґ' => 'g', 'ў' => 'u');
    /**
     * `my-slug` for a name, or `$fallback` plus a hash of the name when nothing of the name survives.
     *
     * @param string $name     Display name.
     * @param string $fallback Slug for a name without ASCII letters or digits.
     */
    public static function dashed(string $name, string $fallback): string
    {
        return self::build($name, '-', $fallback);
    }
    /**
     * `my_slug` for a name (the amenity catalog's convention), or `$fallback` plus a hash of the name.
     *
     * @param string $name     Display name.
     * @param string $fallback Slug for a name without ASCII letters or digits.
     */
    public static function underscored(string $name, string $fallback): string
    {
        return self::build($name, '_', $fallback);
    }
    /**
     * Transliterate, lower-case and keep the `[a-z0-9]` runs joined by the separator.
     *
     * @param string $name      Display name.
     * @param string $separator Joins the runs.
     * @param string $fallback  Slug when nothing is left.
     */
    private static function build(string $name, string $separator, string $fallback): string
    {
        $ascii = \strtr(\mb_strtolower(\remove_accents($name), 'UTF-8'), self::CYRILLIC);
        $slug = \trim((string) \preg_replace('/[^a-z0-9]+/', $separator, $ascii), $separator);
        if ('' !== $slug) {
            return $slug;
        }
        // Nothing of the name survived (Greek, CJK, symbols): the fallback alone would give every
        // such name the same slug, so the name's own hash keeps different names apart.
        $name = \trim($name);
        return '' === $name ? $fallback : $fallback . $separator . \substr(\hash('sha256', $name), 0, 8);
    }
}
