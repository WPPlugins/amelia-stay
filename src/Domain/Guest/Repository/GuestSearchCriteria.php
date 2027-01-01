<?php

/**
 * Filters for guest list/search.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Guest\Repository;

defined( 'ABSPATH' ) || exit;

/**
 * Criteria for {@see GuestRepositoryInterface::search()}.
 */
final class GuestSearchCriteria
{
    /**
     * @var int|null
     */
    public ?int $property_id = null;
    /**
     * @var string|null
     */
    public ?string $query = null;
    /**
     * @var int
     */
    public int $page = 1;
    /**
     * @var int
     */
    public int $per_page = 20;
    /**
     * @var string
     */
    public string $order_by = 'created_at';
    /**
     * @var string
     */
    public string $order_dir = 'desc';
    /**
     * Extended filters are always normalized to a concrete object.
     *
     * @var GuestSearchFilters
     */
    public \AmeliaStay\Domain\Guest\Repository\GuestSearchFilters $filters;
    /**
     * Constructor.
     *
     * @param int|null                $property_id Optional property scope (booking-level filters/stats).
     * @param string|null             $query       Substring for name/email (plain-text mode).
     * @param GuestSearchFilters|null $filters     Optional extended filters.
     * @param int                     $page                    Page (1-based).
     * @param int                     $per_page                Page size.
     * @param string                  $order_by                Column: created_at|last_name|email|total_stays|total_nights|total_revenue|first_stay_date|last_stay_date.
     * @param string                  $order_dir               asc|desc.
     */
    public function __construct(?int $property_id = null, ?string $query = null, ?\AmeliaStay\Domain\Guest\Repository\GuestSearchFilters $filters = null, int $page = 1, int $per_page = 20, string $order_by = 'created_at', string $order_dir = 'desc')
    {
        $this->property_id = $property_id;
        $this->query = $query;
        $this->page = $page;
        $this->per_page = $per_page;
        $this->order_by = $order_by;
        $this->order_dir = $order_dir;
        $this->filters = null !== $filters ? $filters : new \AmeliaStay\Domain\Guest\Repository\GuestSearchFilters();
    }
}
