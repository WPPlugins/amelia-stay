<?php

/**
 * Restriction evaluation for inventory-only availability checks.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Availability\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Availability\Port\ClockProviderInterface;
use AmeliaStay\Domain\Availability\ValueObject\AvailabilityQuery;
use AmeliaStay\Domain\Availability\ValueObject\AvailabilityResult;
use AmeliaStay\Domain\Restriction\Repository\RestrictionRepositoryInterface;
use AmeliaStay\Domain\Restriction\Service\RestrictionEvaluator;
use DateTimeImmutable;
/**
 * Finalizes inventory-only checks by loading restrictions and evaluating them.
 */
final class InventoryOnlyRestrictionFinisher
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
     * @var ClockProviderInterface
     */
    private ClockProviderInterface $clock_provider;
    /**
     * Constructor.
     *
     * @param RestrictionRepositoryInterface $restrictions Restriction rows.
     * @param RestrictionEvaluator           $evaluator    Restriction rules.
     * @param ClockProviderInterface         $clock_provider Current instant.
     */
    public function __construct(RestrictionRepositoryInterface $restrictions, RestrictionEvaluator $evaluator, ClockProviderInterface $clock_provider)
    {
        $this->restrictions = $restrictions;
        $this->evaluator = $evaluator;
        $this->clock_provider = $clock_provider;
    }
    /**
     * Evaluates restrictions after inventory-only inventory checks.
     *
     * @param AvailabilityQuery                                                             $query         Stay request.
     * @param array{check_in: DateTimeImmutable, check_out: DateTimeImmutable, nights: int} $stay          Normalized dates.
     * @param int                                                                           $min_remaining Tightest-night inventory.
     */
    public function finish(AvailabilityQuery $query, array $stay, int $min_remaining): AvailabilityResult
    {
        $check_in = $stay['check_in'];
        $check_out = $stay['check_out'];
        $nights = $stay['nights'];
        $restriction_rows = $this->restrictions->find_by_property_accommodation_type_and_date_range($query->property_id, $query->accommodation_type_id, $check_in, $check_out, null);
        $violations = $this->evaluator->evaluate($restriction_rows, $check_in, $check_out, $nights, $this->clock_provider->now(), 0);
        if (array() !== $violations) {
            return AvailabilityResult::create_unavailable($min_remaining, $violations, $violations[0]->get_code());
        }
        return AvailabilityResult::create_available($min_remaining, array(), 0);
    }
}
