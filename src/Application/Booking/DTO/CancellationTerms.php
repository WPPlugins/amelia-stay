<?php

/**
 * Structured guest-facing cancellation terms of a priced stay.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Booking\DTO;

defined( 'ABSPATH' ) || exit;

/** Cancellation facts for a guest booking now, without parsing the policy wording. */
final class CancellationTerms
{
    /**
     * @var string|null
     * @readonly
     */
    public ?string $free_until;
    /**
     * @var bool
     * @readonly
     */
    public bool $free_before_arrival;
    /**
     * @var bool
     * @readonly
     */
    public bool $non_refundable;
    /**
     * @var int
     * @readonly
     */
    public int $fee_now_cents;
    /**
     * @var string|null
     * @readonly
     */
    public ?string $free_ended_on;
    /**
     * Constructor.
     *
     * @param string|null $free_until          Last free cancellation date, inclusive (Y-m-d).
     * @param bool        $free_before_arrival Cancellation is free at any time before arrival.
     * @param bool        $non_refundable      Cancelling now costs the full stay total.
     * @param int         $fee_now_cents       Fee for cancelling now, in minor currency units.
     * @param string|null $free_ended_on       Last day of a free window that closed before today (Y-m-d); null when cancelling now is free.
     */
    private function __construct(?string $free_until, bool $free_before_arrival, bool $non_refundable, int $fee_now_cents, ?string $free_ended_on)
    {
        $this->free_until = $free_until;
        $this->free_before_arrival = $free_before_arrival;
        $this->non_refundable = $non_refundable;
        $this->fee_now_cents = $fee_now_cents;
        $this->free_ended_on = $free_ended_on;
    }
    /**
     * Read the first open window, which contains a cancellation made now.
     *
     * @param array<int, array{from: string|null, until: string|null, fee_cents: int, non_refundable: bool}> $windows       Open cancellation windows, earliest first.
     * @param string|null                                                                                    $free_ended_on Last day of a free window that already closed (Y-m-d), if any.
     */
    public static function from_windows(array $windows, ?string $free_ended_on = null): self
    {
        $window = \reset($windows);
        if (\false === $window) {
            return new self(null, \false, \false, 0, null);
        }
        $free = 0 === $window['fee_cents'];
        return new self($free ? $window['until'] : null, $free && null === $window['until'], $window['non_refundable'], $window['fee_cents'], $free ? null : $free_ended_on);
    }
    /**
     * Public quote payload.
     *
     * @return array{free_until: string|null, free_before_arrival: bool, non_refundable: bool, fee_now_cents: int, free_ended_on: string|null}
     */
    public function to_array(): array
    {
        return array('free_until' => $this->free_until, 'free_before_arrival' => $this->free_before_arrival, 'non_refundable' => $this->non_refundable, 'fee_now_cents' => $this->fee_now_cents, 'free_ended_on' => $this->free_ended_on);
    }
}
