<?php

/**
 * Void payment input.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Payment\DTO;

defined( 'ABSPATH' ) || exit;

/** Immutable request to void a manually recorded payment. */
final class VoidPaymentRequest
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
     * @var string
     * @readonly
     */
    public string $reason;
    /**
     * @var int
     * @readonly
     */
    public int $actor_id;
    /**
     * Constructor.
     *
     * @param int    $property_id Property scope.
     * @param int    $payment_id  Payment to void.
     * @param string $reason      Required explanation.
     * @param int    $actor_id    Admin user identifier.
     */
    public function __construct(int $property_id, int $payment_id, string $reason, int $actor_id)
    {
        $this->property_id = $property_id;
        $this->payment_id = $payment_id;
        $this->reason = $reason;
        $this->actor_id = $actor_id;
    }
}
