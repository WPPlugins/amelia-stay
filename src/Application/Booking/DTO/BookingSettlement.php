<?php

/**
 * Settlement of a cancellation or no-show and why it was calculated that way.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Application\Booking\DTO;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Finance\ValueObject\RefundResult;
/**
 * Settlement result plus the audit reason, the actual days before check-in and the refund split.
 */
final class BookingSettlement
{
    /**
     * @var RefundResult
     * @readonly
     */
    public RefundResult $result;
    /**
     * @var string
     * @readonly
     */
    public string $reason;
    /**
     * @var int|null
     * @readonly
     */
    public ?int $days_before_checkin = null;
    /**
     * @var SettlementRefundSplit|null
     * @readonly
     */
    public ?\AmeliaStay\Application\Booking\DTO\SettlementRefundSplit $refund_split = null;
    /**
     * Calculated from the frozen booking policy.
     */
    public const REASON_POLICY = 'policy';
    /**
     * An admin explicitly waived the fee.
     */
    public const REASON_WAIVED = 'waived';
    /**
     * Pending booking without a stored policy snapshot (no fee).
     */
    public const REASON_PENDING_WITHOUT_SNAPSHOT = 'pending_without_snapshot';
    /**
     * Constructor.
     *
     * @param RefundResult               $result              Penalty, refund, amount due and retained amount.
     * @param string                     $reason              One of the REASON_* constants.
     * @param int|null                   $days_before_checkin Actual days before check-in the rule was matched at
     *                                                        (0 for a no-show); null when no rule was matched.
     * @param SettlementRefundSplit|null $refund_split        Automatic vs manual part of the refund.
     */
    public function __construct(RefundResult $result, string $reason, ?int $days_before_checkin = null, ?\AmeliaStay\Application\Booking\DTO\SettlementRefundSplit $refund_split = null)
    {
        $this->result = $result;
        $this->reason = $reason;
        $this->days_before_checkin = $days_before_checkin;
        $this->refund_split = $refund_split;
    }
    /**
     * Copy with the refund split.
     *
     * @param SettlementRefundSplit $split Automatic vs manual refund.
     */
    public function with_refund_split(\AmeliaStay\Application\Booking\DTO\SettlementRefundSplit $split): self
    {
        return new self($this->result, $this->reason, $this->days_before_checkin, $split);
    }
    /**
     * Audit / REST payload.
     *
     * @return array<string, mixed>
     */
    public function to_array(): array
    {
        return $this->result->to_array() + array('reason' => $this->reason, 'days_before_checkin' => $this->days_before_checkin, 'refund_split' => ($nullsafeVariable1 = $this->refund_split) ? $nullsafeVariable1->to_array() : null);
    }
}
