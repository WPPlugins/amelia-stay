<?php

/**
 * Guest-facing summary of a booking policy for one stay.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Booking\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Booking\DTO\BookingPolicySummaryTerms;
use AmeliaStay\Application\Booking\DTO\CancellationTerms;
use AmeliaStay\Application\Booking\Port\BookingPolicySummaryTextInterface;
use AmeliaStay\Domain\Finance\Service\BalanceDueDateCalculator;
use AmeliaStay\Domain\Finance\ValueObject\BookingPolicySnapshot;
use AmeliaStay\Domain\Shared\ValueObject\Money;
use AmeliaStay\Domain\Shared\ValueObject\PriceFormat;
use DateTimeImmutable;
/**
 * Works out what the guest pays and when, and what cancelling costs and until when, from
 * the policy snapshot a booking freezes. The search results, the checkout and a stored
 * booking therefore describe the same terms with the same amounts and dates.
 *
 * It decides the facts only; the wording, the price format and the date format belong to
 * {@see BookingPolicySummaryTextInterface}. Deadlines are calendar dates of the property,
 * like the stay dates.
 */
class BookingPolicySummaryBuilder
{
    /**
     * @var BookingPolicySummaryTextInterface
     */
    private BookingPolicySummaryTextInterface $text;
    /**
     * Constructor.
     *
     * @param BookingPolicySummaryTextInterface $text Wording in the site language.
     */
    public function __construct(BookingPolicySummaryTextInterface $text)
    {
        $this->text = $text;
    }
    /**
     * Payment and cancellation sentences for a stay.
     *
     * @param BookingPolicySnapshot          $snapshot            Policy and the amounts it applies to.
     * @param DateTimeImmutable              $check_in            Arrival date.
     * @param int                            $days_before_checkin Whole days from today (property time) to arrival; 0 on or after it.
     * @param PriceFormat                    $price_format        Price format from Settings.
     * @param BookingPolicySummaryTerms|null $terms               Precomputed terms of the same stay, when shared with the structured payload.
     *
     * @return array{payment: string, cancellation: string}
     */
    public function build(BookingPolicySnapshot $snapshot, DateTimeImmutable $check_in, int $days_before_checkin, PriceFormat $price_format, ?BookingPolicySummaryTerms $terms = null): array
    {
        return $this->text->describe($terms ?? $this->terms($snapshot, $check_in, $days_before_checkin), $price_format);
    }
    /**
     * Cancellation facts of a stay for a guest booking now.
     *
     * @param BookingPolicySnapshot          $snapshot            Policy and the amounts it applies to.
     * @param DateTimeImmutable              $check_in            Arrival date.
     * @param int                            $days_before_checkin Whole days from today (property time) to arrival; 0 on or after it.
     * @param BookingPolicySummaryTerms|null $terms               Precomputed terms of the same stay, when shared with the wording.
     */
    public function cancellation(BookingPolicySnapshot $snapshot, DateTimeImmutable $check_in, int $days_before_checkin, ?BookingPolicySummaryTerms $terms = null): CancellationTerms
    {
        $terms ??= $this->terms($snapshot, $check_in, $days_before_checkin);
        return CancellationTerms::from_windows($terms->cancellation_windows, $terms->free_ended_on);
    }
    /**
     * Amounts and dates of the policy for a stay.
     *
     * The stay is booked today, the day `$days_before_checkin` counts from, so a balance due
     * date is never before it: inside the offset the rest is due today (AMST-38 D-2), and the
     * sentence names that date like any other.
     *
     * @param BookingPolicySnapshot $snapshot            Policy and the amounts it applies to.
     * @param DateTimeImmutable     $check_in            Arrival date.
     * @param int                   $days_before_checkin Whole days from today (property time) to arrival; 0 on or after it.
     */
    public function terms(BookingPolicySnapshot $snapshot, DateTimeImmutable $check_in, int $days_before_checkin): BookingPolicySummaryTerms
    {
        $days_left = \max(0, $days_before_checkin);
        $total = $snapshot->basis()->grand_total()->amount_cents();
        $deposit = $snapshot->deposit()->amount_cents();
        $due_days = $snapshot->policy()->to_array()['balance_due_days_before'];
        $due_days = null === $due_days ? null : (int) $due_days;
        $rest_due = $this->rest_due($total - $deposit, $due_days);
        $booked_on = $check_in->modify(\sprintf('-%d days', $days_left));
        $windows = $this->cancellation_windows($snapshot, $check_in, $days_left);
        return new BookingPolicySummaryTerms($snapshot->basis()->currency()->value(), $total, $deposit, $rest_due, BookingPolicySummaryTerms::REST_BY_DATE === $rest_due ? BalanceDueDateCalculator::calculate($check_in, $due_days, $total - $deposit, $booked_on) : null, $windows, $this->free_ended_on($snapshot, $check_in, $days_left, $windows));
    }
    /**
     * When the amount that is not paid at booking is due.
     *
     * @param int      $rest     Amount not paid at booking, in minor units.
     * @param int|null $due_days Days before arrival when the rest is due; null when paid at the property.
     */
    private function rest_due(int $rest, ?int $due_days): string
    {
        if ($rest <= 0) {
            return BookingPolicySummaryTerms::REST_NONE;
        }
        return null === $due_days ? BookingPolicySummaryTerms::REST_AT_PROPERTY : BookingPolicySummaryTerms::REST_BY_DATE;
    }
    /**
     * Cancellation windows that are still open, with calendar dates.
     *
     * @param BookingPolicySnapshot $snapshot  Policy and amounts.
     * @param DateTimeImmutable     $check_in  Arrival date.
     * @param int                   $days_left Whole days to arrival.
     *
     * @return array<int, array{from: string|null, until: string|null, fee_cents: int, non_refundable: bool}>
     */
    private function cancellation_windows(BookingPolicySnapshot $snapshot, DateTimeImmutable $check_in, int $days_left): array
    {
        $total = $snapshot->basis()->grand_total()->amount_cents();
        $windows = array();
        $previous = null;
        foreach ($this->fee_windows($snapshot, $days_left) as $window) {
            $windows[] = array('from' => null === $previous ? null : self::day($check_in, $previous - 1), 'until' => null === $window['until'] ? null : self::day($check_in, $window['until']), 'fee_cents' => $window['fee'], 'non_refundable' => $window['fee'] > 0 && $window['fee'] >= $total);
            $previous = $window['until'];
        }
        return $windows;
    }
    /**
     * Open windows in days before arrival, earliest first, neighbours with the same fee merged.
     *
     * The fee of a window is what the policy charges for a cancellation on its last day, so
     * the summary cannot disagree with the settlement of a real cancellation. A fee is capped
     * at the accommodation price, so it takes everything only when no tax or fee is added.
     *
     * @param BookingPolicySnapshot $snapshot  Policy and amounts.
     * @param int                   $days_left Whole days to arrival.
     *
     * @return array<int, array{until: int|null, fee: int}> `until` is the last day of the window; null for the one that runs to arrival.
     */
    private function fee_windows(BookingPolicySnapshot $snapshot, int $days_left): array
    {
        $windows = array();
        foreach (self::window_ends($snapshot) as $days => $until) {
            if (null !== $until && $until > $days_left) {
                continue;
            }
            $fee = self::fee($snapshot, $days);
            $open = \count($windows) - 1;
            if ($open >= 0 && $windows[$open]['fee'] === $fee) {
                $windows[$open]['until'] = $until;
                continue;
            }
            $windows[] = array('until' => $until, 'fee' => $fee);
        }
        return $windows;
    }
    /**
     * Last day of the latest free window that closed before today, when cancelling today costs a fee.
     *
     * A guest who books after the free deadline sees why cancelling costs money (AMST-393).
     *
     * @param BookingPolicySnapshot                                                                          $snapshot  Policy and amounts.
     * @param DateTimeImmutable                                                                              $check_in  Arrival date.
     * @param int                                                                                            $days_left Whole days to arrival.
     * @param array<int, array{from: string|null, until: string|null, fee_cents: int, non_refundable: bool}> $windows   Open windows, earliest first.
     */
    private function free_ended_on(BookingPolicySnapshot $snapshot, DateTimeImmutable $check_in, int $days_left, array $windows): ?string
    {
        $current = \reset($windows);
        if (\false === $current || 0 === $current['fee_cents']) {
            return null;
        }
        $ended = null;
        foreach (self::window_ends($snapshot) as $days => $until) {
            if (null !== $until && $until > $days_left && 0 === self::fee($snapshot, $days)) {
                $ended = $until;
            }
        }
        return null === $ended ? null : self::day($check_in, $ended);
    }
    /**
     * Rule thresholds, furthest from arrival first, each with the last day of its window.
     *
     * @param BookingPolicySnapshot $snapshot Policy and amounts.
     *
     * @return array<int, int|null> Days before arrival of each rule => last day of its window in days before arrival; null for the window that runs to arrival.
     */
    private static function window_ends(BookingPolicySnapshot $snapshot): array
    {
        $thresholds = \array_map('intval', \array_column($snapshot->policy()->to_array()['rules'], 'days_before_checkin'));
        \rsort($thresholds);
        $last = \count($thresholds) - 1;
        $ends = array();
        foreach ($thresholds as $index => $days) {
            $ends[$days] = $index === $last || 0 === $days ? null : $days;
        }
        return $ends;
    }
    /**
     * Fee the policy charges for a cancellation a number of days before arrival.
     *
     * @param BookingPolicySnapshot $snapshot Policy and amounts.
     * @param int                   $days     Days before arrival.
     */
    private static function fee(BookingPolicySnapshot $snapshot, int $days): int
    {
        return $snapshot->policy()->calculate_settlement($snapshot->basis(), Money::from_minor_units(0, $snapshot->basis()->currency()), $days)->penalty_amount()->amount_cents();
    }
    /**
     * Calendar date a number of days before arrival.
     *
     * @param DateTimeImmutable $check_in Arrival date.
     * @param int               $days     Days before arrival.
     */
    private static function day(DateTimeImmutable $check_in, int $days): string
    {
        return $check_in->modify(\sprintf('-%d days', $days))->format('Y-m-d');
    }
}
