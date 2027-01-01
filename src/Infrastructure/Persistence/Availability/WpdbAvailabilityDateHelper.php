<?php

/**
 * Date-only helpers for availability SQL (no database access).
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\Persistence\Availability;

defined( 'ABSPATH' ) || exit;

use DateInterval;
use DateTimeImmutable;
use DateTimeZone;
/**
 * UTC calendar utilities shared by {@see WpdbAvailabilityRepository}.
 */
final class WpdbAvailabilityDateHelper
{
    /**
     * Normalize to UTC midnight.
     *
     * @param DateTimeImmutable $dt Instant.
     */
    public static function date_only_utc(DateTimeImmutable $dt): DateTimeImmutable
    {
        return $dt->setTimezone(new DateTimeZone('UTC'))->setTime(0, 0, 0);
    }
    /**
     * Format as Y-m-d at UTC midnight.
     *
     * @param DateTimeImmutable $dt Instant.
     */
    public static function date_ymd(DateTimeImmutable $dt): string
    {
        return $dt->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d');
    }
    /**
     * All dates in range with zero counts.
     *
     * @param DateTimeImmutable $from First day (inclusive).
     * @param DateTimeImmutable $to   Last day (inclusive).
     *
     * @return array<string, int> Y-m-d => 0.
     */
    public static function empty_date_map(DateTimeImmutable $from, DateTimeImmutable $to): array
    {
        $out = array();
        $cursor = self::date_only_utc($from);
        $end = self::date_only_utc($to);
        while ($cursor <= $end) {
            $out[$cursor->format('Y-m-d')] = 0;
            $cursor = $cursor->add(new DateInterval('P1D'));
        }
        return $out;
    }
    /**
     * Calendar dates from `$from` through `$to` inclusive (UTC date-only).
     *
     * @param DateTimeImmutable $from First day (inclusive).
     * @param DateTimeImmutable $to   Last day (inclusive).
     *
     * @return list<string>
     */
    public static function enumerate_dates_ymd(DateTimeImmutable $from, DateTimeImmutable $to): array
    {
        $out = array();
        $cursor = self::date_only_utc($from);
        $end = self::date_only_utc($to);
        while ($cursor <= $end) {
            $out[] = $cursor->format('Y-m-d');
            $cursor = $cursor->add(new DateInterval('P1D'));
        }
        return $out;
    }
}
