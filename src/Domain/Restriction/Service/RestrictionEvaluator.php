<?php

/**
 * Evaluates restriction rows for a requested stay (pure domain).
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Restriction\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Restriction\Entity\Restriction;
use AmeliaStay\Domain\Restriction\ValueObject\RestrictionViolation;
use DateInterval;
use DateTimeImmutable;
use DateTimeZone;
/**
 * Caller must pass restrictions already filtered for the applicable rate plan
 * (see {@see \AmeliaStay\Domain\Restriction\Repository\RestrictionRepositoryInterface::find_for_stay()}).
 */
final class RestrictionEvaluator
{
    public const VIOLATION_MIN_ADVANCE = 'ameliastay_restriction_min_advance';
    public const VIOLATION_CTA = 'ameliastay_restriction_cta';
    public const VIOLATION_CTD = 'ameliastay_restriction_ctd';
    public const VIOLATION_MIN_LOS = 'ameliastay_restriction_min_los';
    public const VIOLATION_MAX_LOS = 'ameliastay_restriction_max_los';
    public const VIOLATION_STOP_SELL = 'ameliastay_restriction_stop_sell';
    /**
     * Evaluate restrictions for a stay.
     *
     * @param Restriction[]     $restrictions     Pre-filtered applicable rows.
     * @param DateTimeImmutable $check_in         Arrival date (date used).
     * @param DateTimeImmutable $check_out        Exclusive departure calendar date.
     * @param int               $requested_nights Number of nights (length of stay).
     * @param DateTimeImmutable $now              Current instant (tests inject).
     * @param int               $min_advance_hours From rate plan; 0 = off.
     *
     * @return RestrictionViolation[]
     */
    public function evaluate(array $restrictions, DateTimeImmutable $check_in, DateTimeImmutable $check_out, int $requested_nights, DateTimeImmutable $now, int $min_advance_hours): array
    {
        $check_in_day = $this->date_only_utc($check_in);
        $check_out_day = $this->date_only_utc($check_out);
        $violations = $this->violations_min_advance($check_in_day, $now, $min_advance_hours);
        foreach ($restrictions as $restriction) {
            if (!$restriction instanceof Restriction) {
                continue;
            }
            $violations = array_merge($violations, $this->violations_for_row($restriction, $check_in_day, $check_out_day, $requested_nights));
        }
        return $violations;
    }
    /**
     * Violations when check-in is before the min-advance horizon.
     *
     * @param DateTimeImmutable $check_in_day      Arrival calendar day (UTC).
     * @param DateTimeImmutable $now               Current instant.
     * @param int               $min_advance_hours Required hours before check-in.
     *
     * @return RestrictionViolation[]
     */
    private function violations_min_advance(DateTimeImmutable $check_in_day, DateTimeImmutable $now, int $min_advance_hours): array
    {
        if ($min_advance_hours <= 0) {
            return array();
        }
        $earliest_allowed_check_in = $now->add(new DateInterval('PT' . $min_advance_hours . 'H'));
        if ($check_in_day >= $earliest_allowed_check_in) {
            return array();
        }
        return array(new RestrictionViolation(self::VIOLATION_MIN_ADVANCE, null, array('min_advance_hours' => $min_advance_hours, 'check_in' => $check_in_day->format('Y-m-d'))));
    }
    /**
     * All violations contributed by one restriction row.
     *
     * @param Restriction       $restriction       Row to evaluate.
     * @param DateTimeImmutable $check_in_day      Arrival day.
     * @param DateTimeImmutable $check_out_day     Exclusive departure day.
     * @param int               $requested_nights  Length of stay.
     *
     * @return RestrictionViolation[]
     */
    private function violations_for_row(Restriction $restriction, DateTimeImmutable $check_in_day, DateTimeImmutable $check_out_day, int $requested_nights): array
    {
        $stay = $this->date_only_utc($restriction->get_stay_date());
        $out = array();
        $out = array_merge($out, $this->violations_stop_sell($restriction, $stay, $check_in_day, $check_out_day));
        $out = array_merge($out, $this->violations_cta_ctd($restriction, $stay, $check_in_day, $check_out_day));
        $out = array_merge($out, $this->violations_los_on_arrival($restriction, $stay, $check_in_day, $requested_nights));
        return $out;
    }
    /**
     * Stop-sell violation when the row date falls inside the stay nights.
     *
     * @param Restriction       $restriction   Row.
     * @param DateTimeImmutable $stay          Row stay date (UTC midnight).
     * @param DateTimeImmutable $check_in_day  Arrival day.
     * @param DateTimeImmutable $check_out_day Exclusive departure day.
     *
     * @return RestrictionViolation[]
     */
    private function violations_stop_sell(Restriction $restriction, DateTimeImmutable $stay, DateTimeImmutable $check_in_day, DateTimeImmutable $check_out_day): array
    {
        if (!$restriction->is_stop_sell()) {
            return array();
        }
        if (!$this->date_in_half_open_stay($stay, $check_in_day, $check_out_day)) {
            return array();
        }
        return array(new RestrictionViolation(self::VIOLATION_STOP_SELL, $stay, array('stay_date' => $stay->format('Y-m-d'))));
    }
    /**
     * CTA/CTD boundary violations for this row.
     *
     * @param Restriction       $restriction   Row.
     * @param DateTimeImmutable $stay          Row stay date.
     * @param DateTimeImmutable $check_in_day  Arrival day.
     * @param DateTimeImmutable $check_out_day Exclusive departure day.
     *
     * @return RestrictionViolation[]
     */
    private function violations_cta_ctd(Restriction $restriction, DateTimeImmutable $stay, DateTimeImmutable $check_in_day, DateTimeImmutable $check_out_day): array
    {
        $out = array();
        if ($this->same_calendar_day($stay, $check_in_day) && $restriction->is_cta()) {
            $out[] = new RestrictionViolation(self::VIOLATION_CTA, $stay, array('stay_date' => $stay->format('Y-m-d')));
        }
        if ($this->same_calendar_day($stay, $check_out_day) && $restriction->is_ctd()) {
            $out[] = new RestrictionViolation(self::VIOLATION_CTD, $stay, array('stay_date' => $stay->format('Y-m-d')));
        }
        return $out;
    }
    /**
     * Min/max LOS violations when the row matches the arrival date.
     *
     * @param Restriction       $restriction      Row.
     * @param DateTimeImmutable $stay             Row stay date.
     * @param DateTimeImmutable $check_in_day     Arrival day.
     * @param int               $requested_nights Requested nights.
     *
     * @return RestrictionViolation[]
     */
    private function violations_los_on_arrival(Restriction $restriction, DateTimeImmutable $stay, DateTimeImmutable $check_in_day, int $requested_nights): array
    {
        if (!$this->same_calendar_day($stay, $check_in_day)) {
            return array();
        }
        $out = array();
        $min_los = $restriction->get_min_los();
        if (null !== $min_los && $requested_nights < $min_los) {
            $out[] = new RestrictionViolation(self::VIOLATION_MIN_LOS, $stay, array('min_los' => $min_los, 'requested_nights' => $requested_nights));
        }
        $max_los = $restriction->get_max_los();
        if (null !== $max_los && $requested_nights > $max_los) {
            $out[] = new RestrictionViolation(self::VIOLATION_MAX_LOS, $stay, array('max_los' => $max_los, 'requested_nights' => $requested_nights));
        }
        return $out;
    }
    /**
     * Strip time to UTC midnight.
     *
     * @param DateTimeImmutable $d Input.
     *
     * @return DateTimeImmutable Date at 00:00:00 UTC.
     */
    private function date_only_utc(DateTimeImmutable $d): DateTimeImmutable
    {
        return $d->setTimezone(new DateTimeZone('UTC'))->setTime(0, 0, 0);
    }
    /**
     * Whether two instants share the same calendar day in UTC.
     *
     * @param DateTimeImmutable $a First day.
     * @param DateTimeImmutable $b Second day.
     *
     * @return bool True when Y-m-d matches.
     */
    private function same_calendar_day(DateTimeImmutable $a, DateTimeImmutable $b): bool
    {
        return $a->format('Y-m-d') === $b->format('Y-m-d');
    }
    /**
     * Whether a stay date falls in guest nights [check_in, check_out) (half-open).
     *
     * @param DateTimeImmutable $stay          Candidate restriction date.
     * @param DateTimeImmutable $check_in_day  Arrival calendar day.
     * @param DateTimeImmutable $check_out_day Exclusive departure calendar day.
     *
     * @return bool True when inside the night range.
     */
    private function date_in_half_open_stay(DateTimeImmutable $stay, DateTimeImmutable $check_in_day, DateTimeImmutable $check_out_day): bool
    {
        return $stay >= $check_in_day && $stay < $check_out_day;
    }
}
