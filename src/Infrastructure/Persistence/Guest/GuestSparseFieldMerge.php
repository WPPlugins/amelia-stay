<?php

/**
 * Merges sparse name/phone from find-or-create payloads into guests.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\Persistence\Guest;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\GuestException;
use AmeliaStay\Domain\Guest\Entity\Guest;
use AmeliaStay\Domain\Guest\Entity\GuestData;
use AmeliaStay\Domain\Guest\ValueObject\GuestName;
/**
 * Fills empty name or phone when an existing row is sparse.
 */
final class GuestSparseFieldMerge
{
    /**
     * Apply name then phone merge steps.
     *
     * @param Guest     $guest Guest.
     * @param GuestData $data  Payload.
     *
     * @return Guest
     */
    public static function merge(Guest $guest, GuestData $data): Guest
    {
        $guest = self::merge_name($guest, $data);
        return self::merge_phone($guest, $data);
    }
    /**
     * Fill missing first or last name from payload.
     *
     * @param Guest     $guest Guest.
     * @param GuestData $data  Payload.
     *
     * @return Guest
     */
    private static function merge_name(Guest $guest, GuestData $data): Guest
    {
        $name = $guest->get_name();
        $fn = $name->get_first_name();
        $ln = $name->get_last_name();
        if ('' !== \trim($fn) && '' !== \trim($ln)) {
            return $guest;
        }
        try {
            $use_fn = '' === \trim($fn) ? $data->first_name : $fn;
            $use_ln = '' === \trim($ln) ? $data->last_name : $ln;
            return $guest->with_name(new GuestName($use_fn, $use_ln));
        } catch (GuestException $e) {
            return $guest;
        }
    }
    /**
     * Fill missing phone from payload extras.
     *
     * @param Guest     $guest Guest.
     * @param GuestData $data  Payload.
     *
     * @return Guest
     */
    private static function merge_phone(Guest $guest, GuestData $data): Guest
    {
        $current = $guest->get_phone();
        if (null !== $current && '' !== \trim((string) $current)) {
            return $guest;
        }
        $extras = $data->extras;
        $phone = null !== $extras ? $extras->phone : null;
        if (null === $phone || '' === \trim($phone)) {
            return $guest;
        }
        $compliance = $guest->get_compliance_details();
        return $guest->with_contact($phone, $guest->get_address(), $guest->get_city(), $guest->get_postal_code(), $compliance->residence_country_code, $compliance->nationality_code, $guest->get_language_code(), $compliance->date_of_birth, $compliance->gender);
    }
}
