<?php

/**
 * Options for building a nightly inventory snapshot.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Availability\ValueObject;

defined( 'ABSPATH' ) || exit;

/**
 * Selects which consumption sources a {@see NightlyInventorySnapshot} includes.
 *
 * Sellability checks keep checkout holds (locks). Capacity conflicts leave them out:
 * a hold ends within minutes.
 */
final class NightlyInventoryLedgerOptions
{
    /**
     * @var bool
     * @readonly
     */
    public bool $include_locks = \true;
    /**
     * @var int|null
     * @readonly
     */
    public ?int $exclude_booking_id = null;
    /**
     * @var int|null
     * @readonly
     */
    public ?int $accommodation_id = null;
    /**
     * Constructor.
     *
     * @param bool     $include_locks      Subtract unexpired checkout holds.
     * @param int|null $exclude_booking_id Booking omitted from booked counts (modify flow).
     * @param int|null $accommodation_id Room scope: 0/1 sellable base; type-level checkout holds are excluded.
     */
    public function __construct(bool $include_locks = \true, ?int $exclude_booking_id = null, ?int $accommodation_id = null)
    {
        $this->include_locks = $include_locks;
        $this->exclude_booking_id = $exclude_booking_id;
        $this->accommodation_id = $accommodation_id;
    }
}
