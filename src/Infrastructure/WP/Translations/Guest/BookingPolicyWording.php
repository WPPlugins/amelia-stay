<?php

/**
 * Guest-facing booking policy wording from the translation catalog.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\WP\Translations\Guest;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Finance\Port\BookingPolicyWordingInterface;
use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
/**
 * The sentences a guest reads in the booking form and in the confirmation email (AMST-290).
 *
 * "check‑in" and "no‑show" use a non-breaking hyphen (U+2011), so a line never breaks inside them.
 */
final class BookingPolicyWording implements BookingPolicyWordingInterface
{
    /**
     * {@inheritDoc}
     *
     * @param string                 $key    Phrase key.
     * @param array<int, string|int> $values Values of the phrase.
     *
     * @throws InvalidArgumentException When the key is not a plain phrase.
     */
    public function phrase(string $key, array $values = array()): string
    {
        $template = (self::terms() + self::periods())[$key] ?? null;
        if (null === $template) {
            throw new InvalidArgumentException(\sprintf('Unknown booking policy phrase "%s".', \esc_html($key)));
        }
        return array() === $values ? $template : \vsprintf($template, $values);
    }
    /**
     * {@inheritDoc}
     *
     * @param string                 $key    Phrase key.
     * @param int                    $count  Number that selects the plural form.
     * @param array<int, string|int> $values Values of the phrase.
     *
     * @throws InvalidArgumentException When the key is not a counted phrase.
     */
    public function counted(string $key, int $count, array $values): string
    {
        switch ($key) {
            case self::PAY_DAYS_BEFORE:
                /* translators: %d: number of days. */
                $template = \_n('pay %d day before check‑in', 'pay %d days before check‑in', $count, 'amelia-stay');
                break;
            case self::BALANCE_DAYS_BEFORE:
                /* translators: %d: number of days. */
                $template = \_n('balance %d day before check‑in', 'balance %d days before check‑in', $count, 'amelia-stay');
                break;
            case self::FEE_NIGHTS:
                /* translators: %d: number of nights charged. */
                $template = \_n('%d night', '%d nights', $count, 'amelia-stay');
                break;
            case self::UNTIL_DAYS:
                /* translators: 1: cancellation fee, 2: number of days. */
                $template = \_n('%1$s until %2$d day before check‑in', '%1$s until %2$d days before check‑in', $count, 'amelia-stay');
                break;
            case self::FROM_DAYS:
                /* translators: 1: cancellation fee, 2: number of days. */
                $template = \_n('%1$s from %2$d day before check‑in', '%1$s from %2$d days before check‑in', $count, 'amelia-stay');
                break;
            default:
                throw new InvalidArgumentException(\sprintf('Unknown counted booking policy phrase "%s".', \esc_html($key)));
        }
        return \vsprintf($template, $values);
    }
    /**
     * {@inheritDoc}
     *
     * A stay date is a calendar date: it is formatted in UTC and never shifted to a timezone.
     *
     * @param DateTimeImmutable $date Calendar date at UTC midnight.
     */
    public function date(DateTimeImmutable $date): string
    {
        $label = \wp_date((string) \get_option('date_format', 'F j, Y'), $date->getTimestamp(), new DateTimeZone('UTC'));
        return \false !== $label ? $label : $date->format('Y-m-d');
    }
    /**
     * Payment terms, fees and the joins of a line.
     *
     * @return array<string, string>
     */
    private static function terms(): array
    {
        return array(
            /* translators: 1: booking policy name, 2: payment and cancellation terms. */
            self::NAMED => \__('%1$s: %2$s', 'amelia-stay'),
            /* translators: 1: payment terms, 2: cancellation terms. */
            self::LINE => \__('%1$s. %2$s.', 'amelia-stay'),
            /* translators: 1: first part of a summary line, 2: second part. */
            self::PAIR => \__('%1$s · %2$s', 'amelia-stay'),
            self::DEPOSIT_NONE => \__('No deposit', 'amelia-stay'),
            self::DEPOSIT_FIRST_NIGHT => \__('First night at booking', 'amelia-stay'),
            self::DEPOSIT_FULL => \__('Full prepayment at booking', 'amelia-stay'),
            /* translators: %s: deposit percentage, e.g. 30. */
            self::DEPOSIT_PERCENT => \__('%s%% at booking', 'amelia-stay'),
            self::PAY_AT_PROPERTY => \__('pay at the property', 'amelia-stay'),
            self::BALANCE_AT_PROPERTY => \__('balance at the property', 'amelia-stay'),
            self::PAY_ON_ARRIVAL => \__('pay on arrival', 'amelia-stay'),
            self::BALANCE_ON_ARRIVAL => \__('balance on arrival', 'amelia-stay'),
            /* translators: %s: date. */
            self::PAY_BY_DATE => \__('pay by %s', 'amelia-stay'),
            /* translators: %s: date. */
            self::BALANCE_BY_DATE => \__('balance by %s', 'amelia-stay'),
            self::FEE_FREE => \__('Free', 'amelia-stay'),
            self::FEE_FREE_INLINE => \__('free', 'amelia-stay'),
            self::FEE_FULL => \__('Full accommodation charge', 'amelia-stay'),
            self::FEE_FULL_INLINE => \__('full accommodation charge', 'amelia-stay'),
            /* translators: %s: percentage of the accommodation price, e.g. 50. */
            self::FEE_PERCENT => \__('%s%% of accommodation price', 'amelia-stay'),
        );
    }
    /**
     * Cancellation periods.
     *
     * @return array<string, string>
     */
    private static function periods(): array
    {
        return array(
            /* translators: %s: cancellation fee, e.g. "Free" or "Full accommodation charge". */
            self::ANY_TIME => \__('%s at any time, including no‑show', 'amelia-stay'),
            /* translators: %s: the last cancellation period and its fee. */
            self::INCLUDING_NO_SHOW => \__('%s, including no‑show', 'amelia-stay'),
            /* translators: %s: cancellation fee that applies after the previous deadline. */
            self::THEN => \__('then %s', 'amelia-stay'),
            /* translators: 1: cancellation fee, 2: date. */
            self::UNTIL_DATE => \__('%1$s until %2$s', 'amelia-stay'),
            /* translators: 1: cancellation fee, 2: date. */
            self::FROM_DATE => \__('%1$s from %2$s', 'amelia-stay'),
            /* translators: %s: cancellation fee. */
            self::ON_ARRIVAL_DAY => \__('%s on the day of check‑in', 'amelia-stay'),
        );
    }
}
