<?php

/**
 * Transactional and workflow flags for a single-stay availability query.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Availability\ValueObject;

defined( 'ABSPATH' ) || exit;

/**
 * Groups optional availability-check behaviour separate from stay coordinates.
 */
final class AvailabilityQueryContext
{
    /**
     * @var bool
     */
    public bool $in_transaction = \false;
    /**
     * @var int|null
     */
    public ?int $exclude_booking_id = null;
    /**
     * @var bool
     */
    public bool $inventory_only = \false;
    /**
     * @var bool
     */
    public bool $admin_booking = \false;
    /**
     * Creates transactional and workflow flags for a query.
     *
     * @param bool     $in_transaction      When true, repository may issue SELECT … FOR UPDATE.
     * @param int|null $exclude_booking_id When set, booked counts ignore this booking id (modify flow).
     * @param bool     $inventory_only      When true, skip rate plan + nightly pricing (inventory + restrictions only).
     * @param bool     $admin_booking       When true, allow non-public rate plans and skip plan min-advance in restriction evaluation.
     */
    public function __construct(bool $in_transaction = \false, ?int $exclude_booking_id = null, bool $inventory_only = \false, bool $admin_booking = \false)
    {
        $this->in_transaction = $in_transaction;
        $this->exclude_booking_id = $exclude_booking_id;
        $this->inventory_only = $inventory_only;
        $this->admin_booking = $admin_booking;
    }
}
