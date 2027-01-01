<?php

/**
 * Amount actually captured by an online gateway.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Payment\ValueObject;

defined( 'ABSPATH' ) || exit;

/** Gateway evidence used to verify a pending payment row. */
final class CapturedPayment
{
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
     * @var string|null
     * @readonly
     */
    public ?string $charge_id = null;
    /**
     * Constructor.
     *
     * @param int         $amount_cents Captured amount in minor units.
     * @param string      $currency     Gateway-reported currency.
     * @param string|null $charge_id    Optional gateway capture identifier.
     */
    public function __construct(int $amount_cents, string $currency, ?string $charge_id = null)
    {
        $this->amount_cents = $amount_cents;
        $this->currency = $currency;
        $this->charge_id = $charge_id;
    }
}
