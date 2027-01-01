<?php

/**
 * Guest-facing summary of a booking policy.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Finance\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Finance\Service\BalanceDueDateCalculator;
use AmeliaStay\Application\Finance\DTO\BookingPolicySummary;
use AmeliaStay\Application\Finance\Port\BookingPolicyWordingInterface as Wording;
use AmeliaStay\Domain\Finance\Entity\CancellationPolicy;
use AmeliaStay\Domain\Finance\ValueObject\BookingPolicySnapshot;
use AmeliaStay\Domain\Finance\ValueObject\DepositType;
use AmeliaStay\Domain\Finance\ValueObject\PenaltyType;
use DateTimeImmutable;
use DateTimeZone;
/**
 * The public catalog and the confirmation email read the policy text here, so a guest
 * is told the same terms before and after booking (AMST-290).
 *
 * Without a stay the deadlines are relative ("3 days before check‑in"). With a check-in
 * date the same sentence prints them as calendar dates. Amounts are never part of the text.
 * Told on a given day, a booking's cancellation terms leave out the periods that have
 * already ended, as the quote does before booking.
 *
 * This class decides what is said; the words and the date format come from the wording port.
 */
final class BookingPolicySummaryService
{
    /**
     * @var Wording
     * @readonly
     */
    private Wording $wording;
    /**
     * Constructor.
     *
     * @param Wording $wording Words and date format in the site's language.
     */
    public function __construct(Wording $wording)
    {
        $this->wording = $wording;
    }
    /**
     * Summarize the terms of a policy, whatever the booking costs.
     *
     * @param CancellationPolicy     $policy   Policy.
     * @param DateTimeImmutable|null $check_in Arrival date of the stay; null when no stay is known.
     */
    public function for_policy(CancellationPolicy $policy, ?DateTimeImmutable $check_in = null): BookingPolicySummary
    {
        return $this->summarize($policy, $check_in, \true);
    }
    /**
     * Summarize a policy for a booking whose amounts are known.
     *
     * The terms are the same, but a balance is mentioned only when the deposit leaves one:
     * a one-night stay under a first-night deposit has nothing left to pay, so the text
     * does not promise a balance date.
     *
     * With the days left before arrival, the cancellation terms are the ones still open on
     * that day: a guest who booked after the free cancellation deadline is not told that
     * cancelling is free until a date that has passed. The payment terms do not change; a
     * balance date never falls before the day the stay was booked (AMST-38 D-2).
     *
     * @param BookingPolicySnapshot  $snapshot  Policy with the booking amounts it was frozen with.
     * @param DateTimeImmutable      $check_in  Arrival date of the stay.
     * @param int|null               $days_left Whole days from today (property time) to arrival, 0 on or after it;
     *                                          null tells every period of the policy.
     * @param DateTimeImmutable|null $booked_on Day the stay was booked, in the property timezone; null counts back from arrival only.
     */
    public function for_snapshot(BookingPolicySnapshot $snapshot, DateTimeImmutable $check_in, ?int $days_left = null, ?DateTimeImmutable $booked_on = null): BookingPolicySummary
    {
        $balance_remains = $snapshot->deposit()->amount_cents() < $snapshot->basis()->grand_total()->amount_cents();
        return $this->summarize($snapshot->policy(), $check_in, $balance_remains, $days_left, $booked_on);
    }
    /**
     * Build the summary.
     *
     * @param CancellationPolicy     $policy          Policy.
     * @param DateTimeImmutable|null $check_in        Arrival date, when known.
     * @param bool                   $balance_remains Whether something is left to pay after the deposit.
     * @param int|null               $days_left       Whole days to arrival; null for every cancellation period.
     * @param DateTimeImmutable|null $booked_on       Day the stay was booked; the balance is never due before it.
     */
    private function summarize(CancellationPolicy $policy, ?DateTimeImmutable $check_in, bool $balance_remains, ?int $days_left = null, ?DateTimeImmutable $booked_on = null): BookingPolicySummary
    {
        $terms = $policy->to_array();
        $payment = $this->payment_line($terms, $check_in, $balance_remains, $booked_on);
        $cancellation = $this->cancellation_line(self::open_rules(\array_values($terms['rules']), $days_left), $check_in);
        $line = $this->wording->phrase(Wording::LINE, array($payment, $cancellation));
        return new BookingPolicySummary($policy->name(), $payment, $cancellation, $line, $this->wording->phrase(Wording::NAMED, array($policy->name(), $line)));
    }
    /**
     * Deposit and balance terms.
     *
     * @param array<string, mixed>   $terms           Policy terms.
     * @param DateTimeImmutable|null $check_in        Arrival date, when known.
     * @param bool                   $balance_remains Whether something is left to pay after the deposit.
     * @param DateTimeImmutable|null $booked_on       Day the stay was booked; the balance is never due before it.
     */
    private function payment_line(array $terms, ?DateTimeImmutable $check_in, bool $balance_remains, ?DateTimeImmutable $booked_on): string
    {
        $type = (string) $terms['deposit_type'];
        $deposit = $this->deposit_phrase($type, (string) $terms['deposit_value']);
        if (DepositType::FullPrepayment()->value === $type || !$balance_remains) {
            return $deposit;
        }
        $days = $terms['balance_due_days_before'];
        return $this->join($deposit, $this->balance_phrase(DepositType::None()->value === $type, null === $days ? null : (int) $days, $check_in, $booked_on));
    }
    /**
     * What is paid at booking.
     *
     * @param string $type  Deposit type.
     * @param string $value Deposit percentage as a decimal string.
     */
    private function deposit_phrase(string $type, string $value): string
    {
        if (DepositType::Percentage()->value === $type) {
            return $this->wording->phrase(Wording::DEPOSIT_PERCENT, array(self::number($value)));
        }
        if (DepositType::FirstNight()->value === $type) {
            return $this->wording->phrase(Wording::DEPOSIT_FIRST_NIGHT);
        }
        if (DepositType::FullPrepayment()->value === $type) {
            return $this->wording->phrase(Wording::DEPOSIT_FULL);
        }
        return $this->wording->phrase(Wording::DEPOSIT_NONE);
    }
    /**
     * When the rest is paid.
     *
     * @param bool                   $no_deposit Whether nothing is paid at booking.
     * @param int|null               $days       Days before check-in the balance is due; null at the property.
     * @param DateTimeImmutable|null $check_in   Arrival date, when known.
     * @param DateTimeImmutable|null $booked_on  Day the stay was booked; the date never falls before it.
     */
    private function balance_phrase(bool $no_deposit, ?int $days, ?DateTimeImmutable $check_in, ?DateTimeImmutable $booked_on): string
    {
        if (null === $days) {
            return $this->wording->phrase($no_deposit ? Wording::PAY_AT_PROPERTY : Wording::BALANCE_AT_PROPERTY);
        }
        if (0 === $days) {
            return $this->wording->phrase($no_deposit ? Wording::PAY_ON_ARRIVAL : Wording::BALANCE_ON_ARRIVAL);
        }
        if (null !== $check_in) {
            return $this->wording->phrase($no_deposit ? Wording::PAY_BY_DATE : Wording::BALANCE_BY_DATE, array(null === $booked_on ? $this->date_label($check_in, $days) : $this->due_label($check_in, $days, $booked_on)));
        }
        return $this->wording->counted($no_deposit ? Wording::PAY_DAYS_BEFORE : Wording::BALANCE_DAYS_BEFORE, $days, array($days));
    }
    /**
     * Rules whose cancellation period has not ended a number of days before arrival.
     *
     * A period ends on its rule's deadline and is still open on that day; the last period
     * runs to arrival and never ends. The quote applies the same rule before booking, in
     * BookingPolicySummaryBuilder::fee_windows().
     *
     * @param array<int, array<string, mixed>> $rules     Rules, descending by days before check-in.
     * @param int|null                         $days_left Whole days to arrival; null keeps every rule.
     *
     * @return array<int, array<string, mixed>> Open rules, in the same order.
     */
    private static function open_rules(array $rules, ?int $days_left): array
    {
        if (null === $days_left) {
            return $rules;
        }
        $last = \count($rules) - 1;
        $open = \array_filter($rules, static fn(array $rule, int $index): bool => $index === $last || (int) $rule['days_before_checkin'] <= \max(0, $days_left), \ARRAY_FILTER_USE_BOTH);
        return \array_values($open);
    }
    /**
     * Cancellation fees from the earliest deadline to no-show.
     *
     * @param array<int, array<string, mixed>> $rules    Rules, descending by days before check-in.
     * @param DateTimeImmutable|null           $check_in Arrival date, when known.
     */
    private function cancellation_line(array $rules, ?DateTimeImmutable $check_in): string
    {
        if (1 === \count($rules)) {
            return $this->wording->phrase(Wording::ANY_TIME, array($this->fee_phrase($rules[0], \true)));
        }
        $segments = array();
        foreach (\array_keys($rules) as $index) {
            $segments[] = $this->segment($rules, $index, $check_in);
        }
        $last = \count($segments) - 1;
        $segments[$last] = $this->wording->phrase(Wording::INCLUDING_NO_SHOW, array($segments[$last]));
        return (string) \array_reduce(\array_slice($segments, 1), fn(string $line, string $segment): string => $this->join($line, $segment), $segments[0]);
    }
    /**
     * One cancellation period and its fee.
     *
     * @param array<int, array<string, mixed>> $rules    Rules, descending by days before check-in.
     * @param int                              $index    Position of the rule.
     * @param DateTimeImmutable|null           $check_in Arrival date, when known.
     */
    private function segment(array $rules, int $index, ?DateTimeImmutable $check_in): string
    {
        if (0 === $index) {
            return $this->until_phrase($this->fee_phrase($rules[0], \true), (int) $rules[0]['days_before_checkin'], $check_in);
        }
        $fee = $this->fee_phrase($rules[$index], \false);
        if (1 === $index) {
            return $this->wording->phrase(Wording::THEN, array($fee));
        }
        return $this->from_phrase($fee, (int) $rules[$index - 1]['days_before_checkin'] - 1, $check_in);
    }
    /**
     * Fee that applies up to a deadline.
     *
     * @param string                 $fee      Fee phrase.
     * @param int                    $days     Days before check-in of the deadline.
     * @param DateTimeImmutable|null $check_in Arrival date, when known.
     */
    private function until_phrase(string $fee, int $days, ?DateTimeImmutable $check_in): string
    {
        if (null !== $check_in) {
            return $this->wording->phrase(Wording::UNTIL_DATE, array($fee, $this->date_label($check_in, $days)));
        }
        return $this->wording->counted(Wording::UNTIL_DAYS, $days, array($fee, $days));
    }
    /**
     * Fee that applies from a day on.
     *
     * @param string                 $fee      Fee phrase.
     * @param int                    $days     Days before check-in of the first day the fee applies.
     * @param DateTimeImmutable|null $check_in Arrival date, when known.
     */
    private function from_phrase(string $fee, int $days, ?DateTimeImmutable $check_in): string
    {
        if (null !== $check_in) {
            return $this->wording->phrase(Wording::FROM_DATE, array($fee, $this->date_label($check_in, $days)));
        }
        if ($days < 1) {
            return $this->wording->phrase(Wording::ON_ARRIVAL_DAY, array($fee));
        }
        return $this->wording->counted(Wording::FROM_DAYS, $days, array($fee, $days));
    }
    /**
     * Fee of one rule.
     *
     * @param array<string, mixed> $rule    Rule terms.
     * @param bool                 $leading Whether the phrase starts the line.
     */
    private function fee_phrase(array $rule, bool $leading): string
    {
        $type = (string) $rule['penalty_type'];
        $value = (string) $rule['penalty_value'];
        $percent = PenaltyType::Percentage()->value === $type ? (float) $value : null;
        if (PenaltyType::None()->value === $type || 0.0 === $percent) {
            return $this->wording->phrase($leading ? Wording::FEE_FREE : Wording::FEE_FREE_INLINE);
        }
        if (PenaltyType::Full()->value === $type || 100.0 === $percent) {
            return $this->wording->phrase($leading ? Wording::FEE_FULL : Wording::FEE_FULL_INLINE);
        }
        if (null !== $percent) {
            return $this->wording->phrase(Wording::FEE_PERCENT, array(self::number($value)));
        }
        $nights = (int) $value;
        return $this->wording->counted(Wording::FEE_NIGHTS, $nights, array($nights));
    }
    /**
     * Two parts of a line.
     *
     * @param string $first  First part.
     * @param string $second Second part.
     */
    private function join(string $first, string $second): string
    {
        return $this->wording->phrase(Wording::PAIR, array($first, $second));
    }
    /**
     * Decimal string without trailing zeros: "30.00" is 30, "12.50" is 12.5.
     *
     * @param string $value Decimal string.
     */
    private static function number(string $value): string
    {
        return strpos($value, '.') !== \false ? \rtrim(\rtrim($value, '0'), '.') : $value;
    }
    /**
     * Balance due date of a booked stay, as the site prints dates: the offset before arrival,
     * never before the booking day (the same rule as the payment summary, AMST-38 D-2).
     *
     * @param DateTimeImmutable $check_in    Arrival date.
     * @param int               $days_before Days before arrival, more than 0.
     * @param DateTimeImmutable $booked_on   Day the stay was booked, in the property timezone.
     */
    private function due_label(DateTimeImmutable $check_in, int $days_before, DateTimeImmutable $booked_on): string
    {
        $due = (string) BalanceDueDateCalculator::calculate($check_in, $days_before, 1, $booked_on);
        return $this->wording->date(new DateTimeImmutable($due, new DateTimeZone('UTC')));
    }
    /**
     * Calendar date a number of days before check-in, as the site prints dates.
     *
     * A stay date is a calendar date: it is taken as stored and counted back at UTC midnight.
     *
     * @param DateTimeImmutable $check_in    Arrival date.
     * @param int               $days_before Days before arrival.
     */
    private function date_label(DateTimeImmutable $check_in, int $days_before): string
    {
        $date = (new DateTimeImmutable($check_in->format('Y-m-d'), new DateTimeZone('UTC')))->modify(\sprintf('-%d days', \max(0, $days_before)));
        return $this->wording->date($date);
    }
}
