<?php

/**
 * Booking policy terms and amounts frozen on a booking.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Finance\ValueObject;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\FinanceException;
use AmeliaStay\Domain\Finance\Entity\CancellationPolicy;
use AmeliaStay\Domain\Finance\Service\CancellationPolicySnapshotHydrator;
use AmeliaStay\Domain\RatePlan\ValueObject\MealPlan;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
use AmeliaStay\Domain\Shared\ValueObject\Money;
/**
 * Self-sufficient snapshot: policy, rules and the basis needed to reproduce any settlement
 * later without reading live policies or live rates (AD-3).
 *
 * It also freezes the meal plan key of the booking's rate plan (AMST-299 D4). The key is
 * optional, so the schema version stays 3: a snapshot written before it reads as no meal plan.
 */
final class BookingPolicySnapshot
{
    /**
     * @var CancellationPolicy
     * @readonly
     */
    private CancellationPolicy $policy;
    /**
     * @var CancellationBasis
     * @readonly
     */
    private \AmeliaStay\Domain\Finance\ValueObject\CancellationBasis $basis;
    /**
     * @var string
     * @readonly
     */
    private string $source;
    /**
     * @var int|null
     * @readonly
     */
    private ?int $rate_plan_id;
    /**
     * @var string|null
     * @readonly
     */
    private ?string $meal_plan = null;
    /**
     * Snapshot schema version written at booking time.
     */
    public const SCHEMA_VERSION = 3;
    /**
     * Policy came from the booking's rate plan.
     */
    public const SOURCE_RATE_PLAN = 'rate_plan';
    /**
     * Policy came from the property default.
     */
    public const SOURCE_PROPERTY_DEFAULT = 'property_default';
    /**
     * Constructor.
     *
     * @param CancellationPolicy $policy       Frozen policy terms.
     * @param CancellationBasis  $basis        Booking amounts at booking (or repricing) time.
     * @param string             $source       One of the SOURCE_* constants.
     * @param int|null           $rate_plan_id Rate plan the policy was resolved for.
     * @param string|null        $meal_plan    Meal plan key of that rate plan at booking time, or null.
     *
     * @throws FinanceException When the source is unknown or currencies differ.
     */
    public function __construct(CancellationPolicy $policy, \AmeliaStay\Domain\Finance\ValueObject\CancellationBasis $basis, string $source, ?int $rate_plan_id, ?string $meal_plan = null)
    {
        $this->policy = $policy;
        $this->basis = $basis;
        $this->source = $source;
        $this->rate_plan_id = $rate_plan_id;
        $this->meal_plan = $meal_plan;
        if (!\in_array($source, array(self::SOURCE_RATE_PLAN, self::SOURCE_PROPERTY_DEFAULT), \true)) {
            throw new FinanceException('Invalid booking policy snapshot source.', 'ameliastay_finance_invalid_field', 422, array('field' => 'source'));
        }
    }
    /**
     * Rehydrate from decoded snapshot JSON.
     *
     * @param array<string, mixed> $snapshot    Decoded snapshot.
     * @param EntityId             $property_id Owning property (from the booking).
     *
     * @throws FinanceException When the payload is not a valid schema-3 snapshot.
     */
    public static function from_array(array $snapshot, EntityId $property_id): self
    {
        $rate_plan_id = $snapshot['rate_plan_id'] ?? null;
        return new self(CancellationPolicySnapshotHydrator::from_snapshot_array($snapshot, $property_id), CancellationPolicySnapshotHydrator::basis_from_snapshot_array($snapshot), (string) ($snapshot['source'] ?? ''), null === $rate_plan_id ? null : (int) $rate_plan_id, ($nullsafeVariable1 = MealPlan::from_storage($snapshot['meal_plan'] ?? null)) ? $nullsafeVariable1->value : null);
    }
    /**
     * Frozen policy.
     */
    public function policy(): CancellationPolicy
    {
        return $this->policy;
    }
    /**
     * Frozen basis.
     */
    public function basis(): \AmeliaStay\Domain\Finance\ValueObject\CancellationBasis
    {
        return $this->basis;
    }
    /**
     * Where the policy was resolved from.
     */
    public function source(): string
    {
        return $this->source;
    }
    /**
     * Rate plan the policy was resolved for.
     */
    public function rate_plan_id(): ?int
    {
        return $this->rate_plan_id;
    }
    /**
     * Meal plan key of the rate plan at booking time; null when it had none or the snapshot predates it.
     */
    public function meal_plan(): ?string
    {
        return $this->meal_plan;
    }
    /**
     * Amount due at booking for the frozen basis.
     */
    public function deposit(): Money
    {
        return $this->policy->calculate_deposit($this->basis);
    }
    /**
     * Same frozen terms and meal plan with a new basis (stay repriced, rate plan unchanged).
     *
     * @param CancellationBasis $basis Repriced amounts.
     */
    public function with_basis(\AmeliaStay\Domain\Finance\ValueObject\CancellationBasis $basis): self
    {
        return new self($this->policy, $basis, $this->source, $this->rate_plan_id, $this->meal_plan);
    }
    /**
     * Snapshot JSON payload (rules sorted by days_before_checkin DESC).
     *
     * @return array<string, mixed>
     */
    public function to_array(): array
    {
        $policy = $this->policy->to_array();
        $basis = $this->basis->to_array();
        $basis['deposit_cents'] = $this->deposit()->amount_cents();
        return array('schema_version' => self::SCHEMA_VERSION, 'policy' => array('id' => $policy['id'], 'name' => $policy['name'], 'deposit_type' => $policy['deposit_type'], 'deposit_value' => $policy['deposit_value'], 'balance_due_days_before' => $policy['balance_due_days_before']), 'rules' => $policy['rules'], 'basis' => $basis, 'source' => $this->source, 'rate_plan_id' => $this->rate_plan_id, 'meal_plan' => $this->meal_plan);
    }
}
