<?php

/**
 * Guest-facing wording of a booking policy.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Translations\Guest;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Booking\DTO\BookingPolicySummaryTerms;
use AmeliaStay\Application\Booking\Port\BookingPolicySummaryTextInterface;
use AmeliaStay\Domain\Shared\Service\PriceFormatter;
use AmeliaStay\Domain\Shared\ValueObject\PriceFormat;
use DateTimeImmutable;
use DateTimeZone;
/**
 * Writes the terms of a booking policy in the site language: amounts in the given price
 * format, dates in the site date format.
 */
final class BookingPolicySummaryText implements BookingPolicySummaryTextInterface
{
    /**
     * {@inheritDoc}
     *
     * @param BookingPolicySummaryTerms $terms        Amounts and dates of the policy for a stay.
     * @param PriceFormat               $price_format How amounts are printed.
     */
    public function describe(BookingPolicySummaryTerms $terms, PriceFormat $price_format): array
    {
        $amount = static fn(int $cents): string => PriceFormatter::format($cents, $terms->currency, $price_format);
        $cancellation = array();
        if (null !== $terms->free_ended_on) {
            /* translators: %s: date the free cancellation window closed. */
            $cancellation[] = \sprintf(\__('Free cancellation ended on %s.', 'amelia-stay'), self::date_label($terms->free_ended_on));
        }
        foreach ($terms->cancellation_windows as $window) {
            $cancellation[] = null === $window['from'] ? $this->first_window($window, $amount) : $this->later_window($window, $amount);
        }
        return array('payment' => $this->payment($terms, $amount), 'cancellation' => \implode(' ', $cancellation));
    }
    /**
     * What is paid now and when the rest is due.
     *
     * @param BookingPolicySummaryTerms $terms  Amounts and dates.
     * @param callable(int): string     $amount Prints an amount in minor units.
     */
    private function payment(BookingPolicySummaryTerms $terms, callable $amount): string
    {
        if (BookingPolicySummaryTerms::REST_NONE === $terms->rest_due) {
            /* translators: %s: amount with currency. */
            return 0 === $terms->total_cents ? \__('No payment is needed.', 'amelia-stay') : \sprintf(\__('You pay %s now.', 'amelia-stay'), $amount($terms->total_cents));
        }
        if (0 === $terms->due_now_cents) {
            /* translators: %s: when and how much is paid later, e.g. "You pay €100.00 at the property." */
            return \sprintf(\__('No payment is needed now. %s', 'amelia-stay'), $this->rest($terms, \false, $amount($terms->rest_cents())));
        }
        /* translators: 1: amount paid at booking, 2: when the rest is due, e.g. "The remaining €100.00 is paid at the property." */
        return \sprintf(\__('You pay %1$s now. %2$s', 'amelia-stay'), $amount($terms->due_now_cents), $this->rest($terms, \true, $amount($terms->rest_cents())));
    }
    /**
     * When the amount that is not paid at booking is due.
     *
     * @param BookingPolicySummaryTerms $terms       Amounts and dates.
     * @param bool                      $has_deposit Whether part of the total is paid at booking.
     * @param string                    $amount      The rest, printed.
     */
    private function rest(BookingPolicySummaryTerms $terms, bool $has_deposit, string $amount): string
    {
        if (BookingPolicySummaryTerms::REST_AT_PROPERTY === $terms->rest_due) {
            /* translators: %s: amount with currency. */
            return \sprintf($has_deposit ? \__('The remaining %s is paid at the property.', 'amelia-stay') : \__('You pay %s at the property.', 'amelia-stay'), $amount);
        }
        /* translators: 1: amount with currency, 2: date. */
        return \sprintf($has_deposit ? \__('The remaining %1$s is due by %2$s.', 'amelia-stay') : \__('You pay %1$s by %2$s.', 'amelia-stay'), $amount, self::date_label((string) $terms->rest_due_date));
    }
    /**
     * Sentence for the window a cancellation made today falls into.
     *
     * @param array{from: string|null, until: string|null, fee_cents: int, non_refundable: bool} $window Window.
     * @param callable(int): string                                                              $amount Prints an amount in minor units.
     */
    private function first_window(array $window, callable $amount): string
    {
        $until = null === $window['until'] ? null : self::date_label($window['until']);
        if (0 === $window['fee_cents']) {
            /* translators: %s: date. */
            return null === $until ? \__('Free cancellation at any time before arrival.', 'amelia-stay') : \sprintf(\__('Free cancellation until %s.', 'amelia-stay'), $until);
        }
        if (null === $until) {
            /* translators: %s: amount with currency. */
            return $window['non_refundable'] ? \__('This booking is non-refundable.', 'amelia-stay') : \sprintf(\__('Cancelling costs %s.', 'amelia-stay'), $amount($window['fee_cents']));
        }
        /* translators: 1: amount with currency, 2: date. */
        return \sprintf(\__('Cancelling costs %1$s until %2$s.', 'amelia-stay'), $amount($window['fee_cents']), $until);
    }
    /**
     * Sentence for a window that opens later.
     *
     * @param array{from: string|null, until: string|null, fee_cents: int, non_refundable: bool} $window Window.
     * @param callable(int): string                                                              $amount Prints an amount in minor units.
     */
    private function later_window(array $window, callable $amount): string
    {
        $from = self::date_label((string) $window['from']);
        if (0 === $window['fee_cents']) {
            /* translators: %s: date. */
            return \sprintf(\__('From %s cancelling is free.', 'amelia-stay'), $from);
        }
        if ($window['non_refundable']) {
            /* translators: %s: date. */
            return \sprintf(\__('From %s the booking is non-refundable.', 'amelia-stay'), $from);
        }
        /* translators: 1: date, 2: amount with currency. */
        return \sprintf(\__('From %1$s cancelling costs %2$s.', 'amelia-stay'), $from, $amount($window['fee_cents']));
    }
    /**
     * Calendar date in the site's date format and language, formatted in UTC to keep the day.
     *
     * @param string $date Calendar date (Y-m-d).
     */
    private static function date_label(string $date): string
    {
        $utc = new DateTimeZone('UTC');
        $label = \wp_date((string) \get_option('date_format', 'F j, Y'), (new DateTimeImmutable($date, $utc))->getTimestamp(), $utc);
        return \false !== $label ? $label : $date;
    }
}
