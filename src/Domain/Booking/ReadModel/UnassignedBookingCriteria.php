<?php

/**
 * Unassigned booking queue filters.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Booking\ReadModel;

defined( 'ABSPATH' ) || exit;

/**
 * Immutable parameter bag for the complete unassigned-booking queue.
 */
final class UnassignedBookingCriteria
{
    /**
     * @var int
     * @readonly
     */
    public int $property_id;
    /**
     * @var string
     * @readonly
     */
    public string $search = '';
    /**
     * @var int|null
     * @readonly
     */
    public ?int $accommodation_type_id = null;
    /**
     * @var string|null
     * @readonly
     */
    public ?string $status = null;
    /**
     * @var int
     * @readonly
     */
    public int $page = 1;
    /**
     * @var int
     * @readonly
     */
    public int $per_page = 20;
    /**
     * @var string
     * @readonly
     */
    public string $order_by = 'check_in';
    /**
     * @var string
     * @readonly
     */
    public string $order_dir = 'ASC';
    /**
     * @var string|null
     * @readonly
     */
    public ?string $check_in_date = null;
    /**
     * Constructor.
     *
     * @param int         $property_id          Property scope.
     * @param string      $search               Booking, guest, or type search.
     * @param int|null    $accommodation_type_id Optional accommodation type.
     * @param string|null $status               Optional mutable booking status.
     * @param int         $page                 One-based page.
     * @param int         $per_page             Page size.
     * @param string      $order_by             Sort field.
     * @param string      $order_dir            Sort direction.
     * @param string|null $check_in_date        Optional arrival date.
     */
    public function __construct(int $property_id, string $search = '', ?int $accommodation_type_id = null, ?string $status = null, int $page = 1, int $per_page = 20, string $order_by = 'check_in', string $order_dir = 'ASC', ?string $check_in_date = null)
    {
        $this->property_id = $property_id;
        $this->search = $search;
        $this->accommodation_type_id = $accommodation_type_id;
        $this->status = $status;
        $this->page = $page;
        $this->per_page = $per_page;
        $this->order_by = $order_by;
        $this->order_dir = $order_dir;
        $this->check_in_date = $check_in_date;
    }
}
