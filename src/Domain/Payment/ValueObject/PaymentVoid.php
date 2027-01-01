<?php

/**
 * Who voided a payment, when and why.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Payment\ValueObject;

defined( 'ABSPATH' ) || exit;

use DateTimeImmutable;
/**
 * Void record kept on a payment entered by mistake.
 */
final class PaymentVoid
{
    /**
     * @var DateTimeImmutable
     * @readonly
     */
    public DateTimeImmutable $at;
    /**
     * @var int
     * @readonly
     */
    public int $by;
    /**
     * @var string
     * @readonly
     */
    public string $reason;
    /**
     * Constructor.
     *
     * @param DateTimeImmutable $at     UTC time of the void.
     * @param int               $by     Admin user who voided the payment.
     * @param string            $reason Required explanation.
     */
    public function __construct(DateTimeImmutable $at, int $by, string $reason)
    {
        $this->at = $at;
        $this->by = $by;
        $this->reason = $reason;
    }
}
