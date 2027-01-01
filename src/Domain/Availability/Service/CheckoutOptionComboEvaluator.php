<?php

/**
 * Per (accommodation type, rate plan) checkout date map for AMST-64.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Availability\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Availability\Port\ClockProviderInterface;
use AmeliaStay\Domain\Availability\Repository\AvailabilityRepositoryInterface;
use AmeliaStay\Domain\Availability\ValueObject\AvailabilityReasons;
use AmeliaStay\Domain\Availability\ValueObject\NightlyInventorySnapshot;
use AmeliaStay\Domain\RatePlan\Entity\RatePlan;
use AmeliaStay\Domain\RatePlan\Repository\NightlyRateRepositoryInterface;
use AmeliaStay\Domain\RatePlan\Repository\RatePlanRepositoryInterface;
use AmeliaStay\Domain\Shared\ValueObject\DateRange;
use AmeliaStay\Domain\Restriction\Repository\RestrictionRepositoryInterface;
use AmeliaStay\Domain\Restriction\Service\RestrictionEvaluator;
use AmeliaStay\Domain\Restriction\ValueObject\RestrictionViolation;
use AmeliaStay\Domain\AccommodationType\Repository\AccommodationTypeRepositoryInterface;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
use AmeliaStay\Domain\Shared\ValueObject\LifecycleStatus;
use DateInterval;
use DateTimeImmutable;
/**
 * Inventory, nightly rates and restrictions for one accommodation type and rate plan over candidate
 * check-outs. CTD applies only to the candidate departure day; a sold-out night or a night without a
 * rate blocks every longer stay.
 */
