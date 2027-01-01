<?php

/**
 * OR-merge checkout option maps across combinations (AMST-64).
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Availability\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Availability\ValueObject\AvailabilityReasons;
use AmeliaStay\Domain\Restriction\Service\RestrictionEvaluator;
use DateTimeImmutable;
/**
 * Merges per-combo checkout maps into a single per-date response.
 *
 * A day no combination allows reports the most useful reason any of them gave: the restriction a
 * guest can satisfy by picking another departure before a sold-out type, so the booking form tells
 * "too short" (and the minimum-stay hint) rather than "unavailable" when one type only needs a
 * longer stay (AMST-38, 2026-11-26).
 */
final class CheckoutOptionsMerger
{
    /**
     * @var CheckoutOptionComboEvaluator
     */
    private \AmeliaStay\Domain\Availability\Service\CheckoutOptionComboEvaluator $combo_evaluator;
    /**
     * Restrictions in the order a merged day reports them; other restrictions follow, then stop-sell,
     * then sold out.
     */
    private const REASON_ORDER = array(RestrictionEvaluator::VIOLATION_MIN_LOS, RestrictionEvaluator::VIOLATION_CTD, RestrictionEvaluator::VIOLATION_MAX_LOS);
    /**
     * Constructor.
     *
     * @param CheckoutOptionComboEvaluator $combo_evaluator Per-combo evaluator.
     */
    public function __construct(\AmeliaStay\Domain\Availability\Service\CheckoutOptionComboEvaluator $combo_evaluator)
    {
        $this->combo_evaluator = $combo_evaluator;
    }
    /**
     * OR-merge per-date validity across accommodation/plan combinations.
     *
     * @param array             $combos     Pairs to evaluate (accommodation_type_id, rate_plan_id).
     * @param array             $date_keys  Candidate check-out keys (Y-m-d strings).
     * @param int               $property_id Property id.
     * @param DateTimeImmutable $check_in_day Arrival (date-only UTC).
     * @param int               $max_nights  Max stay length.
     *
     * @return array<string, array<string, mixed>>
     */
    public function merge_combo_results(array $combos, array $date_keys, int $property_id, DateTimeImmutable $check_in_day, int $max_nights): array
    {
        $this->combo_evaluator->reset_inventory_snapshot_cache();
        $best_failure = $this->failure_seed($date_keys);
        $is_valid = $this->validity_seed($date_keys);
        foreach ($combos as $pair) {
            $map = $this->combo_evaluator->map_for_combo($property_id, (int) $pair[0], (int) $pair[1], $check_in_day, $max_nights);
            foreach ($date_keys as $k) {
                $row = $map[$k] ?? array('valid' => \false, 'reason' => AvailabilityReasons::NO_ACCOMMODATIONS);
                if (!empty($row['valid'])) {
                    $is_valid[$k] = \true;
                } elseif (!$is_valid[$k] && $this->outranks($row, $best_failure[$k])) {
                    $best_failure[$k] = $row;
                }
            }
        }
        return $this->merged_rows($date_keys, $is_valid, $best_failure);
    }
    /**
     * Whether a failing row tells more than the one kept so far; the earlier row wins a tie.
     *
     * @param array<string, mixed>      $row  Failing row of this combination.
     * @param array<string, mixed>|null $kept Row kept so far, or null.
     */
    private function outranks(array $row, ?array $kept): bool
    {
        return null === $kept || self::rank($row) < self::rank($kept) || AvailabilityReasons::NO_ACCOMMODATIONS === $row['reason'] && $row['reason'] === $kept['reason'] && !empty($row['held']) && empty($kept['held']);
    }
    /**
     * Position of a failing row's reason: listed restrictions first, sold out last.
     *
     * @param array<string, mixed> $row Failing row.
     */
    private static function rank(array $row): int
    {
        $reason = (string) ($row['reason'] ?? '');
        $listed = \array_search($reason, self::REASON_ORDER, \true);
        if (\false !== $listed) {
            return (int) $listed;
        }
        $last = \count(self::REASON_ORDER);
        if (RestrictionEvaluator::VIOLATION_STOP_SELL === $reason) {
            return $last + 1;
        }
        return '' === $reason || AvailabilityReasons::NO_ACCOMMODATIONS === $reason ? $last + 2 : $last;
    }
    /**
     * Map every candidate date to sold-out (no accommodations).
     *
     * @param array $date_keys Candidate check-out keys (Y-m-d strings).
     *
     * @return array<string, array<string, mixed>>
     */
    public function all_dates_no_accommodations(array $date_keys): array
    {
        $out = array();
        foreach ($date_keys as $k) {
            $out[$k] = array('valid' => \false, 'reason' => AvailabilityReasons::NO_ACCOMMODATIONS);
        }
        return $out;
    }
    /**
     * Initialise per-date failure slots.
     *
     * @param array $date_keys Candidate check-out keys (Y-m-d strings).
     *
     * @return array<string, null|array<string, mixed>>
     */
    private function failure_seed(array $date_keys): array
    {
        $best_failure = array();
        foreach ($date_keys as $k) {
            $best_failure[$k] = null;
        }
        return $best_failure;
    }
    /**
     * Initialise per-date validity flags.
     *
     * @param array $date_keys Candidate check-out keys (Y-m-d strings).
     *
     * @return array<string, bool>
     */
    private function validity_seed(array $date_keys): array
    {
        $is_valid = array();
        foreach ($date_keys as $k) {
            $is_valid[$k] = \false;
        }
        return $is_valid;
    }
    /**
     * Build merged rows from validity and failure maps.
     *
     * @param array                                    $date_keys     Keys (Y-m-d strings).
     * @param array<string, bool>                      $is_valid      Validity per key.
     * @param array<string, null|array<string, mixed>> $best_failure Most useful failing row per key.
     *
     * @return array<string, array<string, mixed>>
     */
    private function merged_rows(array $date_keys, array $is_valid, array $best_failure): array
    {
        $merged = array();
        foreach ($date_keys as $k) {
            if ($is_valid[$k]) {
                $merged[$k] = array('valid' => \true);
            } else {
                $merged[$k] = $this->finalize_invalid_row($best_failure[$k]);
            }
        }
        return $merged;
    }
    /**
     * Normalize an invalid per-date row for the merged response.
     *
     * @param array<string, mixed>|null $row Raw invalid row from a combo map.
     *
     * @return array<string, mixed>
     */
    private function finalize_invalid_row(?array $row): array
    {
        if (null === $row || empty($row['reason'])) {
            return array('valid' => \false, 'reason' => AvailabilityReasons::NO_ACCOMMODATIONS);
        }
        return $row;
    }
}
