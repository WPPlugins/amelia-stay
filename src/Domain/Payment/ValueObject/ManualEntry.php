<?php

/**
 * What staff entered for money received outside a gateway.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Payment\ValueObject;

defined( 'ABSPATH' ) || exit;

use DateTimeImmutable;
/**
 * Reference, note and received time of a manually recorded payment, and the
 * date an expected bank transfer is due.
 */
final class ManualEntry
{
    /**
     * @var string|null
     * @readonly
     */
    public ?string $reference = null;
    /**
     * @var string|null
     * @readonly
     */
    public ?string $note = null;
    /**
     * @var DateTimeImmutable|null
     * @readonly
     */
    public ?DateTimeImmutable $received_at = null;
    /**
     * @var string|null
     * @readonly
     */
    public ?string $due_date = null;
    /**
     * Constructor.
     *
     * @param string|null            $reference   Receipt or bank reference.
     * @param string|null            $note        Optional staff note.
     * @param DateTimeImmutable|null $received_at When the money was received (UTC); null when it equals created_at.
     * @param string|null            $due_date    Calendar date (Y-m-d, property timezone) the guest was told to pay by; null when no date was promised.
     */
    public function __construct(?string $reference = null, ?string $note = null, ?DateTimeImmutable $received_at = null, ?string $due_date = null)
    {
        $this->reference = $reference;
        $this->note = $note;
        $this->received_at = $received_at;
        $this->due_date = $due_date;
    }
}
