<?php

/**
 * Mark a bank transfer as received.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Payment\DTO;

defined( 'ABSPATH' ) || exit;

use DateTimeImmutable;
/** Immutable admin confirmation that a bank transfer arrived. */
final class MarkReceivedRequest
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
     * @var DateTimeImmutable
     * @readonly
     */
    public DateTimeImmutable $received_at;
    /**
     * @var string
     * @readonly
     */
    public string $reference;
    /**
     * @var string
     * @readonly
     */
    public string $note;
    /**
     * @var int
     * @readonly
     */
    public int $actor_id;
    /**
     * @var int|null
     * @readonly
     */
    public ?int $amount_cents = null;
    /**
     * Constructor.
     *
     * @param int               $property_id Property scope.
     * @param int               $payment_id  Pending bank transfer.
     * @param DateTimeImmutable $received_at When the money arrived.
     * @param string            $reference   Bank reference.
     * @param string            $note        Optional staff note.
     * @param int               $actor_id    Admin user identifier.
     * @param int|null          $amount_cents Received amount; null keeps the expected amount.
     */
    public function __construct(int $property_id, int $payment_id, DateTimeImmutable $received_at, string $reference, string $note, int $actor_id, ?int $amount_cents = null)
    {
        $this->property_id = $property_id;
        $this->payment_id = $payment_id;
        $this->received_at = $received_at;
        $this->reference = $reference;
        $this->note = $note;
        $this->actor_id = $actor_id;
        $this->amount_cents = $amount_cents;
    }
}
