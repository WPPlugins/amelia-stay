<?php

/**
 * Paginated guest booking history.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Guest\ReadModel;

defined( 'ABSPATH' ) || exit;

/**
 * Paginated result for {@see GuestRepositoryInterface::get_booking_history()}.
 */
final class GuestBookingHistoryPage
{
    /**
     * @var GuestBookingSummary[]
     */
    public array $items;
    /**
     * @var int
     */
    public int $total;
    /**
     * @var int
     */
    public int $page;
    /**
     * @var int
     */
    public int $per_page;
    /**
     * Constructor.
     *
     * @param GuestBookingSummary[] $items    Page rows.
     * @param int                   $total    Total matching rows.
     * @param int                   $page     Current page (1-based).
     * @param int                   $per_page Page size.
     */
    public function __construct(array $items, int $total, int $page, int $per_page)
    {
        $this->items = $items;
        $this->total = $total;
        $this->page = $page;
        $this->per_page = $per_page;
    }
}
