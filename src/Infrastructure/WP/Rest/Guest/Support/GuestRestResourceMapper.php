<?php

/**
 * Maps guest domain entities to REST array shapes.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Rest\Guest\Support;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Guest\Entity\Guest;
use DateTimeImmutable;
use DateTimeZone;
/**
 * Keeps {@see GuestController} slimmer for static analysis limits.
 */
final class GuestRestResourceMapper
{
    /**
     * Map domain guest to REST response shape.
     *
     * @param Guest $guest Guest.
     *
     * @return array<string, mixed>
     */
    public static function guest_row(Guest $guest): array
    {
        $addr = $guest->get_address();
        $compliance = $guest->get_compliance_details();
        return array('id' => $guest->get_id(), 'wp_user_id' => $guest->get_wp_user_id(), 'first_name' => $guest->get_name()->get_first_name(), 'last_name' => $guest->get_name()->get_last_name(), 'email' => $guest->get_email()->get_value(), 'phone' => $guest->get_phone(), 'address_line1' => null !== $addr ? $addr->get_line1() : null, 'address_line2' => null !== $addr ? $addr->get_line2() : null, 'city' => $guest->get_city(), 'residence_country_code' => $compliance->residence_country_code, 'nationality_code' => $compliance->nationality_code, 'postal_code' => $guest->get_postal_code(), 'language_code' => $guest->get_language_code(), 'date_of_birth' => $compliance->date_of_birth, 'gender' => null !== $compliance->gender ? $compliance->gender->value : null, 'notes' => $guest->get_notes(), 'created_at' => self::mysql_datetime_to_iso8601_z($guest->get_created_at()), 'updated_at' => self::mysql_datetime_to_iso8601_z($guest->get_updated_at()));
    }
    /**
     * Convert MySQL UTC datetime to ISO-8601 Z string.
     *
     * @param string $mysql Datetime string.
     *
     * @return string
     */
    public static function mysql_datetime_to_iso8601_z(string $mysql): string
    {
        $mysql = \trim($mysql);
        if ('' === $mysql) {
            return $mysql;
        }
        $dt = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $mysql, new DateTimeZone('UTC'));
        if (\false === $dt) {
            $timestamp = \strtotime($mysql);
            if (\false === $timestamp) {
                return '';
            }
            $dt = new DateTimeImmutable('@' . $timestamp, new DateTimeZone('UTC'));
            return $dt->format('Y-m-d\TH:i:s\Z');
        }
        return $dt->format('Y-m-d\TH:i:s\Z');
    }
}
