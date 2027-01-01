<?php

/**
 * Filter-option counts from the complete matching result stream.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Persistence\Booking;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Booking\ReadModel\BookingListCriteria;
/** Keeps facet scope identical to the list, including decrypted guest search. */
final class BookingListFacets
{
    /**
     * Remove only the visible facet's own selection, retaining property, view and clock.
     *
     * @param BookingListCriteria $criteria Active list filters.
     */
    public function criteria(BookingListCriteria $criteria): BookingListCriteria
    {
        $filters = $criteria->filters;
        if ('needs_action' === $criteria->view()) {
            unset($filters['issue']);
        } else {
            unset($filters['status'], $filters['statuses']);
        }
        unset($filters['order_by'], $filters['order_dir']);
        return new BookingListCriteria($criteria->property_id, $filters, $criteria->timezone, $criteria->now(), $criteria->attention);
    }
    /**
     * Count facets in SQL when guest text does not need decrypting.
     *
     * @param BookingListCriteria $criteria Active filters.
     * @param BookingListSql      $sql Shared SQL predicates.
     * @return array<string,array<string,int>>
     */
    public function aggregate(BookingListCriteria $criteria, \AmeliaStay\Infrastructure\Persistence\Booking\BookingListSql $sql): array
    {
        $counts = $this->count($criteria, array());
        foreach ($sql->counts($this->criteria($criteria)) as $row) {
            $counts['status'][$row['status']] = (int) $row['total'];
            foreach (array_keys($counts['issue']) as $issue) {
                $counts['issue'][$issue] += (int) $row[$issue];
            }
        }
        return $counts;
    }
    /**
     * Count each booking once per option without retaining result rows in memory.
     *
     * @param BookingListCriteria $criteria Frozen attention membership.
     * @param iterable            $rows All matching rows, not a page.
     * @phpstan-param iterable<array<string,mixed>> $rows
     * @return array<string,array<string,int>>
     */
    public function count(BookingListCriteria $criteria, iterable $rows): array
    {
        $counts = array('status' => array_fill_keys(BookingListCriteria::STATUSES, 0), 'issue' => array_fill_keys(array('unassigned', 'on_hold', 'calendar_conflict', 'transfer_overdue'), 0));
        $attention = array_column($criteria->attention, 'issues', 'id');
        foreach ($rows as $row) {
            ++$counts['status'][$row['status']];
            foreach (array_unique($attention[(int) $row['id']] ?? array()) as $issue) {
                if (isset($counts['issue'][$issue])) {
                    ++$counts['issue'][$issue];
                }
            }
        }
        return $counts;
    }
}
