<?php

/**
 * Amounts the admin last saw in the settlement preview.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Booking\DTO;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\BookingException;
/**
 * Stale-amount guard: a cancel or no-show commits only when the server still calculates these amounts.
 */
final class SettlementExpectation
{
    /**
     * @var int
     * @readonly
     */
    public int $penalty_cents;
    /**
     * @var int
     * @readonly
     */
    public int $refund_cents;
    /**
     * @var int
     * @readonly
     */
    public int $amount_due_cents;
    /**
     * Constructor.
     *
     * @param int $penalty_cents    Previewed fee.
     * @param int $refund_cents     Previewed refund.
     * @param int $amount_due_cents Previewed amount due.
     */
    public function __construct(int $penalty_cents, int $refund_cents, int $amount_due_cents)
    {
        $this->penalty_cents = $penalty_cents;
        $this->refund_cents = $refund_cents;
        $this->amount_due_cents = $amount_due_cents;
    }
    /**
     * Reject a settlement whose amounts differ from the previewed ones.
     *
     * @param BookingSettlement $settlement Fresh settlement.
     *
     * @throws BookingException 409 with the fresh settlement when the amounts changed.
     */
    public function assert_matches(\AmeliaStay\Application\Booking\DTO\BookingSettlement $settlement): void
    {
        $result = $settlement->result;
        if ($result->penalty_amount()->amount_cents() === $this->penalty_cents && $result->refund_amount()->amount_cents() === $this->refund_cents && $result->amount_due()->amount_cents() === $this->amount_due_cents) {
            return;
        }
        $exception = new BookingException(\esc_html__('The booking amounts changed since the preview. Review the new amounts and confirm again.', 'amelia-stay'), 'ameliastay_booking_settlement_changed', 409, array('settlement' => $settlement->to_array()));
        throw $exception;
    }
}
