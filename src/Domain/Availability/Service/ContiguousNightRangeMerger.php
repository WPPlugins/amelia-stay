<?php

/**
 * Merges adjacent hotel nights into half-open date ranges.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Availability\Service;

defined( 'ABSPATH' ) || exit;

use DateInterval;
use DateTimeImmutable;
use DateTimeZone;
/**
 * Turns a sorted list of Y-m-d nights into contiguous [from, to) ranges.
 */
final class ContiguousNightRangeMerger
{
    /**
     * Merge consecutive nights; `to` is the exclusive check-out date.
     *
     * @param array<int, string> $nights Ascending, de-duplicated Y-m-d nights.
     *
     * @return list<array{from: string, to: string}>
     */
    public static function merge(array $nights): array
    {
        $ranges = array();
        $one_day = new DateInterval('P1D');
        $utc = new DateTimeZone('UTC');
        foreach ($nights as $night) {
            $checkout = (new DateTimeImmutable($night, $utc))->add($one_day)->format('Y-m-d');
            $last_index = \count($ranges) - 1;
            if ($last_index >= 0 && $ranges[$last_index]['to'] === $night) {
                $ranges[$last_index]['to'] = $checkout;
                continue;
            }
            $ranges[] = array('from' => $night, 'to' => $checkout);
        }
        return $ranges;
    }
}
