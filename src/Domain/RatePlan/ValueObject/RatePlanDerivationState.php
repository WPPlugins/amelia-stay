<?php

/**
 * Encapsulates parent link and derivation rule columns for a rate plan.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\RatePlan\ValueObject;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\RatePlan\Service\RatePlanValidation;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
/**
 * Mutable snapshot used by {@see \AmeliaStay\Domain\RatePlan\Entity\RatePlan} (single field vs five).
 *
 * Percentage rules store a dimensionless factor. Fixed rules and cost floors use integer cents (property base currency).
 */
final class RatePlanDerivationState
{
    /**
     * Parent rate plan when derived; null for base plans.
     *
     * @var EntityId|null
     */
    private ?EntityId $parent_rate_plan_id;
    /**
     * Derivation rule discriminator (percentage or fixed).
     *
     * @var string|null
     */
    private ?string $derivation_type;
    /**
     * Multiplier for percentage rules (e.g. 0.9); null when not percentage.
     *
     * @var float|null
     */
    private ?float $percentage_factor;
    /**
     * Signed delta in cents for fixed rules; null when not fixed.
     *
     * @var int|null
     */
    private ?int $fixed_delta_cents;
    /**
     * Optional minimum derived price in cents; null when unset.
     *
     * @var int|null
     */
    private ?int $cost_floor_cents;
    /**
     * Whether parent stop-sell cascades to this plan.
     *
     * @var bool
     */
    private bool $cascade_stop_sell;
    /**
     * Constructor.
     *
     * @param EntityId|null $parent_rate_plan_id Parent when derived.
     * @param string|null   $derivation_type     Rule type or null.
     * @param float|null    $percentage_factor   Percentage factor or null.
     * @param int|null      $fixed_delta_cents   Fixed delta cents or null.
     * @param int|null      $cost_floor_cents    Floor cents or null.
     * @param bool          $cascade_stop_sell   Cascade flag.
     */
    public function __construct(?EntityId $parent_rate_plan_id, ?string $derivation_type, ?float $percentage_factor, ?int $fixed_delta_cents, ?int $cost_floor_cents, bool $cascade_stop_sell)
    {
        $this->parent_rate_plan_id = $parent_rate_plan_id;
        $this->derivation_type = $derivation_type;
        $this->percentage_factor = $percentage_factor;
        $this->fixed_delta_cents = $fixed_delta_cents;
        $this->cost_floor_cents = $cost_floor_cents;
        $this->cascade_stop_sell = $cascade_stop_sell;
    }
    /**
     * Whether this plan has a parent (derived).
     *
     * @return bool
     */
    public function is_derived(): bool
    {
        return null !== $this->parent_rate_plan_id;
    }
    /**
     * Parent entity id when derived.
     *
     * @return EntityId|null
     */
    public function get_parent_rate_plan_entity_id(): ?EntityId
    {
        return $this->parent_rate_plan_id;
    }
    /**
     * Parent id when derived.
     */
    public function get_parent_rate_plan_id(): ?int
    {
        return ($nullsafeVariable1 = $this->parent_rate_plan_id) ? $nullsafeVariable1->to_int() : null;
    }
    /**
     * Derivation type when derived.
     *
     * @return string|null
     */
    public function get_derivation_type(): ?string
    {
        return $this->derivation_type;
    }
    /**
     * Percentage factor when type is percentage.
     *
     * @return float|null
     */
    public function get_derivation_percentage_factor(): ?float
    {
        return $this->percentage_factor;
    }
    /**
     * Fixed delta in cents when type is fixed.
     *
     * @return int|null
     */
    public function get_derivation_fixed_delta_cents(): ?int
    {
        return $this->fixed_delta_cents;
    }
    /**
     * Cost floor in cents when set.
     *
     * @return int|null
     */
    public function get_cost_floor_cents(): ?int
    {
        return $this->cost_floor_cents;
    }
    /**
     * Cascade stop-sell flag.
     *
     * @return bool
     */
    public function is_cascade_stop_sell(): bool
    {
        return $this->cascade_stop_sell;
    }
    /**
     * Apply normalized output from {@see RatePlanDerivationNormalizer::normalize_fields()}.
     *
     * @param EntityId|null        $parent_plan_id Parent FK after normalize.
     * @param array<string, mixed> $normalized     Normalized derivation map.
     *
     * @return void
     */
    public function set_from_normalized(?EntityId $parent_plan_id, array $normalized): void
    {
        $this->parent_rate_plan_id = $parent_plan_id;
        $this->derivation_type = $normalized['derivation_type'];
        $this->percentage_factor = $normalized['percentage_factor'];
        $this->fixed_delta_cents = $normalized['fixed_delta_cents'];
        $this->cost_floor_cents = $normalized['cost_floor_cents'];
        $this->cascade_stop_sell = $normalized['cascade_stop_sell'];
    }
    /**
     * DB column map fragment for rate_plans row.
     *
     * @return array<string, mixed>
     */
    public function to_persistence_columns(): array
    {
        $value_persist = null;
        if (RatePlanValidation::DERIVATION_PERCENTAGE === $this->derivation_type && null !== $this->percentage_factor) {
            $value_persist = (string) $this->percentage_factor;
        } elseif (RatePlanValidation::DERIVATION_FIXED === $this->derivation_type && null !== $this->fixed_delta_cents) {
            $value_persist = (string) $this->fixed_delta_cents;
        }
        return array('parent_rate_plan_id' => null !== $this->parent_rate_plan_id ? $this->parent_rate_plan_id->to_int() : null, 'derivation_type' => $this->derivation_type, 'derivation_value' => $value_persist, 'cost_floor' => null === $this->cost_floor_cents ? null : (string) $this->cost_floor_cents, 'cascade_stop_sell' => $this->cascade_stop_sell ? 1 : 0);
    }
}
