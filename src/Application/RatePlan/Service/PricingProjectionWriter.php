<?php

/**
 * Persists a reviewed pricing projection inside its owning transaction.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\RatePlan\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\RatePlan\Entity\NightlyRate;
use AmeliaStay\Domain\Restriction\Entity\Restriction;
use AmeliaStay\Domain\Restriction\Repository\RestrictionRepositoryInterface;
use AmeliaStay\Domain\RatePlan\Repository\NightlyRateRepositoryInterface;
/**
 * Explicit replacement is only used for the requested override/restore target.
 */
final class PricingProjectionWriter
{
    /**
     * @var NightlyRateRepositoryInterface
     */
    private NightlyRateRepositoryInterface $rates;
    /**
     * @var RestrictionRepositoryInterface|null
     */
    private ?RestrictionRepositoryInterface $restrictions = null;
    /**
     * Constructor.
     *
     * @param NightlyRateRepositoryInterface      $rates Nightly persistence.
     * @param RestrictionRepositoryInterface|null $restrictions Rule persistence.
     */
    public function __construct(NightlyRateRepositoryInterface $rates, ?RestrictionRepositoryInterface $restrictions = null)
    {
        $this->rates = $rates;
        $this->restrictions = $restrictions;
    }
    /**
     * Apply planned targets and calculated descendants.
     *
     * @param array<string, mixed> $planned Planned rows.
     */
    public function write(array $planned): void
    {
        $rows = array_map(static fn(array $row): NightlyRate => NightlyRate::create($row), $planned['rates']);
        if (!empty($planned['explicit'])) {
            $this->rates->save_override(array_shift($rows));
        }
        $this->rates->bulk_upsert($rows);
        $rules = $planned['restrictions'] ?? array();
        if (array() !== $rules) {
            $this->restrictions->save_bulk(array_map(static fn(array $row): Restriction => Restriction::create((int) $row['property_id'], (int) $row['accommodation_type_id'], null === $row['rate_plan_id'] ? null : (int) $row['rate_plan_id'], new \DateTimeImmutable($row['stay_date'], new \DateTimeZone('UTC')), isset($row['min_los']) ? (int) $row['min_los'] : null, isset($row['max_los']) ? (int) $row['max_los'] : null, (bool) $row['cta'], (bool) $row['ctd'], (bool) $row['stop_sell']), $rules));
        }
    }
}
