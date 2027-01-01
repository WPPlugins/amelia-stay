<?php

/**
 * What a booking policy means for one stay, as facts.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Booking\DTO;

defined( 'ABSPATH' ) || exit;

/**
 * Amounts and calendar dates of a booking policy for one stay, before any wording.
 *
 * {@see \AmeliaStay\Application\Booking\Port\BookingPolicySummaryTextInterface} turns it into
 * sentences in the site language.
 */
final class BookingPolicySummaryTerms
{
    /**
     * @var string
     * @readonly
     */
    public string $currency;
    /**
     * @var int
     * @readonly
     */
    public int $total_cents;
    /**
     * @var int
     * @readonly
     */
    public int $due_now_cents;
    /**
     * @var string
     * @readonly
     */
    public string $rest_due;
    /**
     * @var string|null
     * @readonly
     */
    public ?string $rest_due_date;
    /**
     * @var array<int, array{from: string|null, until: string|null, fee_cents: int, non_refundable: bool}>
     * @readonly
     */
    public array $cancellation_windows;
    /**
     * @var string|null
     * @readonly
     */
    public ?string $free_ended_on = null;
    public const REST_NONE = 'none';
    public const REST_AT_PROPERTY = 'at_property';
    public const REST_BY_DATE = 'by_date';
    /**
     * Constructor.
     *
     * @param string                                                                                         $currency             ISO 4217 code of every amount.
     * @param int                                                                                            $total_cents          Total of the stay with taxes and fees.
     * @param int                                                                                            $due_now_cents        Amount paid at booking.
     * @param string                                                                                         $rest_due             When the rest is paid: one of the REST_* constants.
     * @param string|null                                                                                    $rest_due_date        Date (Y-m-d) the rest is due by; set for REST_BY_DATE only.
     * @param array<int, array{from: string|null, until: string|null, fee_cents: int, non_refundable: bool}> $cancellation_windows Open cancellation windows, earliest first. `from` is null for the window a cancellation made today falls into; `until` is null for the window that runs to arrival.
     * @param string|null                                                                                    $free_ended_on        Last day (Y-m-d) of a free cancellation window that closed before today; null when cancelling today is free or the policy had no free window.
     */
    public function __construct(string $currency, int $total_cents, int $due_now_cents, string $rest_due, ?string $rest_due_date, array $cancellation_windows, ?string $free_ended_on = null)
    {
        $this->currency = $currency;
        $this->total_cents = $total_cents;
        $this->due_now_cents = $due_now_cents;
        $this->rest_due = $rest_due;
        $this->rest_due_date = $rest_due_date;
        $this->cancellation_windows = $cancellation_windows;
        $this->free_ended_on = $free_ended_on;
    }
    /**
     * Amount that is not paid at booking.
     */
    public function rest_cents(): int
    {
        return $this->total_cents - $this->due_now_cents;
    }
}
