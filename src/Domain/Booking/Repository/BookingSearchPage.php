<?php

/**
 * Paginated search result wrapper.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Booking\Repository;

defined( 'ABSPATH' ) || exit;

/**
 * Holds a single page of booking search results.
 */
final class BookingSearchPage
{
    /** Admin display projection keyed by booking id.
     *
     * @var array<int,array<string,mixed>>
     */
    public array $rows = array();
    /** Property-wide tab counts.
     *
     * @var array<string,int>
     */
    public array $view_counts = array();
    /** Counts for the visible filter, excluding its own selection.
     *
     * @var array<string,array<string,int>>
     */
    public array $facet_counts = array();
    /**
     * Bookings for this page.
     *
     * @var BookingCollection
     */
    public \AmeliaStay\Domain\Booking\Repository\BookingCollection $items;
    /**
     * Total matching rows across all pages.
     *
     * @var int
     */
    public int $total;
    /**
     * Current page number (1-based).
     *
     * @var int
     */
    public int $page;
    /**
     * Items per page.
     *
     * @var int
     */
    public int $per_page;
    /**
     * Constructor.
     *
     * @param BookingCollection $items    Bookings for this page.
     * @param int               $total    Total matching rows across all pages.
     * @param int               $page     Current page number (1-based).
     * @param int               $per_page Items per page.
     */
    public function __construct(\AmeliaStay\Domain\Booking\Repository\BookingCollection $items, int $total, int $page, int $per_page)
    {
        $this->items = $items;
        $this->total = $total;
        $this->page = $page;
        $this->per_page = $per_page;
    }
}
