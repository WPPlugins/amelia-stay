<?php

/**
 * Money returned to the guest outside a payment gateway.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Payment\DTO;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Payment\ValueObject\ManualEntry;
/** Immutable manual refund input (AMST-184). */
final class RecordRefundRequest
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
    public int $payment_id;
    /**
     * @var int
     * @readonly
     */
    public int $amount_cents;
    /**
     * @var string
     * @readonly
     */
    public string $method;
    /**
     * @var ManualEntry
     * @readonly
     */
    public ManualEntry $entry;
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
    public ?int $booking_id = null;
    /**
     * @var string|null
     * @readonly
     */
    public ?string $adjustment_reason = null;
    /**
     * Constructor.
     *
     * @param int         $property_id       Property scope.
     * @param int         $payment_id        Manual payment the money is returned from.
     * @param int         $amount_cents      Returned amount.
     * @param string      $method            Cash, external terminal or bank transfer.
     * @param ManualEntry $entry             Reference, note and when the money was returned (null means now).
     * @param string      $request_id        Stable submission identifier.
     * @param int         $actor_id          Staff user identifier.
     * @param int|null    $booking_id        Booking the caller addressed; the payment must belong to it when given.
     * @param string|null $adjustment_reason Also write off the balance this refund reopens on a finished stay, with this
     *                                       reason (the note when empty); null records the refund alone (AMST-159).
     */
    public function __construct(int $property_id, int $payment_id, int $amount_cents, string $method, ManualEntry $entry, string $request_id, int $actor_id, ?int $booking_id = null, ?string $adjustment_reason = null)
    {
        $this->property_id = $property_id;
        $this->payment_id = $payment_id;
        $this->amount_cents = $amount_cents;
        $this->method = $method;
        $this->entry = $entry;
        $this->request_id = $request_id;
        $this->actor_id = $actor_id;
        $this->booking_id = $booking_id;
        $this->adjustment_reason = $adjustment_reason;
    }
    /**
     * Whether the refund should also settle the balance it reopens.
     */
    public function wants_adjustment(): bool
    {
        return null !== $this->adjustment_reason;
    }
    /**
     * Reason recorded on the adjustment: the explicit reason, or the refund note.
     */
    public function effective_adjustment_reason(): string
    {
        $reason = \trim((string) $this->adjustment_reason);
        return '' !== $reason ? $reason : \trim((string) $this->entry->note);
    }
}
