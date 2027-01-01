<?php

/**
 * Words and date format of the guest-facing booking policy summary.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Finance\Port;

defined( 'ABSPATH' ) || exit;

use DateTimeImmutable;
/**
 * The summary decides what to say; this port says it in the site's language.
 *
 * Infrastructure implements it with the translation catalog and the site date format, so
 * the Application layer stays free of WordPress.
 */
interface BookingPolicyWordingInterface
{
    /** Policy name and its terms. Values: name, terms. */
    public const NAMED = 'named';
    /** Payment and cancellation terms as one line. Values: payment, cancellation. */
    public const LINE = 'line';
    /** Two parts of a line. Values: first, second. */
    public const PAIR = 'pair';
    public const DEPOSIT_NONE = 'deposit_none';
    public const DEPOSIT_FIRST_NIGHT = 'deposit_first_night';
    public const DEPOSIT_FULL = 'deposit_full';
    /** Values: percentage. */
    public const DEPOSIT_PERCENT = 'deposit_percent';
    public const PAY_AT_PROPERTY = 'pay_at_property';
    public const BALANCE_AT_PROPERTY = 'balance_at_property';
    public const PAY_ON_ARRIVAL = 'pay_on_arrival';
    public const BALANCE_ON_ARRIVAL = 'balance_on_arrival';
    /** Values: date. */
    public const PAY_BY_DATE = 'pay_by_date';
    /** Values: date. */
    public const BALANCE_BY_DATE = 'balance_by_date';
    /** Counted. Values: days. */
    public const PAY_DAYS_BEFORE = 'pay_days_before';
    /** Counted. Values: days. */
    public const BALANCE_DAYS_BEFORE = 'balance_days_before';
    public const FEE_FREE = 'fee_free';
    public const FEE_FREE_INLINE = 'fee_free_inline';
    public const FEE_FULL = 'fee_full';
    public const FEE_FULL_INLINE = 'fee_full_inline';
    /** Values: percentage. */
    public const FEE_PERCENT = 'fee_percent';
    /** Counted. Values: nights. */
    public const FEE_NIGHTS = 'fee_nights';
    /** Values: fee. */
    public const ANY_TIME = 'any_time';
    /** Values: last period and its fee. */
    public const INCLUDING_NO_SHOW = 'including_no_show';
    /** Values: fee. */
    public const THEN = 'then';
    /** Values: fee, date. */
    public const UNTIL_DATE = 'until_date';
    /** Values: fee, date. */
    public const FROM_DATE = 'from_date';
    /** Values: fee. */
    public const ON_ARRIVAL_DAY = 'on_arrival_day';
    /** Counted. Values: fee, days. */
    public const UNTIL_DAYS = 'until_days';
    /** Counted. Values: fee, days. */
    public const FROM_DAYS = 'from_days';
    /**
     * A phrase with its values filled in.
     *
     * @param string                 $key    One of the constants that is not marked "Counted".
     * @param array<int, string|int> $values Values in the order the constant documents.
     */
    public function phrase(string $key, array $values = array()): string;
    /**
     * A phrase whose grammatical number follows a count.
     *
     * @param string                 $key    One of the constants marked "Counted".
     * @param int                    $count  Number that selects the plural form.
     * @param array<int, string|int> $values Values in the order the constant documents.
     */
    public function counted(string $key, int $count, array $values): string;
    /**
     * A calendar date as the site prints dates.
     *
     * @param DateTimeImmutable $date Calendar date at UTC midnight.
     */
    public function date(DateTimeImmutable $date): string;
}
