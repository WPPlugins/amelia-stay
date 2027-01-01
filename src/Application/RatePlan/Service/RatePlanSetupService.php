<?php

/**
 * Durable plan creation and resumable nightly coverage.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\RatePlan\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Pricing\Port\StayDiscountFieldsInterface;
use AmeliaStay\Application\Pricing\Service\NoStayDiscountFields;
use AmeliaStay\Domain\RatePlan\Entity\RatePlan;
use AmeliaStay\Domain\RatePlan\Repository\RatePlanQueryFilter;
use AmeliaStay\Domain\RatePlan\Repository\RatePlanRepositoryInterface;
use AmeliaStay\Domain\RatePlan\Repository\RatePlanSetupRepositoryInterface;
use AmeliaStay\Domain\RatePlan\Service\PricingEditValidation;
use AmeliaStay\Domain\RatePlan\Service\PricingRevision;
use AmeliaStay\Domain\RatePlan\Service\RatePlanCoverage;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
/** No successful plan creation is repeated when its price setup is retried. */
final class RatePlanSetupService
{
    /**
     * @var RatePlanSetupRepositoryInterface
     */
    private RatePlanSetupRepositoryInterface $setups;
    /**
     * @var RatePlanRepositoryInterface
     */
    private RatePlanRepositoryInterface $plans;
    /**
     * @var RatePlanAdminService
     */
    private \AmeliaStay\Application\RatePlan\Service\RatePlanAdminService $admin;
    /**
     * @var RatePlanSetupPricing
     */
    private \AmeliaStay\Application\RatePlan\Service\RatePlanSetupPricing $pricing;
    /**
     * @var PricingMutationService
     */
    private \AmeliaStay\Application\RatePlan\Service\PricingMutationService $mutations;
    /**
     * Stay discount fields of the registered provider; core's has none.
     *
     * @var StayDiscountFieldsInterface
     */
    private StayDiscountFieldsInterface $discount;
    /**
     * Constructor.
     *
     * @param RatePlanSetupRepositoryInterface $setups Durable state.
     * @param RatePlanRepositoryInterface      $plans Plan ownership.
     * @param RatePlanAdminService             $admin Existing plan writes.
     * @param RatePlanSetupPricing             $pricing Shared price workflow.
     * @param PricingMutationService           $mutations Lock, audit and replay.
     * @param StayDiscountFieldsInterface|null $discount Stay discount response fields; none when omitted.
     */
    public function __construct(RatePlanSetupRepositoryInterface $setups, RatePlanRepositoryInterface $plans, \AmeliaStay\Application\RatePlan\Service\RatePlanAdminService $admin, \AmeliaStay\Application\RatePlan\Service\RatePlanSetupPricing $pricing, \AmeliaStay\Application\RatePlan\Service\PricingMutationService $mutations, ?StayDiscountFieldsInterface $discount = null)
    {
        $this->setups = $setups;
        $this->plans = $plans;
        $this->admin = $admin;
        $this->pricing = $pricing;
        $this->mutations = $mutations;
        $this->discount = $discount ?? new NoStayDiscountFields();
    }
    /**
     * Create plan and recovery data in the same transaction.
     *
     * @param int                       $property_id Property scope.
     * @param array<string, mixed>      $payload Validated CRUD payload.
     * @param array<string, mixed>|null $coverage Optional initial prices.
     * @param string                    $operation_id Retry identity.
     * @return array<string, mixed>
     */
    public function create(int $property_id, array $payload, ?array $coverage, string $operation_id): array
    {
        $coverage = null === $coverage ? null : RatePlanCoverage::normalize($coverage);
        $range = \AmeliaStay\Application\RatePlan\Service\DerivedRatesOrchestrator::range_next_365_days_utc();
        return $this->mutations->run($property_id, 'plan.setup.create', function () use ($property_id, $payload, $coverage, $range): array {
            $result = $this->admin->create($property_id, $payload, $range);
            $plan = $result->rate_plan;
            if ($plan->is_derived() && null !== $coverage) {
                PricingEditValidation::fail('explicit_override_required');
            }
            if (null !== $coverage) {
                $this->pricing->prepare($property_id, $plan->get_id(), $coverage);
            }
            $setup = array('version' => 1, 'status' => null === $coverage ? 'complete' : 'pending', 'coverage' => $coverage);
            $this->setups->save($property_id, $plan->get_id(), $setup);
            return array('plan' => array_merge($plan->to_api_array(), $this->discount->read($plan, $this->related($plan))), 'setup' => $setup, 'warnings' => $result->warnings);
        }, self::identity($operation_id, array('plan' => $payload, 'coverage' => $coverage)), $range);
    }
    /**
     * Read existing setup; legacy plans have no setup history.
     *
     * @param int $property_id Property scope.
     * @param int $plan_id Plan identifier.
     * @return array<string, mixed>
     */
    public function read(int $property_id, int $plan_id): array
    {
        $this->plan($property_id, $plan_id);
        return $this->setups->find($property_id, $plan_id) ?? array('version' => 0, 'status' => 'none', 'coverage' => null);
    }
    /**
     * Replace pending input explicitly, protecting another administrator's work.
     *
     * @param int                  $property_id Property scope.
     * @param int                  $plan_id Plan identifier.
     * @param array<string, mixed> $input Coverage, version and operation identity.
     * @return array<string, mixed>
     */
    public function update(int $property_id, int $plan_id, array $input): array
    {
        $coverage = RatePlanCoverage::normalize((array) ($input['coverage'] ?? array()));
        return $this->mutations->run($property_id, 'plan.setup.update', function () use ($property_id, $plan_id, $input, $coverage): array {
            if ($this->plan($property_id, $plan_id)->is_derived()) {
                PricingEditValidation::fail('explicit_override_required');
            }
            $current = $this->read($property_id, $plan_id);
            self::assert_version($current, $input['version'] ?? null);
            $this->pricing->prepare($property_id, $plan_id, $coverage);
            $setup = array('version' => $current['version'] + 1, 'status' => 'pending', 'coverage' => $coverage);
            $this->setups->save($property_id, $plan_id, $setup);
            return $setup;
        }, self::identity((string) ($input['operation_id'] ?? ''), array('plan_id' => $plan_id, 'coverage' => $coverage, 'version' => $input['version'] ?? null)), PricingEditValidation::range($coverage['from'], $coverage['through']));
    }
    /**
     * Preview the persisted input, never a browser-only copy.
     *
     * @param int $property_id Property scope.
     * @param int $plan_id Plan identifier.
     * @return array<string, mixed>
     */
    public function preview(int $property_id, int $plan_id): array
    {
        $setup = $this->read($property_id, $plan_id);
        if (null === $setup['coverage']) {
            PricingEditValidation::fail('empty_selection');
        }
        return array_merge($this->pricing->prepare($property_id, $plan_id, $setup['coverage'])['preview'], array('version' => $setup['version']));
    }
    /**
     * Save all requested prices and the completion marker atomically.
     *
     * @param int                  $property_id Property scope.
     * @param int                  $plan_id Plan identifier.
     * @param array<string, mixed> $input Reviewed revision and version.
     * @return array<string, mixed>
     */
    public function commit(int $property_id, int $plan_id, array $input): array
    {
        $setup = $this->read($property_id, $plan_id);
        $coverage = $setup['coverage'];
        if (null === $coverage || !is_string($input['revision'] ?? null)) {
            PricingEditValidation::fail('invalid_precondition');
        }
        return $this->mutations->run($property_id, 'plan.setup.prices', function () use ($property_id, $plan_id, $input): array {
            $current = $this->read($property_id, $plan_id);
            self::assert_version($current, $input['version'] ?? null);
            $prepared = $this->pricing->prepare($property_id, $plan_id, $current['coverage'], $input['revision']);
            $this->pricing->write($prepared);
            $current['status'] = 'complete';
            ++$current['version'];
            $this->setups->save($property_id, $plan_id, $current);
            return $current;
        }, self::identity((string) ($input['operation_id'] ?? ''), array('plan_id' => $plan_id, 'version' => $input['version'] ?? null, 'revision' => $input['revision'])), PricingEditValidation::range($coverage['from'], $coverage['through']));
    }
    /**
     * Check ownership even when a setup record is absent.
     *
     * @param int $property_id Property scope.
     * @param int $plan_id Plan identifier.
     * @return RatePlan
     */
    private function plan(int $property_id, int $plan_id): RatePlan
    {
        $plan = $this->plans->find_by_id(new EntityId($plan_id));
        if (null === $plan || $plan->get_property_id() !== $property_id || 'deleted' === $plan->get_status()) {
            PricingEditValidation::fail('invalid_scope', 404);
        }
        return $plan;
    }
    /**
     * Enforce optimistic setup ownership.
     *
     * @param array<string, mixed> $setup Current persisted setup.
     * @param mixed                $version Expected version.
     */
    private static function assert_version(array $setup, $version): void
    {
        if ($setup['version'] !== $version) {
            PricingEditValidation::fail('setup_stale', 409);
        }
    }
    /**
     * Bind retry identities to the complete request.
     *
     * @param string               $operation_id Client-generated identity.
     * @param array<string, mixed> $input Validated request.
     * @return array<string, string>
     */
    private static function identity(string $operation_id, array $input): array
    {
        if (!preg_match('/^[a-zA-Z0-9_-]{8,64}$/D', $operation_id)) {
            PricingEditValidation::fail('invalid_precondition');
        }
        return array('operation_id' => $operation_id, 'request_hash' => PricingRevision::request_hash($input, ''));
    }
    /**
     * Property plans indexed by id, so the stay discount can resolve an inherited source.
     *
     * @param RatePlan $plan Created plan.
     * @return array<int, RatePlan>
     */
    private function related(RatePlan $plan): array
    {
        if (array() === $this->discount->fields()) {
            return array($plan->get_id() => $plan);
        }
        $plans = $plan->is_derived() ? $this->plans->find_by_property(new EntityId($plan->get_property_id()), new RatePlanQueryFilter(null, null, \PHP_INT_MAX)) : array($plan);
        $related = array();
        foreach ($plans as $item) {
            $related[$item->get_id()] = $item;
        }
        $related[$plan->get_id()] = $plan;
        return $related;
    }
}
