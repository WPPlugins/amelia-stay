<?php

/**
 * Public catalog content for the accommodation page's first server paint.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Frontend;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\WP\Translations\Guest\BookingPluralMessages;
/** Formats immutable catalog content without waiting for the script module. */
final class AccommodationPageView
{
    /**
     * Build the selected type's public content.
     *
     * @param array<string, mixed> $form Validated form seed.
     * @return array<string, mixed>
     */
    public static function build(array $form): array
    {
        $catalog = $form['catalog'];
        $types = \array_column($catalog['accommodation_types'], null, 'id');
        $type = $types[$form['typeIds'][0]];
        $ids = \array_column($type['amenities'], 'id');
        return array('name' => $type['name'], 'description' => !empty($type['description']) ? $type['description'] : $type['short_description'] ?? '', 'photos' => $type['photos'], 'facts' => self::facts($type, $form['labels']), 'amenities' => \array_values(\array_filter($catalog['amenities'], static fn(array $item): bool => \in_array($item['id'], $ids, \true))), 'checkIn' => self::check_in($catalog['property'], $form['labels']), 'photoLabel' => self::plural('showAllPhotos', \count($type['photos'])));
    }
    /**
     * Facts in the header's guests, beds and size order.
     *
     * @param array<string, mixed> $type Selected catalog type.
     * @param array<string,string> $labels Translated labels.
     * @return array<string, string>
     */
    private static function facts(array $type, array $labels): array
    {
        $facts = array('users' => self::plural('upToGuests', (int) $type['max_occupancy']), 'bed-double' => self::beds($type['bed_configurations'][0]['beds'] ?? array()));
        $size = $type['size'] ?? null;
        if (null !== $size) {
            $facts['scaling'] = \str_replace('{value}', (string) $size['value'], $labels['sqft' === $size['unit'] ? 'sizeSqft' : 'sizeSqm']);
        }
        return \array_filter($facts);
    }
    /**
     * Gettext plurals for the first catalog bed configuration.
     *
     * @param list<array{type:string,count:int}> $beds Bed configuration.
     */
    private static function beds(array $beds): string
    {
        $keys = array('single' => 'bedSingle', 'double' => 'bedDouble', 'queen' => 'bedQueen', 'king' => 'bedKing', 'twin' => 'bedTwin', 'sofa_bed' => 'bedSofaBed', 'bunk' => 'bedBunk', 'futon' => 'bedFuton', 'crib' => 'bedCrib');
        $rows = array();
        foreach ($beds as $bed) {
            if (isset($keys[$bed['type']])) {
                $rows[] = self::plural($keys[$bed['type']], $bed['count']);
            }
        }
        return \implode(' + ', $rows);
    }
    /**
     * Actual property times, without inventing a check-in window.
     *
     * @param array<string,mixed>  $property Catalog property.
     * @param array<string,string> $labels Translated labels.
     */
    private static function check_in(array $property, array $labels): string
    {
        $from = $property['check_in']['from'] ?? '';
        $until = $property['check_out']['until'] ?? '';
        if ('' !== $from && '' !== $until) {
            return \strtr($labels['checkInOutLine'], array('{from}' => self::time($from), '{until}' => self::time($until)));
        }
        if ('' !== $from) {
            return \str_replace('{time}', self::time($from), $labels['checkInFromOnly']);
        }
        return '' === $until ? '' : \str_replace('{time}', self::time($until), $labels['checkOutUntilOnly']);
    }
    /**
     * Localized property wall time, deliberately independent of the server timezone.
     *
     * A value that is not `H:i` (or `H:i:s`) is shown as stored rather than breaking the page.
     *
     * @param string $time Catalog wall time.
     */
    private static function time(string $time): string
    {
        if (1 !== \preg_match('/\A(?:[01]\d|2[0-3]):[0-5]\d(?::[0-5]\d)?\z/', $time)) {
            return $time;
        }
        $date = new \DateTimeImmutable('2000-01-01 ' . $time, new \DateTimeZone('UTC'));
        return (string) \wp_date((string) \get_option('time_format', 'H:i'), $date->getTimestamp(), new \DateTimeZone('UTC'));
    }
    /**
     * Translate and interpolate one catalog count.
     *
     * @param string $key Plural label key.
     * @param int    $count Count.
     */
    private static function plural(string $key, int $count): string
    {
        return \str_replace('{count}', (string) $count, BookingPluralMessages::for_count($count)[$key]);
    }
}