final class CheckoutOptionComboEvaluator
{
    /**
     * @var RestrictionRepositoryInterface
     */
    private RestrictionRepositoryInterface $restrictions;
    /**
     * @var RestrictionEvaluator
     */
    private RestrictionEvaluator $evaluator;
    /**
     * @var RatePlanRepositoryInterface
     */
    private RatePlanRepositoryInterface $rate_plans;
    /**
     * @var NightlyRateRepositoryInterface
     */
    private NightlyRateRepositoryInterface $nightly_rates;
    /**
     * @var AccommodationTypeRepositoryInterface
     */
    private AccommodationTypeRepositoryInterface $accommodation_types;
    /**
     * @var ClockProviderInterface
     */
    private ClockProviderInterface $clock_provider;
    /**
     * Memoized accommodation-type inventory for one checkout-options merge (same property, accommodation, window).
     *
     * @var array<string, NightlyInventorySnapshot>
     */
    private array $inventory_snapshot_cache = array();
    /**
     * Shared nightly consumption source.
     *
     * @var NightlyInventoryLedger
     */
    private \AmeliaStay\Domain\Availability\Service\NightlyInventoryLedger $ledger;
    /**
     * Constructor.
     *
     * @param AvailabilityRepositoryInterface      $availability Inventory queries.
     * @param RestrictionRepositoryInterface       $restrictions Restriction rows.
     * @param RestrictionEvaluator                 $evaluator    Restriction rules.
     * @param RatePlanRepositoryInterface          $rate_plans   Rate plan metadata.
     * @param NightlyRateRepositoryInterface       $nightly_rates Nightly rates (existence only).
     * @param AccommodationTypeRepositoryInterface $accommodation_types   Accommodation type + buffer.
     * @param ClockProviderInterface               $clock_provider Current instant.
     */
    public function __construct(AvailabilityRepositoryInterface $availability, RestrictionRepositoryInterface $restrictions, RestrictionEvaluator $evaluator, RatePlanRepositoryInterface $rate_plans, NightlyRateRepositoryInterface $nightly_rates, AccommodationTypeRepositoryInterface $accommodation_types, ClockProviderInterface $clock_provider)
    {
        $this->restrictions = $restrictions;
        $this->evaluator = $evaluator;
        $this->rate_plans = $rate_plans;
        $this->nightly_rates = $nightly_rates;
        $this->accommodation_types = $accommodation_types;
        $this->clock_provider = $clock_provider;
        $this->ledger = new \AmeliaStay\Domain\Availability\Service\NightlyInventoryLedger($availability, $clock_provider);
    }
    /**
     * Clear accommodation-type inventory memo before a new checkout-options batch.
     */
    public function reset_inventory_snapshot_cache(): void
    {
        $this->inventory_snapshot_cache = array();
    }
    /**
     * Per-combo checkout map (inventory, nightly rates, restrictions).
     *
     * Sold-out: first night with remaining <= 0 invalidates this and all later check-outs for this combo
     * (fixed check_in => longer stays are supersets of shorter stays' nights). A night without a nightly
     * rate for the plan does the same with the reason search gives, `missing_rates` (AMST-38 PR 17).
     *
     * CTD blocks only its departure day, matching RestrictionEvaluator, search and initiate.
     * Minimum advance and minimum stay take priority over CTD when several restrictions fail.
     *
     * @param int               $property_id  Property id.
     * @param int               $accommodation_type_id Accommodation type id.
     * @param int               $rate_plan_id Rate plan id.
     * @param DateTimeImmutable $check_in     Arrival (date-only UTC).
     * @param int               $max_nights   Maximum length in nights.
     *
     * @return array<string, array<string, mixed>>
     */
    public function map_for_combo(int $property_id, int $accommodation_type_id, int $rate_plan_id, DateTimeImmutable $check_in, int $max_nights): array
    {
        $keys = $this->candidate_checkout_date_keys($check_in, $max_nights);
        $accommodation_entity = $this->accommodation_types->find_by_id(new EntityId($property_id), new EntityId($accommodation_type_id));
        if (null === $accommodation_entity) {
            return $this->all_dates_no_accommodations($keys);
        }
        $accommodation_row = $accommodation_entity->to_array();
        if (LifecycleStatus::Active()->value !== (string) ($accommodation_row['status'] ?? '')) {
            return $this->all_dates_no_accommodations($keys);
        }
        $rate_plan = $this->rate_plans->find_by_id(new EntityId($rate_plan_id));
        if (null === $rate_plan || $rate_plan->get_id() !== $rate_plan_id || $rate_plan->get_property_id() !== $property_id || !$rate_plan->is_eligible_for_public_booking()) {
            return $this->all_dates_no_accommodations($keys);
        }
        return $this->build_map_for_valid_combo($property_id, $accommodation_type_id, $rate_plan, $accommodation_row, $check_in, $max_nights);
    }
    /**
     * Candidate exclusive check-out calendar keys.
     *
     * @param DateTimeImmutable $check_in   Arrival (date-only UTC).
     * @param int               $max_nights Maximum length in nights.
     *
     * @return list<string>
     */
    private function candidate_checkout_date_keys(DateTimeImmutable $check_in, int $max_nights): array
    {
        $keys = array();
        for ($i = 1; $i <= $max_nights; $i++) {
            $d = $check_in->add(new DateInterval('P' . $i . 'D'));
            $keys[] = $d->format('Y-m-d');
        }
        return $keys;
    }
    /**
     * Map every candidate date to sold-out (no accommodations).
     *
     * @param array $date_keys Candidate check-out keys (Y-m-d strings).
     *
     * @return array<string, array<string, mixed>>
     */
    private function all_dates_no_accommodations(array $date_keys): array
    {
        $out = array();
        foreach ($date_keys as $k) {
            $out[$k] = array('valid' => \false, 'reason' => AvailabilityReasons::NO_ACCOMMODATIONS);
        }
        return $out;
    }
    /**
     * Build per-date map after accommodation and plan validation.
     *
     * @param int               $property_id  Property id.
     * @param int               $accommodation_type_id Accommodation type id.
     * @param RatePlan          $rate_plan    Validated plan entity.
     * @param array             $accommodation_row     Accommodation type row.
     * @param DateTimeImmutable $check_in     Arrival (date-only UTC).
     * @param int               $max_nights   Maximum length in nights.
     *
     * @return array<string, array<string, mixed>>
     */
    private function build_map_for_valid_combo(int $property_id, int $accommodation_type_id, RatePlan $rate_plan, array $accommodation_row, DateTimeImmutable $check_in, int $max_nights): array
    {
        $buffer_nights_before = (int) ($accommodation_row['buffer_nights_before'] ?? 0);
        $buffer_nights_after = (int) ($accommodation_row['buffer_nights_after'] ?? 0);
        $now = $this->clock_provider->now();
        $snapshot = $this->get_or_load_inventory_snapshot($property_id, $accommodation_type_id, $buffer_nights_before, $buffer_nights_after, $check_in, $max_nights);
        $longest_out = $check_in->add(new DateInterval('P' . $max_nights . 'D'));
        $restriction_rows = $this->restrictions->find_for_stay($property_id, $accommodation_type_id, (int) $rate_plan->get_id(), $check_in, $longest_out);
        return $this->fill_checkout_nights($check_in, $max_nights, $snapshot, $this->priced_nights($property_id, $accommodation_type_id, (int) $rate_plan->get_id(), $check_in, $max_nights), $restriction_rows, $now, $rate_plan->get_min_advance_hours());
    }
    /**
     * Nights from check-in on that have a nightly rate for this type and plan.
     *
     * @param int               $property_id  Property id.
     * @param int               $accommodation_type_id Accommodation type id.
     * @param int               $rate_plan_id Rate plan id.
     * @param DateTimeImmutable $check_in     Arrival (date-only UTC).
     * @param int               $max_nights   Max stay length.
     *
     * @return array<string, true> Keyed by Y-m-d.
     */
    private function priced_nights(int $property_id, int $accommodation_type_id, int $rate_plan_id, DateTimeImmutable $check_in, int $max_nights): array
    {
        $grid = $this->nightly_rates->find_grid(new EntityId($property_id), new DateRange($check_in, $check_in->add(new DateInterval('P' . ($max_nights - 1) . 'D')), $max_nights), array($accommodation_type_id), array($rate_plan_id));
        $priced = array();
        foreach ($grid[$accommodation_type_id] ?? array() as $date => $plans) {
            if (isset($plans[$rate_plan_id])) {
                $priced[(string) $date] = \true;
            }
        }
        return $priced;
    }
    /**
     * Load the nightly inventory snapshot once per accommodation type and stay window.
     *
     * @param int               $property_id   Property id.
     * @param int               $accommodation_type_id  Accommodation type id.
     * @param int               $buffer_nights_before Nights blocked before arrival of existing bookings.
     * @param int               $buffer_nights_after  Nights blocked after departure of existing bookings.
     * @param DateTimeImmutable $check_in      Arrival (date-only UTC).
     * @param int               $max_nights    Max stay length.
     */
    private function get_or_load_inventory_snapshot(int $property_id, int $accommodation_type_id, int $buffer_nights_before, int $buffer_nights_after, DateTimeImmutable $check_in, int $max_nights): NightlyInventorySnapshot
    {
        $key = sprintf('%d:%d:%s:%d:%d:%d', $property_id, $accommodation_type_id, $check_in->format('Y-m-d'), $max_nights, $buffer_nights_before, $buffer_nights_after);
        if (isset($this->inventory_snapshot_cache[$key])) {
            return $this->inventory_snapshot_cache[$key];
        }
        $last_occupied = $check_in->add(new DateInterval('P' . ($max_nights - 1) . 'D'));
        $snapshot = $this->ledger->snapshot($property_id, $accommodation_type_id, $check_in, $last_occupied, $buffer_nights_before, $buffer_nights_after);
        $this->inventory_snapshot_cache[$key] = $snapshot;
        return $snapshot;
    }
    /**
     * Iterate candidate check-out nights and apply inventory, nightly rates and restrictions.
     *
     * @param DateTimeImmutable        $check_in          Arrival.
     * @param int                      $max_nights        Max stay length.
     * @param NightlyInventorySnapshot $snapshot          Nightly consumption for the window.
     * @param array<string, true>      $priced            Nights with a nightly rate.
     * @param array<int, mixed>        $restriction_rows  Restriction rows for window.
     * @param DateTimeImmutable        $now               Current instant.
     * @param int                      $min_advance_hours Plan min advance.
     *
     * @return array<string, array<string, mixed>>
     */
    private function fill_checkout_nights(DateTimeImmutable $check_in, int $max_nights, NightlyInventorySnapshot $snapshot, array $priced, array $restriction_rows, DateTimeImmutable $now, int $min_advance_hours): array
    {
        $out = array();
        $blocked = null;
        $one_day = new DateInterval('P1D');
        for ($i = 1; $i <= $max_nights; $i++) {
            $check_out = $check_in->add(new DateInterval('P' . $i . 'D'));
            $key = $check_out->format('Y-m-d');
            $night = $check_out->sub($one_day)->format('Y-m-d');
            $blocked = $this->blocking_reason($night, $snapshot, $priced, $blocked);
            if (null !== $blocked) {
                $out[$key] = $blocked;
                continue;
            }
            $nights = (int) $check_in->diff($check_out)->days;
            $violations = $this->evaluator->evaluate($restriction_rows, $check_in, $check_out, $nights, $now, $min_advance_hours);
            if (array() === $violations) {
                $out[$key] = array('valid' => \true);
                continue;
            }
            $out[$key] = $this->restriction_violation_to_checkout_row($this->primary_violation($violations));
        }
        return $out;
    }
    /**
     * Extend the previous stay by one night. A hard inventory failure supersedes an earlier hold.
     *
     * @param string                    $night    Additional occupied night.
     * @param NightlyInventorySnapshot  $snapshot Inventory for this type.
     * @param array<string, true>       $priced   Nights with rates.
     * @param array<string, mixed>|null $blocked Failure of the shorter stay.
     * @return array<string, mixed>|null
     */
    private function blocking_reason(string $night, NightlyInventorySnapshot $snapshot, array $priced, ?array $blocked): ?array
    {
        if (null !== $blocked && empty($blocked['held'])) {
            return $blocked;
        }
        if ($snapshot->remaining_on($night) <= 0) {
            $row = array('valid' => \false, 'reason' => AvailabilityReasons::NO_ACCOMMODATIONS);
            if ($snapshot->held_only_on($night)) {
                $row['held'] = \true;
            }
            return $row;
        }
        if (null === $blocked && !isset($priced[$night])) {
            return array('valid' => \false, 'reason' => AvailabilityReasons::MISSING_NIGHTLY_RATES);
        }
        return $blocked;
    }
    /**
     * Choose a stable reason while retaining its detail fields.
     *
     * @param RestrictionViolation[] $violations Restriction failures.
     */
    private function primary_violation(array $violations): RestrictionViolation
    {
        foreach (array(RestrictionEvaluator::VIOLATION_MIN_ADVANCE, RestrictionEvaluator::VIOLATION_MIN_LOS, RestrictionEvaluator::VIOLATION_CTD) as $code) {
            foreach ($violations as $violation) {
                if ($code === $violation->get_code()) {
                    return $violation;
                }
            }
        }
        return $violations[0];
    }
    /**
     * Serialize the first restriction violation as a checkout-option row.
     *
     * @param RestrictionViolation $v Primary violation.
     *
     * @return array<string, mixed>
     */
    private function restriction_violation_to_checkout_row(RestrictionViolation $v): array
    {
        $row = array('valid' => \false, 'reason' => $v->get_code());
        $detail = $v->get_detail();
        foreach (array('min_los', 'max_los', 'min_advance_hours', 'requested_nights') as $field) {
            if (\array_key_exists($field, $detail)) {
                $row[$field] = $detail[$field];
            }
        }
        return $row;
    }
}
