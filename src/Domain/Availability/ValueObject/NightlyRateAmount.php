<?php

/**
 * One night price line for availability totals.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Availability\ValueObject;

defined( 'ABSPATH' ) || exit;

/**
 * Nightly price line on an availability quote.
 */
final class NightlyRateAmount
{
    /**
     * @var string
     */
    private string $date;
    /**
     * @var int
     */
    private int $amount_cents;
    /**
     * Constructor.
     *
     * @param string $date         Stay night (Y-m-d).
     * @param int    $amount_cents Price in minor units.
     */
    public function __construct(string $date, int $amount_cents)
    {
        $this->date = $date;
        $this->amount_cents = $amount_cents;
    }
    /**
     * Stay night (Y-m-d).
     */
    public function date(): string
    {
        return $this->date;
    }
    /**
     * Amount in minor currency units.
     */
    public function amount_cents(): int
    {
        return $this->amount_cents;
    }
}
