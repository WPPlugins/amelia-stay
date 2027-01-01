<?php

/**
 * Cancellation or no-show settlement outcome of a payment.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Payment\ValueObject;

defined( 'ABSPATH' ) || exit;

/**
 * Amount the property keeps from a payment and why.
 */
final class PaymentSettlement
{
    /**
     * @var int
     * @readonly
     */
    public int $retained_amount_cents = 0;
    /**
     * @var string
     * @readonly
     */
    public string $reason = 'none';
    /**
     * Constructor.
     *
     * @param int    $retained_amount_cents Amount kept after settlement.
     * @param string $reason                Settlement reason key ('none', 'refunded', 'cancellation_penalty', 'no_show_fee').
     */
    public function __construct(int $retained_amount_cents = 0, string $reason = 'none')
    {
        $this->retained_amount_cents = $retained_amount_cents;
        $this->reason = $reason;
    }
}
