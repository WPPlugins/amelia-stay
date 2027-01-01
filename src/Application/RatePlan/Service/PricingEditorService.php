<?php

/**
 * Server preview and atomic revision-checked pricing commits.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\RatePlan\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Availability\Port\ClockProviderInterface;
use AmeliaStay\Domain\Exception\PricingException;
use AmeliaStay\Domain\RatePlan\Port\PricingEditPlannerInterface;
use AmeliaStay\Domain\RatePlan\Repository\PricingSnapshotRepositoryInterface;
use AmeliaStay\Domain\RatePlan\Service\DerivedOverridePlanner;
use AmeliaStay\Domain\RatePlan\Service\PricingDatesPlanner;
use AmeliaStay\Domain\RatePlan\Service\PricingChanges;
use AmeliaStay\Domain\RatePlan\Service\PricingEditValidation;
use AmeliaStay\Domain\RatePlan\Service\PricingProjection;
use AmeliaStay\Domain\RatePlan\Service\PricingRevision;
use AmeliaStay\Domain\RatePlan\Service\PricingRestrictionPreview;
use DateTimeZone;
/**
 * The identical pure planner runs for preview and again inside the commit lock.
 *
 * Core plans price and rule edits (`date`) and derived overrides (`set_override`, `restore`); a module adds the planner of
 * its own command action through {@see with_planner()}.
 */
final class PricingEditorService
{
    /**
     * @var PricingSnapshotRepositoryInterface
     */
    private PricingSnapshotRepositoryInterface $sources;
    /**
     * @var PricingMutationService
     */
    private \AmeliaStay\Application\RatePlan\Service\PricingMutationService $mutations;
    /**
     * @var PricingProjectionWriter
     */
    private \AmeliaStay\Application\RatePlan\Service\PricingProjectionWriter $writer;
    /**
     * @var ClockProviderInterface
     */
    private ClockProviderInterface $clock;
    /**
     * Planner of each command action.
     *
     * @var array<string, PricingEditPlannerInterface>
     */
    private array $planners;
    /**
     * Constructor.
     *
     * @param PricingSnapshotRepositoryInterface $sources Batched sources.
     * @param PricingMutationService             $mutations Atomic operation boundary.
     * @param PricingProjectionWriter            $writer Planned writes.
     * @param ClockProviderInterface             $clock Current instant.
     */
    public function __construct(PricingSnapshotRepositoryInterface $sources, \AmeliaStay\Application\RatePlan\Service\PricingMutationService $mutations, \AmeliaStay\Application\RatePlan\Service\PricingProjectionWriter $writer, ClockProviderInterface $clock)
    {
        $this->sources = $sources;
        $this->mutations = $mutations;
        $this->writer = $writer;
        $this->clock = $clock;
        $override = new DerivedOverridePlanner();
        $this->planners = array('date' => new PricingDatesPlanner(), 'set_override' => $override, 'restore' => $override);
    }
    /**
     * A copy of this editor that also plans the commands of another action.
     *
     * @param string                      $action  Command action the planner handles.
     * @param PricingEditPlannerInterface $planner Planner.
     */
    public function with_planner(string $action, PricingEditPlannerInterface $planner): self
    {
        $copy = clone $this;
        $copy->planners[$action] = $planner;
        return $copy;
    }
    /**
     * Calculate without writes or audit events.
     *
     * @param int                  $property_id Property scope.
     * @param array<string, mixed> $command Normalized command.
     * @return array<string, mixed>
     */
    public function preview(int $property_id, array $command): array
    {
        return $this->prepare($property_id, $command, null, $this->planner($command))['preview'];
    }
    /**
     * Commit, or replay an identical previously committed request.
     *
     * @param int                  $property_id Property scope.
     * @param array<string, mixed> $command Normalized command.
     * @param string               $revision Source precondition.
     * @param string               $operation_id Client-generated identity.
     * @return array<string, mixed>
     * @throws PricingException On invalid identity or stale sources.
     */
    public function commit(int $property_id, array $command, string $revision, string $operation_id): array
    {
        $planner = $this->planner($command);
        if (!preg_match('/^[a-zA-Z0-9_-]{8,64}$/D', $operation_id) || !preg_match('/^[a-f0-9]{64}$/D', $revision)) {
            PricingEditValidation::fail('invalid_precondition');
        }
        $identity = array('operation_id' => $operation_id, 'request_hash' => PricingRevision::request_hash($command, $revision));
        return $this->mutations->run($property_id, 'editor.' . $command['action'], function () use ($property_id, $command, $revision, $operation_id, $planner): array {
            $prepared = $this->prepare($property_id, $command, $revision, $planner);
            $this->writer->write($prepared['planned']);
            $result = $prepared['preview'];
            $snapshot = $this->sources->read($property_id, PricingEditValidation::range($command['start_date'], $command['end_date']), \true);
            $result['revision'] = PricingRevision::of($snapshot, $command['start_date'], $command['end_date']);
            $result['operation_id'] = $operation_id;
            return $result;
        }, $identity, PricingEditValidation::range($command['start_date'], $command['end_date']));
    }
    /**
     * Load and validate sources, then build the same calculation for both paths.
     *
     * @param int                         $property_id Property scope.
     * @param array<string, mixed>        $command Command.
     * @param string|null                 $expected Optional revision to check before planning.
     * @param PricingEditPlannerInterface $planner Planner of the command's action.
     * @return array<string, mixed>
     * @throws PricingException On stale data.
     */
    private function prepare(int $property_id, array $command, ?string $expected, PricingEditPlannerInterface $planner): array
    {
        $range = PricingEditValidation::range($command['start_date'], $command['end_date']);
        $snapshot = $this->sources->read($property_id, $range, null !== $expected);
        $revision = PricingRevision::of($snapshot, $command['start_date'], $command['end_date']);
        if (null !== $expected && !hash_equals($revision, $expected)) {
            PricingEditValidation::fail('stale', 409, array('revision' => $revision));
        }
        $today = $this->clock->now()->setTimezone(new DateTimeZone($snapshot['property']['timezone']))->format('Y-m-d');
        $planned = $planner->plan($snapshot, $command, $today);
        $projected = PricingProjection::apply($snapshot, $planned);
        $changes = PricingChanges::between($snapshot, $projected);
        return array('planned' => $planned, 'preview' => array('revision' => $revision, 'currency' => $snapshot['property']['base_currency'], 'timezone' => $snapshot['property']['timezone'], 'changes' => $changes, 'effective_restrictions' => PricingRestrictionPreview::between($snapshot, $projected, $planned['restrictions'] ?? array(), $command['rate_plan_id']), 'selected_cells' => $planned['selected_cells'] ?? 1, 'selected_dates' => $planned['selected_dates'] ?? array($command['start_date']), 'calculation' => $planned['calculation'], 'changed_cells' => count($changes), 'protected_overrides' => array_map(static fn(array $row): array => array_intersect_key($row, array_flip(array('rate_plan_id', 'accommodation_type_id', 'date'))), $planned['skipped'])));
    }
    /**
     * The planner of the command's action.
     *
     * @param array<string, mixed> $command Normalized command.
     * @throws PricingException With `invalid_action` when no planner handles the action.
     */
    private function planner(array $command): PricingEditPlannerInterface
    {
        $planner = $this->planners[$command['action'] ?? ''] ?? null;
        if (null === $planner) {
            PricingEditValidation::fail('invalid_action');
        }
        return $planner;
    }
}
