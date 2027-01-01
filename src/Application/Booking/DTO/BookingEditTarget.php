<?php

/**
 * Complete normalized booking edit target.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Booking\DTO;

defined( 'ABSPATH' ) || exit;

/**
 * Immutable input shared by edit preview and commit.
 */
final class BookingEditTarget
{
    /**
     * Constructor.
     *
     * @param array<string,int|string|null> $data Complete normalized target.
     */
    public function __construct(array $data)
    {
        $this->accommodation_type_id = (int) $data['accommodation_type_id'];
        $this->accommodation_id = null === $data['accommodation_id'] ? null : (int) $data['accommodation_id'];
        $this->check_in = (string) $data['check_in'];
        $this->check_out = (string) $data['check_out'];
        $this->adults = (int) $data['adults'];
        $this->children = (int) $data['children'];
        $this->rate_plan_id = null === $data['rate_plan_id'] ? null : (int) $data['rate_plan_id'];
        $this->nightly_rate_override_cents = null === $data['nightly_rate_override_cents'] ? null : (int) $data['nightly_rate_override_cents'];
        $this->hold_expires_at = null === $data['hold_expires_at'] ? null : (string) $data['hold_expires_at'];
        $this->special_requests = null === $data['special_requests'] ? null : (string) $data['special_requests'];
        $this->admin_notes = null === $data['admin_notes'] ? null : (string) $data['admin_notes'];
    }
    /**
     * Accommodation type.
     *
     * @var int
     * @readonly
     */
    public int $accommodation_type_id;
    /**
     * Physical room or unassigned.
     *
     * @var int|null
     * @readonly
     */
    public ?int $accommodation_id;
    /**
     * Arrival date.
     *
     * @var string
     * @readonly
     */
    public string $check_in;
    /**
     * Departure date.
     *
     * @var string
     * @readonly
     */
    public string $check_out;
    /**
     * Adult occupancy.
     *
     * @var int
     * @readonly
     */
    public int $adults;
    /**
     * Child occupancy.
     *
     * @var int
     * @readonly
     */
    public int $children;
    /**
     * Rate plan.
     *
     * @var int|null
     * @readonly
     */
    public ?int $rate_plan_id;
    /**
     * Flat nightly override.
     *
     * @var int|null
     * @readonly
     */
    public ?int $nightly_rate_override_cents;
    /**
     * Tentative hold expiry.
     *
     * @var string|null
     * @readonly
     */
    public ?string $hold_expires_at;
    /**
     * Guest requests.
     *
     * @var string|null
     * @readonly
     */
    public ?string $special_requests;
    /**
     * Internal notes.
     *
     * @var string|null
     * @readonly
     */
    public ?string $admin_notes;
    /**
     * Stable field order for request hashing and responses.
     *
     * @return array<string,int|string|null>
     */
    public function to_array(): array
    {
        return array('accommodation_type_id' => $this->accommodation_type_id, 'accommodation_id' => $this->accommodation_id, 'check_in' => $this->check_in, 'check_out' => $this->check_out, 'adults' => $this->adults, 'children' => $this->children, 'rate_plan_id' => $this->rate_plan_id, 'nightly_rate_override_cents' => $this->nightly_rate_override_cents, 'hold_expires_at' => $this->hold_expires_at, 'special_requests' => $this->special_requests, 'admin_notes' => $this->admin_notes);
    }
}
