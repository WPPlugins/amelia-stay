<?php

/**
 * Money received outside a payment gateway.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Payment\DTO;

defined( 'ABSPATH' ) || exit;

/** Immutable manual payment input. */
final class RecordPaymentRequest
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
    public string $currency;
    /**
     * @var string
     * @readonly
     */
    public string $method;
    /**
     * @var string
     * @readonly
     */
    public string $reference;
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
     * @var ManualPaymentDetails
     * @readonly
     */
    public \AmeliaStay\Application\Payment\DTO\ManualPaymentDetails $details;
    /**
     * Constructor.
     *
     * @param int                  $property_id Property scope.
     * @param int                  $booking_id Booking identifier.
     * @param int                  $amount_cents Received amount.
     * @param string               $currency Booking currency.
     * @param string               $method Cash, external terminal or bank transfer.
     * @param string               $reference Receipt reference.
     * @param string               $request_id Stable submission identifier.
     * @param int                  $actor_id Staff user identifier.
     * @param ManualPaymentDetails $details Received date and note.
     */
    public function __construct(int $property_id, int $booking_id, int $amount_cents, string $currency, string $method, string $reference, string $request_id, int $actor_id, ?\AmeliaStay\Application\Payment\DTO\ManualPaymentDetails $details = null)
    {
        $details ??= new \AmeliaStay\Application\Payment\DTO\ManualPaymentDetails();
        $this->property_id = $property_id;
        $this->booking_id = $booking_id;
        $this->amount_cents = $amount_cents;
        $this->currency = $currency;
        $this->method = $method;
        $this->reference = $reference;
        $this->request_id = $request_id;
        $this->actor_id = $actor_id;
        $this->details = $details;
    }
}
