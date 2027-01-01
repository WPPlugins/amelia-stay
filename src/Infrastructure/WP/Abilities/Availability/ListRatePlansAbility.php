<?php

/**
 * Ability: `ameliastay/list-rate-plans`.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Abilities\Availability;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Mcp\Service\DefaultPropertyResolver;
use AmeliaStay\Application\Pricing\Port\StayDiscountFieldsInterface;
use AmeliaStay\Domain\RatePlan\Entity\RatePlan;
use AmeliaStay\Domain\RatePlan\Repository\RatePlanQueryFilter;
use AmeliaStay\Domain\RatePlan\Repository\RatePlanRepositoryInterface;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
use AmeliaStay\Infrastructure\WP\Abilities\AbilityCategoryRegistrar;
use AmeliaStay\Infrastructure\WP\Abilities\Support\AbilityInputReader;
use AmeliaStay\Infrastructure\WP\Abilities\Support\AbstractAbility;
use AmeliaStay\Infrastructure\WP\Abilities\Support\MoneyOutputFormatter;
use AmeliaStay\Infrastructure\WP\Access\Capabilities;
use AmeliaStayVendor\Psr\Log\LoggerInterface;
use WP_Error;
/**
 * Lists property rate plans including parent/derived rules, DOW multipliers, cost floors, and policy links.
 */
final class ListRatePlansAbility extends AbstractAbility
{
    /**
     * @var DefaultPropertyResolver
     * @readonly
     */
    private DefaultPropertyResolver $property_resolver;
    /**
     * @var RatePlanRepositoryInterface
     * @readonly
     */
    private RatePlanRepositoryInterface $rate_plans;
    /**
     * @var StayDiscountFieldsInterface|null
     * @readonly
     */
    private ?StayDiscountFieldsInterface $discount = null;
    /**
     * Constructor.
     *
     * @param DefaultPropertyResolver          $property_resolver Property resolver.
     * @param RatePlanRepositoryInterface      $rate_plans        Rate plan repository.
     * @param LoggerInterface|null             $logger            Optional logger.
     * @param StayDiscountFieldsInterface|null $discount   Stay discount fields; none are listed when omitted.
     */
    public function __construct(DefaultPropertyResolver $property_resolver, RatePlanRepositoryInterface $rate_plans, ?LoggerInterface $logger = null, ?StayDiscountFieldsInterface $discount = null)
    {
        $this->property_resolver = $property_resolver;
        $this->rate_plans = $rate_plans;
        $this->discount = $discount;
        parent::__construct($logger);
    }
    /**
     * {@inheritDoc}
     */
    public function id(): string
    {
        return 'ameliastay/list-rate-plans';
    }
    /**
     * {@inheritDoc}
     */
    protected function label(): string
    {
        return \__('List Rate Plans', 'amelia-stay');
    }
    /**
     * {@inheritDoc}
     */
    protected function description(): string
    {
        return \__('Lists root and derived rate plans for a property, including derivation rules, day-of-week multipliers, cost floors, and linked booking policies.', 'amelia-stay');
    }
    /**
     * {@inheritDoc}
     */
    protected function category(): string
    {
        return AbilityCategoryRegistrar::AVAILABILITY;
    }
    /**
     * {@inheritDoc}
     */
    protected function annotations(): array
    {
        return array('readonly' => \true, 'destructive' => \false, 'idempotent' => \true);
    }
    /**
     * {@inheritDoc}
     */
    protected function required_capabilities(): array
    {
        return array(Capabilities::MANAGE_RATES, Capabilities::VIEW_REPORTS);
    }
    /**
     * {@inheritDoc}
     */
    protected function input_schema(): array
    {
        return self::object_input_schema(array('property_id' => array('type' => 'integer', 'minimum' => 1, 'description' => \__('Property ID. Optional when only one active property exists.', 'amelia-stay')), 'status' => array('type' => 'string', 'enum' => array('active', 'inactive', 'all'), 'default' => 'active', 'description' => \__('Filter by rate plan status.', 'amelia-stay'))));
    }
    /**
     * Execute the ability with normalized input.
     *
     * @param array<string, mixed> $input Normalized input.
     *
     * @return mixed
     */
    protected function handle(array $input)
    {
        $input = AbilityInputReader::apply_defaults($input, array('status' => 'active'));
        $property_id = AbilityInputReader::optional_positive_int($input, 'property_id');
        if ($property_id instanceof WP_Error) {
            return $property_id;
        }
        $property_data = $this->property_resolver->resolve($property_id)->to_api_array();
        $resolved_id = (int) ($property_data['id'] ?? 0);
        $currency = (string) ($property_data['base_currency'] ?? $property_data['currency'] ?? 'USD');
        $status_raw = AbilityInputReader::optional_string($input, 'status') ?? 'active';
        $status_filter = 'all' === $status_raw ? null : $status_raw;
        $plans = $this->rate_plans->find_by_property(new EntityId($resolved_id), new RatePlanQueryFilter(null, null, \PHP_INT_MAX))->all();
        $related = array();
        foreach ($plans as $plan) {
            $related[$plan->get_id()] = $plan;
        }
        $rows = array();
        foreach ($plans as $plan) {
            if (null !== $status_filter && $plan->get_status() !== $status_filter) {
                continue;
            }
            $data = $plan->to_api_array();
            $rows[] = array_merge(array('id' => (int) ($data['id'] ?? 0), 'name' => (string) ($data['name'] ?? ''), 'description' => $data['description'] ?? null, 'meal_plan' => $data['meal_plan'] ?? null, 'status' => (string) ($data['status'] ?? ''), 'is_public' => (bool) ($data['is_public'] ?? \false), 'is_derived' => $plan->is_derived(), 'parent_rate_plan_id' => $data['parent_rate_plan_id'] ?? null, 'derivation_type' => $plan->get_derivation_type(), 'derivation_value' => $plan->get_derivation_percentage_factor() ?? $plan->get_derivation_fixed_delta_cents(), 'cost_floor' => self::cost_floor($plan, $currency), 'dow_adjustment' => $data['dow_adjustment'] ?? null, 'cancellation_policy_id' => $data['cancellation_policy_id'] ?? null), null === $this->discount ? array() : $this->discount->read($plan, $related));
        }
        return array('property_id' => $resolved_id, 'currency' => $currency, 'rate_plans' => $rows);
    }
    /**
     * Lowest nightly rate of a derived plan, when one is set.
     *
     * @param RatePlan $plan     Rate plan.
     * @param string   $currency Property currency.
     * @return array<string, mixed>|null
     */
    private static function cost_floor(RatePlan $plan, string $currency): ?array
    {
        $cents = $plan->get_cost_floor_cents();
        return null === $cents ? null : MoneyOutputFormatter::format($cents, $currency);
    }
}
