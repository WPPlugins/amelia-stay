<?php

/**
 * Staff input for reducing what a booking owes.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Payment\DTO;

defined( 'ABSPATH' ) || exit;

/** Immutable balance adjustment input (AMST-159). */
final class AdjustBalanceRequest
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
     * @var int|null
     * @readonly
     */
    public ?int $payment_id = null;
    /**
     * Constructor.
     *
     * @param int      $property_id  Property scope.
     * @param int      $booking_id   Booking whose balance goes down.
     * @param int      $amount_cents Amount the obligation is reduced by; at most the balance due.
     * @param string   $reason       Why the guest owes less; required.
     * @param string   $request_id   Stable submission identifier.
     * @param int      $actor_id     Staff user identifier.
     * @param int|null $payment_id   Transaction staff started from, so its drawer activity shows the adjustment.
     */
    public function __construct(int $property_id, int $booking_id, int $amount_cents, string $reason, string $request_id, int $actor_id, ?int $payment_id = null)
    {
        $this->property_id = $property_id;
        $this->booking_id = $booking_id;
        $this->amount_cents = $amount_cents;
        $this->reason = $reason;
        $this->request_id = $request_id;
        $this->actor_id = $actor_id;
        $this->payment_id = $payment_id;
    }
}
