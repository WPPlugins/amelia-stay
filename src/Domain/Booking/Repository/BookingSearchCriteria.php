<?php

/**
 * Search / filter DTO for booking queries.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Booking\Repository;

defined( 'ABSPATH' ) || exit;

/**
 * Immutable parameter bag for filtering and paginating bookings.
 */
final class BookingSearchCriteria
{
    /** Extended admin list filters, leaving legacy callers compatible.
     *
     * @var \AmeliaStay\Domain\Booking\ReadModel\BookingListCriteria|null
     */
    public ?\AmeliaStay\Domain\Booking\ReadModel\BookingListCriteria $list = null;
    /**
     * Property scope (always required).
     *
     * @var int|null
     */
    public ?int $property_id;
    /**
     * Optional guest filter.
     *
     * @var int|null
     */
    public ?int $guest_id;
    /**
     * Optional status filter slug.
     *
     * @var string|null
     */
    public ?string $status;
    /**
     * Earliest check-in date (Y-m-d).
     *
     * @var string|null
     */
    public ?string $check_in_from;
    /**
     * Latest check-in date (Y-m-d).
     *
     * @var string|null
     */
    public ?string $check_in_to;
    /**
     * Page number (1-based).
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
     * Column to sort by.
     *
     * @var string
     */
    public string $order_by;
    /**
     * Sort direction (ASC or DESC).
     *
     * @var string
     */
    public string $order_dir;
    /**
     * Constructor.
     *
     * @param int|null    $property_id   Scope to single property.
     * @param int|null    $guest_id      Scope to single guest.
     * @param string|null $status        Filter by status slug.
     * @param string|null $check_in_from Earliest check-in date (Y-m-d).
     * @param string|null $check_in_to   Latest check-in date (Y-m-d).
     * @param int         $page          Page number (1-based).
     * @param int         $per_page      Items per page.
     * @param string      $order_by      Column to sort by.
     * @param string      $order_dir     ASC or DESC.
     */
    public function __construct(?int $property_id = null, ?int $guest_id = null, ?string $status = null, ?string $check_in_from = null, ?string $check_in_to = null, int $page = 1, int $per_page = 20, string $order_by = 'check_in', string $order_dir = 'ASC')
    {
        $this->property_id = $property_id;
        $this->guest_id = $guest_id;
        $this->status = $status;
        $this->check_in_from = $check_in_from;
        $this->check_in_to = $check_in_to;
        $this->page = \max(1, $page);
        $this->per_page = \max(1, \min(100, $per_page));
        $this->order_by = $order_by;
        $this->order_dir = $order_dir;
    }
}
