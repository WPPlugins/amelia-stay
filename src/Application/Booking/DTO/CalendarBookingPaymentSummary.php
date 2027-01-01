<?php

/**
 * Calendar booking payment presentation summary.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Booking\DTO;

defined( 'ABSPATH' ) || exit;

/**
 * Server-owned payment state and arithmetic for the booking drawer.
 */
final class CalendarBookingPaymentSummary
{
    /**
     * @var string
     * @readonly
     */
    public string $state;
    /**
     * @var string|null
     * @readonly
     */
    public ?string $balance_due_date;
    /**
     * @var float
     * @readonly
     */
    public float $collection_percentage;
    /**
     * Captured amount.
     *
     * @var int
     * @readonly
     */
    public int $paid_amount_cents;
    /**
     * Refunded amount.
     *
     * @var int
     * @readonly
     */
    public int $refunded_amount_cents;
    /**
     * Captured less refunded.
     *
     * @var int
     * @readonly
     */
    public int $net_collected_cents;
    /**
     * Required deposit.
     *
     * @var int
     * @readonly
     */
    public int $deposit_required_cents;
    /**
     * Remaining deposit.
     *
     * @var int
     * @readonly
     */
    public int $deposit_due_cents;
    /**
     * Remaining guest balance.
     *
     * @var int
     * @readonly
     */
    public int $balance_due_cents;
    /**
     * Amount owed back to the guest.
     *
     * @var int
     * @readonly
     */
    public int $refund_due_cents;
    /**
     * Balance adjustments that reduced what the booking owes (AMST-159).
     *
     * @var int
     * @readonly
     */
    public int $adjustments_cents;
    /**
     * Constructor.
     *
     * @param string                        $state                 Presentation state key.
     * @param CalendarBookingPaymentAmounts $amounts               Payment amount group.
     * @param string|null                   $balance_due_date      Hotel-local due date.
     * @param float                         $collection_percentage Net collection percentage.
     */
    public function __construct(string $state, \AmeliaStay\Application\Booking\DTO\CalendarBookingPaymentAmounts $amounts, ?string $balance_due_date, float $collection_percentage)
    {
        $this->state = $state;
        $this->balance_due_date = $balance_due_date;
        $this->collection_percentage = $collection_percentage;
        $this->paid_amount_cents = $amounts->paid_amount_cents;
        $this->refunded_amount_cents = $amounts->refunded_amount_cents;
        $this->net_collected_cents = $amounts->net_collected_cents;
        $this->deposit_required_cents = $amounts->deposit_required_cents;
        $this->deposit_due_cents = $amounts->deposit_due_cents;
        $this->balance_due_cents = $amounts->balance_due_cents;
        $this->refund_due_cents = $amounts->refund_due_cents;
        $this->adjustments_cents = $amounts->adjustments_cents;
    }
    /**
     * Serialize for the admin REST contract.
     *
     * @return array<string, float|int|string|null>
     */
    public function to_array(): array
    {
        return array('state' => $this->state, 'paid_amount_cents' => $this->paid_amount_cents, 'refunded_amount_cents' => $this->refunded_amount_cents, 'net_collected_cents' => $this->net_collected_cents, 'deposit_required_cents' => $this->deposit_required_cents, 'deposit_due_cents' => $this->deposit_due_cents, 'balance_due_cents' => $this->balance_due_cents, 'refund_due_cents' => $this->refund_due_cents, 'adjustments_cents' => $this->adjustments_cents, 'balance_due_date' => $this->balance_due_date, 'collection_percentage' => $this->collection_percentage);
    }
}
