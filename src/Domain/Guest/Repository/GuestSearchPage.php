<?php

/**
 * Paginated guest search result.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Guest\Repository;

defined( 'ABSPATH' ) || exit;

/**
 * Guests list with total for pagination.
 */
final class GuestSearchPage
{
    /**
     * @var GuestCollection
     */
    public \AmeliaStay\Domain\Guest\Repository\GuestCollection $guests;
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
     * @param GuestCollection $guests     Current page.
     * @param int             $total      Total matching rows.
     * @param int             $page       Current page.
     * @param int             $per_page   Page size.
     */
    public function __construct(\AmeliaStay\Domain\Guest\Repository\GuestCollection $guests, int $total, int $page, int $per_page)
    {
        $this->guests = $guests;
        $this->total = $total;
        $this->page = $page;
        $this->per_page = $per_page;
    }
}
