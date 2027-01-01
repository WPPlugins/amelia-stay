<?php

/**
 * Compares ordered nightly amounts independently of shifted stay dates.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Booking\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Availability\ValueObject\NightlyRateAmount;
use AmeliaStay\Domain\Booking\ValueObject\BookingItemCollection;
/**
 * Detects repricing without treating a date-only shift as a rate change.
 */
final class BookingNightlyRateComparison
{
    /**
     * Compare persisted and quoted nightly amounts in stay order.
     *
     * @param BookingItemCollection        $items Persisted nightly lines.
     * @param array<int,NightlyRateAmount> $rates Quoted nightly lines.
     */
    public static function changed(BookingItemCollection $items, array $rates): bool
    {
        $before = array();
        foreach ($items as $item) {
            $before[$item->stay_date->format('Y-m-d')] = $item->rate_amount_cents;
        }
        $after = array();
        foreach ($rates as $rate) {
            $after[$rate->date()] = $rate->amount_cents();
        }
        \ksort($before);
        \ksort($after);
        return \array_values($before) !== \array_values($after);
    }
}
