<?php

/**
 * Optional details staff add to a recorded payment.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Payment\DTO;

defined( 'ABSPATH' ) || exit;

use DateTimeImmutable;
/** When the money arrived and a free-text note. */
final class ManualPaymentDetails
{
    /**
     * @var DateTimeImmutable|null
     * @readonly
     */
    public ?DateTimeImmutable $received_at = null;
    /**
     * @var string
     * @readonly
     */
    public string $note = '';
    /**
     * @var int|null
     * @readonly
     */
    public ?int $pending_payment_id = null;
    /**
     * Constructor.
     *
     * @param DateTimeImmutable|null $received_at When the money was received; null means now.
     * @param string                 $note        Optional staff note.
     * @param int|null               $pending_payment_id Expected transfer explicitly selected for confirmation.
     */
    public function __construct(?DateTimeImmutable $received_at = null, string $note = '', ?int $pending_payment_id = null)
    {
        $this->received_at = $received_at;
        $this->note = $note;
        $this->pending_payment_id = $pending_payment_id;
    }
}
