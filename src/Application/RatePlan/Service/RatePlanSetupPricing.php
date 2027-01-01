<?php

/**
 * Initial coverage uses the same pure pricing planner as the calendar.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\RatePlan\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Availability\Port\ClockProviderInterface;
use AmeliaStay\Domain\RatePlan\Repository\PricingSnapshotRepositoryInterface;
use AmeliaStay\Domain\RatePlan\Service\PricingDatesPlanner;
use AmeliaStay\Domain\RatePlan\Service\PricingChanges;
use AmeliaStay\Domain\RatePlan\Service\PricingEditValidation;
use AmeliaStay\Domain\RatePlan\Service\PricingProjection;
use AmeliaStay\Domain\RatePlan\Service\PricingRevision;
use AmeliaStay\Domain\RatePlan\Service\RatePlanCoverage;
use DateTimeZone;
/** A complete bounded coverage write is atomic, including its completion marker. */
final class RatePlanSetupPricing
{
    /**
     * @var PricingSnapshotRepositoryInterface
     */
    private PricingSnapshotRepositoryInterface $sources;
    /**
     * @var PricingProjectionWriter
     */
    private \AmeliaStay\Application\RatePlan\Service\PricingProjectionWriter $writer;
    /**
     * @var ClockProviderInterface
     */
    private ClockProviderInterface $clock;
    /**
     * Constructor.
     *
     * @param PricingSnapshotRepositoryInterface $sources Pricing sources.
     * @param PricingProjectionWriter            $writer Shared writer.
     * @param ClockProviderInterface             $clock Current instant.
     */
    public function __construct(PricingSnapshotRepositoryInterface $sources, \AmeliaStay\Application\RatePlan\Service\PricingProjectionWriter $writer, ClockProviderInterface $clock)
    {
        $this->sources = $sources;
        $this->writer = $writer;
        $this->clock = $clock;
    }
    /**
     * Calculate coverage without persisting rates.
     *
     * @param int                  $property_id Property scope.
     * @param int                  $plan_id Persisted plan.
     * @param array<string, mixed> $coverage Normalized coverage.
     * @param string|null          $expected Expected source revision, inside a transaction.
     * @return array<string, mixed>
     */
    public function prepare(int $property_id, int $plan_id, array $coverage, ?string $expected = null): array
    {
        $range = PricingEditValidation::range($coverage['from'], $coverage['through']);
        $snapshot = $this->sources->read($property_id, $range, null !== $expected);
        $revision = PricingRevision::of($snapshot, $coverage['from'], $coverage['through']);
        if (null !== $expected && !hash_equals($revision, $expected)) {
            PricingEditValidation::fail('stale', 409);
        }
        $today = $this->clock->now()->setTimezone(new DateTimeZone($snapshot['property']['timezone']))->format('Y-m-d');
        $projection = $snapshot;
        $planned = array('rates' => array(), 'restrictions' => array(), 'skipped' => array());
        foreach (RatePlanCoverage::commands($plan_id, $coverage) as $command) {
            $part = (new PricingDatesPlanner())->plan($projection, $command, $today);
            $projection = PricingProjection::apply($projection, $part);
            $planned['rates'] = array_merge($planned['rates'], $part['rates']);
            $planned['skipped'] = array_merge($planned['skipped'], $part['skipped']);
        }
        if (count($planned['rates']) > 50000) {
            PricingEditValidation::fail('scope_too_large');
        }
        return array('planned' => $planned, 'preview' => array('revision' => $revision, 'currency' => $snapshot['property']['base_currency'], 'changes' => PricingChanges::between($snapshot, $projection), 'protected_overrides' => count($planned['skipped'])));
    }
    /**
     * Persist the projection within the owning pricing transaction.
     *
     * @param array<string, mixed> $prepared Validated projection.
     */
    public function write(array $prepared): void
    {
        $this->writer->write($prepared['planned']);
    }
}
