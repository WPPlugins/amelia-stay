<?php

/**
 * Source messages for gettext extraction.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Translations\Guest;

defined( 'ABSPATH' ) || exit;

/** Keeps gettext sources and translates at the requested count. */
final class BookingPluralMessages
{
    /**
     * All messages for one count.
     *
     * @param int $count Representative count for one gettext form.
     * @return array<string, string>
     */
    public static function for_count(int $count): array
    {
        return \array_map(static fn(array $source): string => \translate_nooped_plural($source, $count, 'amelia-stay'), self::sources());
    }
    /**
     * Source pairs, retained for extraction and untranslated-message detection.
     *
     * @return array<string, array{singular:string, plural:string, context:null, domain:string}>
     */
    public static function sources(): array
    {
        return array(
            /* translators: {count}: number; {range}: formatted stay dates; {names}: room names, where present. */
            'nights' => \_n_noop('{count} night', '{count} nights', 'amelia-stay'),
            /* translators: {count}: number; {range}: formatted stay dates; {names}: room names, where present. */
            'adults' => \_n_noop('{count} adult', '{count} adults', 'amelia-stay'),
            /* translators: {count}: number; {range}: formatted stay dates; {names}: room names, where present. */
            'children' => \_n_noop('{count} child', '{count} children', 'amelia-stay'),
            /* translators: {count}: number; {range}: formatted stay dates; {names}: room names, where present. */
            'guestsCount' => \_n_noop('{count} guest', '{count} guests', 'amelia-stay'),
            /* translators: {count}: number; {range}: formatted stay dates; {names}: room names, where present. */
            'upToGuests' => \_n_noop('Up to {count} guest', 'Up to {count} guests', 'amelia-stay'),
            /* translators: {count}: number; {range}: formatted stay dates; {names}: room names, where present. */
            'roomTypesAvailable' => \_n_noop('{count} room type available', '{count} room types available', 'amelia-stay'),
            /* translators: {count}: number; {range}: formatted stay dates; {names}: room names, where present. */
            'roomsLeft' => \_n_noop('{count} room left', '{count} rooms left', 'amelia-stay'),
            /* translators: {count}: number; {range}: formatted stay dates; {names}: room names, where present. */
            'rates' => \_n_noop('{count} rate', '{count} rates', 'amelia-stay'),
            /* translators: {count}: number; {range}: formatted stay dates; {names}: room names, where present. */
            'unitsLeftLine' => \_n_noop('{count} room of this type left for {range} · 1 room per booking', '{count} rooms of this type left for {range} · 1 room per booking', 'amelia-stay'),
            /* translators: {count}: number; {range}: formatted stay dates; {names}: room names, where present. */
            'hiddenRooms' => \_n_noop('{count} room is hidden because it fits fewer guests: {names}.', '{count} rooms are hidden because they fit fewer guests: {names}.', 'amelia-stay'),
            /* translators: {count}: number; {range}: formatted stay dates; {names}: room names, where present. */
            'showAllPhotos' => \_n_noop('Show all {count} photo', 'Show all {count} photos', 'amelia-stay'),
            /* translators: {count}: number; {range}: formatted stay dates; {names}: room names, where present. */
            'holdMinutes' => \_n_noop('Your dates are held for {count} more minute. Pay again or use another payment method.', 'Your dates are held for {count} more minutes. Pay again or use another payment method.', 'amelia-stay'),
            /* translators: {count}: number; {range}: formatted stay dates; {names}: room names, where present. */
            'hours' => \_n_noop('{count} hour', '{count} hours', 'amelia-stay'),
            /* translators: {count}: number; {range}: formatted stay dates; {names}: room names, where present. */
            'bedSingle' => \_n_noop('{count} single bed', '{count} single beds', 'amelia-stay'),
            /* translators: {count}: number; {range}: formatted stay dates; {names}: room names, where present. */
            'bedDouble' => \_n_noop('{count} double bed', '{count} double beds', 'amelia-stay'),
            /* translators: {count}: number; {range}: formatted stay dates; {names}: room names, where present. */
            'bedQueen' => \_n_noop('{count} queen bed', '{count} queen beds', 'amelia-stay'),
            /* translators: {count}: number; {range}: formatted stay dates; {names}: room names, where present. */
            'bedKing' => \_n_noop('{count} king bed', '{count} king beds', 'amelia-stay'),
            /* translators: {count}: number; {range}: formatted stay dates; {names}: room names, where present. */
            'bedTwin' => \_n_noop('{count} twin bed', '{count} twin beds', 'amelia-stay'),
            /* translators: {count}: number; {range}: formatted stay dates; {names}: room names, where present. */
            'bedSofaBed' => \_n_noop('{count} sofa bed', '{count} sofa beds', 'amelia-stay'),
            /* translators: {count}: number; {range}: formatted stay dates; {names}: room names, where present. */
            'bedBunk' => \_n_noop('{count} bunk bed', '{count} bunk beds', 'amelia-stay'),
            /* translators: {count}: number; {range}: formatted stay dates; {names}: room names, where present. */
            'bedFuton' => \_n_noop('{count} futon', '{count} futons', 'amelia-stay'),
            /* translators: {count}: number; {range}: formatted stay dates; {names}: room names, where present. */
            'bedCrib' => \_n_noop('{count} crib', '{count} cribs', 'amelia-stay'),
        );
    }
}
