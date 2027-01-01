<?php

/**
 * Property-scoped tax/fee charge rule.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Finance\Entity;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Finance\Service\ChargeRuleRateValidator;
use AmeliaStay\Domain\Finance\Service\ChargeRuleStateBuilder;
use AmeliaStay\Domain\Finance\ValueObject\ChargeKind;
use AmeliaStay\Domain\Finance\ValueObject\ChargeRuleBehaviour;
use AmeliaStay\Domain\Finance\ValueObject\ChargeType;
use AmeliaStay\Domain\Finance\ValueObject\PercentageBase;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
/**
 * Pure domain entity for configurable taxes and fees.
 */
final class ChargeRule
{
    /**
     * @var ChargeRuleBehaviour
     */
    public ChargeRuleBehaviour $behaviour;
    /**
     * Constructor.
     *
     * @param array<string, mixed> $state     Normalized state.
     * @param ChargeRuleBehaviour  $behaviour Stacking and lifecycle fields.
     */
    private function __construct(array $state, ChargeRuleBehaviour $behaviour)
    {
        $this->behaviour = $behaviour;
        $state['accommodation_type_ids'] = ChargeRuleStateBuilder::normalize_accommodation_type_ids($state['accommodation_type_ids']);
        if ($behaviour->is_inclusive) {
            $state['percentage_base'] = PercentageBase::GrossAccommodation();
        }
        $this->state = $state;
        ChargeRuleRateValidator::assert_valid($this->state['kind'], $this->state['charge_type'], $this->state['rate_percent'], $this->state['amount_cents'], $this->state['adult_amount_cents'], $this->state['child_amount_cents'], $this->state['applies_to_adults'], $this->state['applies_to_children'], $this->behaviour);
    }
    /**
     * Normalized entity state.
     *
     * @var array<string, mixed>
     */
    private array $state;
    /**
     * Hydrate from a DB row or admin payload.
     *
     * @param array<string, mixed> $data Row or request fields.
     */
    public static function from_array(array $data): self
    {
        return new self(ChargeRuleStateBuilder::state_from_array($data), ChargeRuleStateBuilder::behaviour_from_array($data));
    }
    /**
     * Copy with selected fields replaced.
     *
     * @param array<string, mixed> $data Update fields.
     */
    public function with_updates(array $data): self
    {
        $next_type = ChargeRuleStateBuilder::update_type($this->state, $data);
        return new self(ChargeRuleStateBuilder::state_from_update($this, $this->state, $data, $next_type), ChargeRuleStateBuilder::behaviour_from_update($this->behaviour, $data));
    }
    /**
     * Get persisted id.
     */
    public function id(): ?EntityId
    {
        return $this->state['id'];
    }
    /**
     * Get charge kind.
     */
    public function kind(): ChargeKind
    {
        return $this->state['kind'];
    }
    /**
     * Get guest-facing title.
     */
    public function name(): string
    {
        return $this->state['public_title'];
    }
    /**
     * Get calculation type.
     */
    public function charge_type(): ChargeType
    {
        return $this->state['charge_type'];
    }
    /**
     * Get the accommodation base used by an exclusive percentage rule.
     */
    public function percentage_base(): PercentageBase
    {
        return $this->state['percentage_base'];
    }
    /**
     * Get manual order.
     */
    public function sort_order(): int
    {
        return $this->behaviour->sort_order;
    }
    /**
     * Check whether rule targets a stay.
     *
     * @param int|null                $accommodation_type_id Accommodation type id.
     * @param \DateTimeImmutable|null $check_in  Arrival date.
     * @param \DateTimeImmutable|null $check_out Departure date.
     */
    public function applies_to_stay(?int $accommodation_type_id, ?\DateTimeImmutable $check_in, ?\DateTimeImmutable $check_out): bool
    {
        if (!$this->state['applies_to_all_accommodation_types']) {
            if (null === $accommodation_type_id) {
                return \false;
            }
            if (!\in_array($accommodation_type_id, $this->state['accommodation_type_ids'], \true)) {
                return \false;
            }
        }
        if (null === $check_in || null === $check_out) {
            return \true;
        }
        $stay_start = $check_in->format('Y-m-d');
        $stay_end = $check_out->modify('-1 day')->format('Y-m-d');
        if (null !== $this->state['ends_at'] && $stay_start > $this->state['ends_at']) {
            return \false;
        }
        return null === $this->state['starts_at'] || $stay_end >= $this->state['starts_at'];
    }
    /**
     * REST / persistence shape.
     *
     * @return array<string, mixed>
     */
    public function to_api_array(): array
    {
        $b = $this->behaviour;
        return array('id' => null !== $this->state['id'] ? $this->state['id']->to_int() : null, 'property_id' => $this->state['property_id']->to_int(), 'kind' => $this->state['kind']->value(), 'internal_name' => $this->state['internal_name'], 'public_title' => $this->state['public_title'], 'name' => $this->state['public_title'], 'code' => $this->state['code'], 'charge_type' => $this->state['charge_type']->value(), 'rate_percent' => $this->state['rate_percent'], 'percentage_base' => $this->state['percentage_base']->value, 'amount_cents' => $this->state['amount_cents'], 'adult_amount_cents' => $this->state['adult_amount_cents'], 'child_amount_cents' => $this->state['child_amount_cents'], 'applies_to_adults' => $this->state['applies_to_adults'], 'applies_to_children' => $this->state['applies_to_children'], 'applies_to_all_accommodation_types' => $this->state['applies_to_all_accommodation_types'], 'accommodation_type_ids' => $this->state['accommodation_type_ids'], 'starts_at' => $this->state['starts_at'], 'ends_at' => $this->state['ends_at'], 'is_inclusive' => $b->is_inclusive, 'is_compound' => $b->is_compound, 'sort_order' => $b->sort_order, 'exemption_min_nights' => $b->exemption_min_nights, 'max_nights_charged' => $b->max_nights_charged, 'is_active' => $b->is_active);
    }
}
