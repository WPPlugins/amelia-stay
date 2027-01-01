<?php

/**
 * Single row for guest booking history list.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Guest\ReadModel;

defined( 'ABSPATH' ) || exit;

/**
 * Minimal booking projection for admin guest history.
 */
final class GuestBookingSummary
{
    /**
     * @var int
     */
    public int $id;
    /**
     * @var int
     */
    public int $property_id;
    /**
     * @var string
     */
    public string $check_in;
    /**
     * @var string|null
     */
    public ?string $check_out;
    /**
     * @var int
     */
    public int $total_amount_cents;
    /**
     * @var string
     */
    public string $status;
    /**
     * @var GuestBookingDisplayDetails|null
     */
    public ?\AmeliaStay\Domain\Guest\ReadModel\GuestBookingDisplayDetails $display = null;
    /**
     * Amount shown in booking history.
     *
     * @var int
     */
    public int $display_amount_cents;
    /**
     * Optional amount meaning label.
     *
     * @var string|null
     */
    public ?string $display_amount_label = null;
    /**
     * Captured payment amount.
     *
     * @var int|null
     */
    public ?int $payment_amount_cents = null;
    /**
     * Refunded payment amount.
     *
     * @var int
     */
    public int $refunded_amount_cents = 0;
    /**
     * Retained payment amount.
     *
     * @var int
     */
    public int $retained_amount_cents = 0;
    /**
     * Settlement reason key.
     *
     * @var string
     */
    public string $settlement_reason = 'none';
    /**
     * Payment condition for confirmed bookings.
     *
     * @var string|null
     */
    public ?string $payment_condition = null;
    /**
     * Constructor.
     *
     * @param int                             $id                 Booking id.
     * @param int                             $property_id        Property id.
     * @param string                          $check_in           Y-m-d.
     * @param string|null                     $check_out     Y-m-d.
     * @param int                             $total_amount_cents Total in smallest unit.
     * @param string                          $status             Booking status.
     * @param GuestBookingDisplayDetails|null $display Display-only booking details.
     */
    public function __construct(int $id, int $property_id, string $check_in, ?string $check_out, int $total_amount_cents, string $status, ?\AmeliaStay\Domain\Guest\ReadModel\GuestBookingDisplayDetails $display = null)
    {
        $this->id = $id;
        $this->property_id = $property_id;
        $this->check_in = $check_in;
        $this->check_out = $check_out;
        $this->total_amount_cents = $total_amount_cents;
        $this->status = $status;
        $this->display = $display;
        $this->display = $display ?? new \AmeliaStay\Domain\Guest\ReadModel\GuestBookingDisplayDetails();
        $this->display_amount_cents = $this->resolve_default_display_amount();
    }
    /**
     * Attach payment display data.
     *
     * @param int         $display_amount_cents Display amount.
     * @param string|null $display_amount_label Display label.
     * @param int|null    $payment_amount_cents Payment amount.
     * @param int         $refunded_amount_cents Refunded amount.
     * @param int         $retained_amount_cents Retained amount.
     * @param string      $settlement_reason Settlement reason.
     * @param string|null $payment_condition Payment condition for confirmed bookings.
     *
     * @return self
     */
    public function with_payment_display(int $display_amount_cents, ?string $display_amount_label, ?int $payment_amount_cents, int $refunded_amount_cents, int $retained_amount_cents, string $settlement_reason, ?string $payment_condition = null): self
    {
        $this->display_amount_cents = $display_amount_cents;
        $this->display_amount_label = $display_amount_label;
        $this->payment_amount_cents = $payment_amount_cents;
        $this->refunded_amount_cents = $refunded_amount_cents;
        $this->retained_amount_cents = $retained_amount_cents;
        $this->settlement_reason = $settlement_reason;
        $this->payment_condition = $payment_condition;
        return $this;
    }
    /**
     * Default display amount for older tests/callers.
     *
     * Constructor defaults to total_amount_cents until settlement fields are
     * hydrated through with_payment_display().
     */
    private function resolve_default_display_amount(): int
    {
        return $this->total_amount_cents;
    }
}
