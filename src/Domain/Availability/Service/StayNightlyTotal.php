<?php

/**
 * Per-night rate lines and stay total for a priced stay.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Availability\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Availability\ValueObject\AvailabilityQuery;
use AmeliaStay\Domain\Availability\ValueObject\AvailabilityReasons;
use AmeliaStay\Domain\Availability\ValueObject\AvailabilityResult;
use AmeliaStay\Domain\Availability\ValueObject\NightlyRateAmount;
use AmeliaStay\Domain\Restriction\ValueObject\RestrictionViolation;
use AmeliaStay\Domain\RatePlan\Repository\NightlyRateRepositoryInterface;
use AmeliaStay\Domain\Shared\Service\CurrencyMinorUnits;
use AmeliaStay\Domain\Shared\ValueObject\DateRange;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
use DateInterval;
use DateTimeImmutable;
/**
 * Builds the per-night rate breakdown and total for a stay window.
 */
final class StayNightlyTotal implements \AmeliaStay\Domain\Availability\Service\StayNightlyTotalInterface
{
    /**
     * Nightly rate grid.
     *
     * @var NightlyRateRepositoryInterface
     */
    private NightlyRateRepositoryInterface $nightly_rates;
    /**
     * Constructor.
     *
     * @param NightlyRateRepositoryInterface $nightly_rates Nightly grid.
     */
    public function __construct(NightlyRateRepositoryInterface $nightly_rates)
    {
        $this->nightly_rates = $nightly_rates;
    }
    /**
     * {@inheritDoc}
     *
     * @param AvailabilityQuery                                                             $query          Stay request.
     * @param array{check_in: DateTimeImmutable, check_out: DateTimeImmutable, nights: int} $stay           Normalised dates.
     * @param int                                                                           $min_remaining  Tightest-night inventory.
     * @return \AmeliaStay\Domain\Availability\ValueObject\AvailabilityResult|mixed[]
     */
    public function total(AvailabilityQuery $query, array $stay, int $min_remaining)
    {
        return $this->total_of($query, $stay, $min_remaining, $this->rates($query->property_id, $query->rate_plan_id, array($query->accommodation_type_id), $stay));
    }
    /**
     * {@inheritDoc}
     *
     * @param int                                                                           $property_id            Property id.
     * @param int                                                                           $rate_plan_id           Rate plan id.
     * @param array<int, int>                                                               $accommodation_type_ids Accommodation types to read.
     * @param array{check_in: DateTimeImmutable, check_out: DateTimeImmutable, nights: int} $stay                   Normalised dates.
     */
    public function rates(int $property_id, int $rate_plan_id, array $accommodation_type_ids, array $stay): array
    {
        $last_night = $stay['check_out']->sub(new DateInterval('P1D'));
        return $this->nightly_rates->find_for_plan_in_range(new EntityId($property_id), new EntityId($rate_plan_id), new DateRange($stay['check_in'], $last_night, 400), $accommodation_type_ids)->all();
    }
    /**
     * {@inheritDoc}
     *
     * @param AvailabilityQuery                                                             $query         Stay request.
     * @param array{check_in: DateTimeImmutable, check_out: DateTimeImmutable, nights: int} $stay          Normalised dates.
     * @param int                                                                           $min_remaining Tightest-night inventory.
     * @param array<int, \AmeliaStay\Domain\RatePlan\Entity\NightlyRate>                    $rates         Loaded rates.
     * @return \AmeliaStay\Domain\Availability\ValueObject\AvailabilityResult|mixed[]
     */
    public function total_of(AvailabilityQuery $query, array $stay, int $min_remaining, array $rates)
    {
        $check_in = $stay['check_in'];
        $last_night = $stay['check_out']->sub(new DateInterval('P1D'));
        $lines = array();
        $total = 0;
        $expect = $check_in;
        $by_date = \AmeliaStay\Domain\Availability\Service\NightlyRateGridByDateIndexer::index($rates, $query->accommodation_type_id);
        while ($expect <= $last_night) {
            $key = $expect->format('Y-m-d');
            if (!isset($by_date[$key])) {
                return AvailabilityResult::create_unavailable($min_remaining, array(new RestrictionViolation(AvailabilityReasons::MISSING_NIGHTLY_RATES, $expect, array('stay_date' => $key))), AvailabilityReasons::MISSING_NIGHTLY_RATES);
            }
            $row = $by_date[$key];
            $cents = CurrencyMinorUnits::round((int) $row['amount_adjusted_cents'], (string) ($row['currency'] ?? ''));
            $lines[] = new NightlyRateAmount($key, $cents);
            $total += $cents;
            $expect = $expect->add(new DateInterval('P1D'));
        }
        return array('lines' => $lines, 'total' => $total);
    }
}
