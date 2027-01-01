<?php

/**
 * Bindings for guest search SQL.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\Persistence\Guest\Search;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Guest\Repository\GuestSearchCriteria;
use AmeliaStay\Domain\Guest\Repository\GuestSearchFilters;
use AmeliaStay\Infrastructure\Persistence\Guest\GuestMapper;
/**
 * Normalized scalar flags and values used by static guest search SQL.
 */
final class GuestSearchSqlBindings
{
    /**
     * Build normalized bindings from criteria.
     *
     * @param GuestSearchCriteria $criteria    Criteria.
     * @param GuestMapper         $mapper      Guest mapper.
     * @param object              $wpdb        wpdb.
     *
     * @return array<string, int|string>
     */
    public static function from_criteria(GuestSearchCriteria $criteria, GuestMapper $mapper, object $wpdb): array
    {
        $filters = $criteria->filters;
        $countries = self::country_bindings($filters);
        $q = (string) \preg_replace('/\s+/u', ' ', self::optional_trim($criteria->query));
        $like = '' !== $q ? '%' . $wpdb->esc_like($q) . '%' : '';
        $mode = self::search_mode($q, $mapper);
        $fingerprint = 1 === $mode ? $mapper->fingerprint_for_email(\strtolower($q)) : '';
        $has_property = null !== $criteria->property_id && $criteria->property_id > 0 ? 1 : 0;
        $property_id = $has_property ? (int) $criteria->property_id : 0;
        $dates = self::date_bindings($filters);
        return array_merge(array('has_residence' => self::active($countries['residence']), 'residence' => $countries['residence'], 'has_nationality' => self::active($countries['nationality']), 'nationality' => $countries['nationality'], 'search_mode' => $mode, 'email_fingerprint' => $fingerprint, 'like' => $like, 'phone_like' => self::phone_pattern($q), 'has_is_repeat' => null !== $filters->is_repeat ? 1 : 0, 'is_repeat_value' => \true === $filters->is_repeat ? 1 : 0, 'cancelled' => 'cancelled', 'no_show' => 'no_show', 'has_property' => $has_property, 'property_id' => $property_id), $dates);
    }
    /**
     * Normalize a phone-only query without broadening textual searches.
     *
     * @param string $query Search text.
     */
    private static function phone_pattern(string $query): string
    {
        if (1 !== \preg_match('/^[+0-9().\s-]+$/', $query)) {
            return '';
        }
        $phone = (string) \preg_replace('/[^0-9]/', '', $query);
        $phone = strncmp($phone, '00', strlen('00')) === 0 ? (string) \substr($phone, 2) : $phone;
        return '' !== $phone ? '%' . $phone . '%' : '';
    }
    /**
     * Country binding values.
     *
     * @param GuestSearchFilters $filters Filters.
     *
     * @return array{residence:string,nationality:string}
     */
    private static function country_bindings(GuestSearchFilters $filters): array
    {
        return array('residence' => self::optional_upper($filters->residence_country_code), 'nationality' => self::optional_upper($filters->nationality_code));
    }
    /**
     * Compute search mode.
     *
     * @param string      $query  Search string.
     * @param GuestMapper $mapper Mapper.
     */
    private static function search_mode(string $query, GuestMapper $mapper): int
    {
        if ('' === $query) {
            return 0;
        }
        if (!$mapper->encryption_enabled_for_write()) {
            return 3;
        }
        return \false !== \filter_var(\strtolower($query), \FILTER_VALIDATE_EMAIL) ? 1 : 3;
    }
    /**
     * Compute booking date binding flags and values.
     *
     * @param GuestSearchFilters $filters Filter object.
     *
     * @return array<string, int|string>
     */
    private static function date_bindings(GuestSearchFilters $filters): array
    {
        $check_in_from = self::optional_trim($filters->check_in_from);
        $check_in_to = self::optional_trim($filters->check_in_to);
        $check_out_from = self::optional_trim($filters->check_out_from);
        $check_out_to = self::optional_trim($filters->check_out_to);
        // MySQL validates DATE constants even in disabled OR branches. Keep flags
        // based on the original input and bind a valid, ignored date when absent.
        return array('has_booking_dates' => \max(self::active($check_in_from), self::active($check_in_to), self::active($check_out_from), self::active($check_out_to)), 'has_check_in_from' => self::active($check_in_from), 'check_in_from' => '' !== $check_in_from ? $check_in_from : '1000-01-01', 'has_check_in_to' => self::active($check_in_to), 'check_in_to' => '' !== $check_in_to ? $check_in_to : '1000-01-01', 'has_check_out_from' => self::active($check_out_from), 'check_out_from' => '' !== $check_out_from ? $check_out_from : '1000-01-01', 'has_check_out_to' => self::active($check_out_to), 'check_out_to' => '' !== $check_out_to ? $check_out_to : '1000-01-01');
    }
    /**
     * Optional uppercase string.
     *
     * @param string|null $value Raw value.
     */
    private static function optional_upper(?string $value): string
    {
        return \strtoupper(self::optional_trim($value));
    }
    /**
     * Optional trimmed string.
     *
     * @param string|null $value Raw value.
     */
    private static function optional_trim(?string $value): string
    {
        return null !== $value ? \trim($value) : '';
    }
    /**
     * Flag for non-empty values.
     *
     * @param string $value Value.
     */
    private static function active(string $value): int
    {
        return '' !== $value ? 1 : 0;
    }
}
