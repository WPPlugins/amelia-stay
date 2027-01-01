<?php

/**
 * Application service for rate plan create / replace / patch with derived-rate cascading.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\RatePlan\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Pricing\Port\StayDiscountFieldsInterface;
use AmeliaStay\Application\Pricing\Service\NoStayDiscountFields;
use AmeliaStay\Application\RatePlan\DTO\RatePlanSaveResult;
use AmeliaStay\Domain\Exception\PricingException;
use AmeliaStay\Domain\Finance\Repository\CancellationPolicyRepositoryInterface;
use AmeliaStay\Domain\RatePlan\Entity\RatePlan;
use AmeliaStay\Domain\RatePlan\Repository\RatePlanRepositoryInterface;
use AmeliaStay\Domain\RatePlan\Service\RatePlanHierarchyValidator;
use AmeliaStay\Domain\Shared\Port\TransactionManagerInterface;
use AmeliaStay\Domain\Shared\ValueObject\DateRange;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
/**
 * Orchestrates rate plan mutations: persists the entity and cascades derived rates when needed.
 *
 * The controller remains responsible for HTTP parsing, entity loading, and API presentation.
 * This service owns the transaction boundary and derived-rate sync logic.
 */
final class RatePlanAdminService
{
    /**
     * @var PricingMutationService|null
     */
    private ?\AmeliaStay\Application\RatePlan\Service\PricingMutationService $mutations = null;
    /**
     * Rate plan persistence.
     *
     * @var RatePlanRepositoryInterface
     */
    private RatePlanRepositoryInterface $rate_plans;
    /**
     * Cancellation policy FK validation.
     *
     * @var CancellationPolicyRepositoryInterface
     */
    private CancellationPolicyRepositoryInterface $cancellation_policies;
    /**
     * Derived rate cascade orchestrator.
     *
     * @var DerivedRatesOrchestrator
     */
    private \AmeliaStay\Application\RatePlan\Service\DerivedRatesOrchestrator $orchestrator;
    /**
     * Transaction manager.
     *
     * @var TransactionManagerInterface
     */
    private TransactionManagerInterface $transactions;
    /**
     * Stay discount fields of the registered provider; core's has none.
     *
     * @var StayDiscountFieldsInterface
     */
    private StayDiscountFieldsInterface $discount;
    /**
     * Constructor.
     *
     * @param RatePlanRepositoryInterface           $rate_plans            Rate plans.
     * @param CancellationPolicyRepositoryInterface $cancellation_policies Cancellation policies.
     * @param DerivedRatesOrchestrator              $orchestrator          Derived rate orchestrator.
     * @param TransactionManagerInterface           $transactions          Transaction manager.
     * @param PricingMutationService|null           $mutations Pricing operation boundary.
     * @param StayDiscountFieldsInterface|null      $discount  Stay discount fields; none when omitted.
     */
    public function __construct(RatePlanRepositoryInterface $rate_plans, CancellationPolicyRepositoryInterface $cancellation_policies, \AmeliaStay\Application\RatePlan\Service\DerivedRatesOrchestrator $orchestrator, TransactionManagerInterface $transactions, ?\AmeliaStay\Application\RatePlan\Service\PricingMutationService $mutations = null, ?StayDiscountFieldsInterface $discount = null)
    {
        $this->mutations = $mutations;
        $this->rate_plans = $rate_plans;
        $this->cancellation_policies = $cancellation_policies;
        $this->orchestrator = $orchestrator;
        $this->transactions = $transactions;
        $this->discount = $discount ?? new NoStayDiscountFields();
    }
    /**
     * Create a new rate plan: validate, persist, optionally sync derived rates.
     *
     * @param int                  $property_id Property id (injected into payload).
     * @param array<string, mixed> $payload     Pre-validated domain payload (from payload builder).
     *
     * @param DateRange|null       $range Cascade window, shared with the audit boundary.
     *
     * @return RatePlanSaveResult Persisted entity with non-fatal warnings.
     *
     * @throws \Throwable When persistence fails; original exception is rethrown.
     */
    public function create(int $property_id, array $payload, ?DateRange $range = null): RatePlanSaveResult
    {
        $range ??= \AmeliaStay\Application\RatePlan\Service\DerivedRatesOrchestrator::range_next_365_days_utc();
        if ($this->starts_mutation()) {
            return $this->mutations->run($property_id, 'RatePlanAdminService.create', fn() => $this->create($property_id, $payload, $range), array(), $range);
        }
        $payload['property_id'] = $property_id;
        \AmeliaStay\Application\RatePlan\Service\CancellationPolicyReferenceValidator::assert_exists_for_payload($this->cancellation_policies, $property_id, $payload);
        $payload = self::with_parent_meal_plan($payload, $this->assert_hierarchy_for_payload($property_id, null, $payload));
        $entity = RatePlan::create($payload);
        $this->discount->apply($entity, $payload, \false);
        $warnings = array();
        $this->transactions->begin();
        try {
            $this->rate_plans->save($entity);
            if ($entity->is_derived()) {
                $sync = $this->orchestrator->sync_derived_plan_for_range($entity, $property_id, $range);
                if ($sync['empty_parent']) {
                    $warnings[] = $this->empty_parent_warning_on_create();
                }
            }
            $this->transactions->commit();
        } catch (\Throwable $e) {
            $this->transactions->rollback();
            throw $e;
        }
        return new RatePlanSaveResult($entity, $warnings);
    }
    /**
     * Full replace (PUT) of an existing rate plan.
     *
     * @param RatePlan             $existing    Currently persisted entity.
     * @param int                  $property_id Property id.
     * @param array<string, mixed> $payload     Merged full-replace payload (property_id already stripped).
     *
     * @param DateRange|null       $range Cascade window, shared with the audit boundary.
     *
     * @return RatePlanSaveResult Updated entity with non-fatal warnings.
     *
     * @throws \Throwable When persistence fails; original exception is rethrown.
     */
    public function replace(RatePlan $existing, int $property_id, array $payload, ?DateRange $range = null): RatePlanSaveResult
    {
        $range ??= \AmeliaStay\Application\RatePlan\Service\DerivedRatesOrchestrator::range_next_365_days_utc();
        if ($this->starts_mutation()) {
            return $this->mutations->run($property_id, 'RatePlanAdminService.replace', fn() => $this->replace($this->reload($existing), $property_id, $payload, $range), array(), $range);
        }
        \AmeliaStay\Application\RatePlan\Service\CancellationPolicyReferenceValidator::assert_exists_for_payload($this->cancellation_policies, $property_id, $payload);
        $this->assert_hierarchy_for_payload($property_id, $existing->get_id(), $payload);
        $warnings = array();
        $this->transactions->begin();
        try {
            $was_derived = $existing->is_derived();
            $existing->apply_update($payload);
            $this->discount->apply($existing, $payload, $was_derived);
            $this->rate_plans->save($existing);
            if ($existing->is_derived()) {
                $sync = $this->orchestrator->sync_derived_plan_for_range($existing, $property_id, $range);
                if ($sync['empty_parent']) {
                    $warnings[] = $this->empty_parent_warning_on_replace();
                }
            }
            $this->transactions->commit();
        } catch (\Throwable $e) {
            $this->transactions->rollback();
            throw $e;
        }
        return new RatePlanSaveResult($existing, $warnings);
    }
    /**
     * Partial update (PATCH) of an existing rate plan.
     *
     * Only re-syncs derived rates when the derivation signature actually changes.
     *
     * @param RatePlan             $existing    Currently persisted entity.
     * @param int                  $property_id Property id.
     * @param array<string, mixed> $patch       Partial payload (empty means no-op).
     *
     * @param DateRange|null       $range Cascade window, shared with the audit boundary.
     *
     * @return RatePlan Updated entity (no warnings; patch syncs silently).
     *
     * @throws \Throwable When persistence fails; original exception is rethrown.
     */
    public function patch(RatePlan $existing, int $property_id, array $patch, ?DateRange $range = null): RatePlan
    {
        $range ??= \AmeliaStay\Application\RatePlan\Service\DerivedRatesOrchestrator::range_next_365_days_utc();
        if ($this->starts_mutation()) {
            return $this->mutations->run($property_id, 'RatePlanAdminService.patch', fn() => $this->patch($this->reload($existing), $property_id, $patch, $range), array(), $range);
        }
        if (array() === $patch) {
            return $existing;
        }
        \AmeliaStay\Application\RatePlan\Service\CancellationPolicyReferenceValidator::assert_exists_for_payload($this->cancellation_policies, $property_id, $patch);
        if (\array_key_exists('parent_rate_plan_id', $patch)) {
            $pp = $patch['parent_rate_plan_id'];
            if (null !== $pp && (int) $pp > 0) {
                RatePlanHierarchyValidator::assert_assignable_parent($property_id, $existing->get_id(), (int) $pp, fn(int $id) => $this->rate_plans->find_by_id(new EntityId($id)));
            }
        }
        $before_sig = $this->derivation_signature($existing);
        $this->transactions->begin();
        try {
            $was_derived = $existing->is_derived();
            $existing->apply_update($patch);
            $this->discount->apply($existing, $patch, $was_derived);
            $this->rate_plans->save($existing);
            if ($existing->is_derived() && $before_sig !== $this->derivation_signature($existing)) {
                $this->orchestrator->sync_derived_plan_for_range($existing, $property_id, $range);
            }
            $this->transactions->commit();
        } catch (\Throwable $e) {
            $this->transactions->rollback();
            throw $e;
        }
        return $existing;
    }
    /**
     * Reload after acquiring the pricing lock, avoiding lost concurrent fields.
     *
     * @param RatePlan $plan Previously loaded plan.
     * @return RatePlan
     * @throws \AmeliaStay\Domain\Exception\PricingException When deleted concurrently.
     */
    private function reload(RatePlan $plan): RatePlan
    {
        if ($this->rate_plans->find_by_id(new EntityId((int) $plan->get_id())) === null) {
            throw new \AmeliaStay\Domain\Exception\PricingException(esc_html__('Rate plan not found.', 'amelia-stay'), 'ameliastay_rate_plan_not_found', 404);
        }
        return $this->rate_plans->find_by_id(new EntityId((int) $plan->get_id()));
    }
    /**
     * Whether this entry point owns a new pricing operation.
     */
    private function starts_mutation(): bool
    {
        return null !== $this->mutations && !$this->mutations->active();
    }
    /**
     * Audit plan deletion with its property pricing operation.
     *
     * @param int $property_id Property scope.
     * @param int $plan_id Plan id.
     */
    public function delete(int $property_id, int $plan_id): void
    {
        if ($this->starts_mutation()) {
            $this->mutations->run($property_id, 'rate_plan.delete', fn() => $this->delete($property_id, $plan_id), array(), \AmeliaStay\Application\RatePlan\Service\DerivedRatesOrchestrator::range_next_365_days_utc());
            return;
        }
        $this->rate_plans->soft_delete(new EntityId($plan_id), new EntityId($property_id));
    }
    /**
     * Validate the parent hierarchy when a payload establishes a non-empty parent id.
     *
     * Each plan of the chain is read once; the validated parent is returned for create-time copies.
     *
     * @param int                  $property_id Property id.
     * @param int|null             $self_id     Current plan id or null on create.
     * @param array<string, mixed> $payload     Domain payload.
     *
     * @return RatePlan|null The validated parent, or null when the payload sets none.
     *
     * @throws PricingException When the hierarchy is invalid.
     */
    private function assert_hierarchy_for_payload(int $property_id, ?int $self_id, array $payload): ?RatePlan
    {
        if (!isset($payload['parent_rate_plan_id'])) {
            return null;
        }
        $pp = $payload['parent_rate_plan_id'];
        if (!\is_numeric($pp) || (int) $pp < 1) {
            return null;
        }
        $loaded = array();
        RatePlanHierarchyValidator::assert_assignable_parent($property_id, $self_id, (int) $pp, function (int $id) use (&$loaded): ?RatePlan {
            if (!\array_key_exists($id, $loaded)) {
                $loaded[$id] = $this->rate_plans->find_by_id(new EntityId($id));
            }
            return $loaded[$id];
        });
        return $loaded[(int) $pp];
    }
    /**
     * A new derived plan starts with its parent's meal plan unless the payload carries the key (AMST-299 D3).
     *
     * An explicit key, null included, is kept as sent. Nothing reads the parent's meal plan after creation.
     *
     * @param array<string, mixed> $payload     Create payload.
     * @param RatePlan|null        $parent_plan Validated parent, or null for a base plan.
     *
     * @return array<string, mixed>
     */
    private static function with_parent_meal_plan(array $payload, ?RatePlan $parent_plan): array
    {
        if (null !== $parent_plan && !\array_key_exists('meal_plan', $payload)) {
            $payload['meal_plan'] = $parent_plan->get_meal_plan();
        }
        return $payload;
    }
    /**
     * Fingerprint the derivation rule fields for change detection in patch.
     *
     * @param RatePlan $plan Rate plan.
     *
     * @return string JSON fingerprint of derivation fields.
     */
    private function derivation_signature(RatePlan $plan): string
    {
        $state = $plan->to_array();
        return (string) \wp_json_encode(array($plan->get_parent_rate_plan_id(), $plan->get_derivation_type(), $plan->get_derivation_percentage_factor(), $plan->get_derivation_fixed_delta_cents(), $plan->get_cost_floor_cents(), $state['dow_adjustment'] ?? null));
    }
    /**
     * Warning object when a derived plan is created but its parent has no rates.
     *
     * @return array<string, string>
     */
    private function empty_parent_warning_on_create(): array
    {
        return array('code' => 'ameliastay_derived_rate_plan_no_parent_rates', 'message' => \__('The parent rate plan has no nightly rates in the next year; derived prices were not generated. Set the parent plan’s nightly prices first.', 'amelia-stay'));
    }
    /**
     * Warning object when a derived plan is replaced but its parent has no rates.
     *
     * @return array<string, string>
     */
    private function empty_parent_warning_on_replace(): array
    {
        return array('code' => 'ameliastay_derived_rate_plan_no_parent_rates', 'message' => \__('The parent rate plan has no nightly rates in the next year; derived prices were not regenerated.', 'amelia-stay'));
    }
}
