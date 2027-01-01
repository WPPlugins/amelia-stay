<?php

/**
 * How a settlement refund splits between gateway and manual refunds.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Booking\DTO;

defined( 'ABSPATH' ) || exit;

/**
 * Automatic: online payments the refund hook asks the gateway to return after the action is committed.
 * Manual: the rest (cash, bank transfer, external terminal), which staff return by hand.
 *
 * Neither part is a completed refund.
 */
final class SettlementRefundSplit
{
    /**
     * @var int
     * @readonly
     */
    public int $automatic_cents;
    /**
     * @var int
     * @readonly
     */
    public int $manual_cents;
    /**
     * @var string[]
     * @readonly
     */
    public array $automatic_methods = array();
    /**
     * @var string[]
     * @readonly
     */
    public array $manual_methods = array();
    /**
     * Constructor.
     *
     * @param int      $automatic_cents   Refund the gateway is asked for on commit.
     * @param int      $manual_cents      Refund staff return by hand.
     * @param string[] $automatic_methods Payment methods the automatic part goes back to.
     * @param string[] $manual_methods    Manual payment methods still holding money.
     */
    public function __construct(int $automatic_cents, int $manual_cents, array $automatic_methods = array(), array $manual_methods = array())
    {
        $this->automatic_cents = $automatic_cents;
        $this->manual_cents = $manual_cents;
        $this->automatic_methods = $automatic_methods;
        $this->manual_methods = $manual_methods;
    }
    /**
     * Split of a refund, given what the gateways would return.
     *
     * @param int      $refund_cents      Settlement refund.
     * @param int      $automatic_cents   Gateway refund after the newest-first retention.
     * @param string[] $automatic_methods Methods the automatic part goes back to.
     * @param string[] $manual_methods    Manual methods still holding money.
     */
    public static function of(int $refund_cents, int $automatic_cents, array $automatic_methods, array $manual_methods): self
    {
        $refund = \max(0, $refund_cents);
        $automatic = \min($refund, \max(0, $automatic_cents));
        $manual = $refund - $automatic;
        return new self($automatic, $manual, $automatic > 0 ? $automatic_methods : array(), $manual > 0 ? $manual_methods : array());
    }
    /**
     * REST / audit shape.
     *
     * @return array{automatic_cents:int,manual_cents:int,automatic_methods:list<string>,manual_methods:list<string>}
     */
    public function to_array(): array
    {
        return array('automatic_cents' => $this->automatic_cents, 'manual_cents' => $this->manual_cents, 'automatic_methods' => $this->automatic_methods, 'manual_methods' => $this->manual_methods);
    }
}
