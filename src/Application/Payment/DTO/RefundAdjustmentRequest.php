<?php

/**
 * Balance adjustment that settles what a refund reopened.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Payment\DTO;

defined( 'ABSPATH' ) || exit;

/**
 * Immutable input for the adjustment recorded together with a refund on a finished stay (AMST-159).
 */
final class RefundAdjustmentRequest
{
    /**
     * @var int
     * @readonly
     */
    public int $property_id;
    /**
     * @var int
     * @readonly
     */
    public int $booking_id;
    /**
     * @var int
     * @readonly
     */
    public int $amount_cents;
    /**
     * @var string
     * @readonly
     */
    public string $reason;
    /**
     * @var string
     * @readonly
     */
    public string $request_id;
    /**
     * @var int
     * @readonly
     */
    public int $actor_id;
    /**
     * @var int
     * @readonly
     */
    public int $payment_id;
    /**
     * @var int|null
     * @readonly
     */
    public ?int $refund_payment_id;
    /**
     * Constructor.
     *
     * @param int      $property_id       Property scope.
     * @param int      $booking_id        Booking the refund belongs to.
     * @param int      $amount_cents      Balance the refund reopened; what gets written off.
     * @param string   $reason            Why the guest owes less; required.
     * @param string   $request_id        Submission identifier shared with the refund.
     * @param int      $actor_id          Staff user identifier.
     * @param int      $payment_id        Payment the refund returns money from.
     * @param int|null $refund_payment_id Persisted refund record; null when the gateway row could not be located.
     */
    public function __construct(int $property_id, int $booking_id, int $amount_cents, string $reason, string $request_id, int $actor_id, int $payment_id, ?int $refund_payment_id)
    {
        $this->property_id = $property_id;
        $this->booking_id = $booking_id;
        $this->amount_cents = $amount_cents;
        $this->reason = $reason;
        $this->request_id = $request_id;
        $this->actor_id = $actor_id;
        $this->payment_id = $payment_id;
        $this->refund_payment_id = $refund_payment_id;
    }
}
