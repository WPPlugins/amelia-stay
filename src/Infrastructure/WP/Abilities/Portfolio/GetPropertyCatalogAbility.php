<?php

/**
 * Ability: `ameliastay/get-property-catalog`.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Abilities\Portfolio;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Mcp\Service\DefaultPropertyResolver;
use AmeliaStay\Domain\Accommodation\Repository\AccommodationQueryFilter;
use AmeliaStay\Domain\Accommodation\Repository\AccommodationRepositoryInterface;
use AmeliaStay\Domain\AccommodationType\Repository\AccommodationTypeQueryFilter;
use AmeliaStay\Domain\AccommodationType\Repository\AccommodationTypeRepositoryInterface;
use AmeliaStay\Domain\Finance\Repository\CancellationPolicyRepositoryInterface;
use AmeliaStay\Domain\RatePlan\Repository\RatePlanQueryFilter;
use AmeliaStay\Domain\RatePlan\Repository\RatePlanRepositoryInterface;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
use AmeliaStay\Infrastructure\WP\Abilities\AbilityCategoryRegistrar;
use AmeliaStay\Infrastructure\WP\Abilities\Support\AbilityInputReader;
use AmeliaStay\Infrastructure\WP\Abilities\Support\AbstractAbility;
use AmeliaStay\Infrastructure\WP\Access\Capabilities;
use AmeliaStayVendor\Psr\Log\LoggerInterface;
use WP_Error;
/**
 * Returns accommodation types, physical rooms, rate plans, and booking policies of one property.
 */
final class GetPropertyCatalogAbility extends AbstractAbility
{
    /**
     * @var DefaultPropertyResolver
     * @readonly
     */
    private DefaultPropertyResolver $property_resolver;
    /**
     * @var AccommodationTypeRepositoryInterface
     * @readonly
     */
    private AccommodationTypeRepositoryInterface $accommodation_types;
    /**
     * @var AccommodationRepositoryInterface
     * @readonly
     */
    private AccommodationRepositoryInterface $accommodations;
    /**
     * @var RatePlanRepositoryInterface
     * @readonly
     */
    private RatePlanRepositoryInterface $rate_plans;
    /**
     * @var CancellationPolicyRepositoryInterface
     * @readonly
     */
    private CancellationPolicyRepositoryInterface $policies;
    /**
     * Constructor.
     *
     * @param DefaultPropertyResolver               $property_resolver   Property resolver.
     * @param AccommodationTypeRepositoryInterface  $accommodation_types Accommodation types.
     * @param AccommodationRepositoryInterface      $accommodations      Physical rooms.
     * @param RatePlanRepositoryInterface           $rate_plans          Rate plans.
     * @param CancellationPolicyRepositoryInterface $policies            Booking policies.
     * @param LoggerInterface|null                  $logger              Optional logger.
     */
    public function __construct(DefaultPropertyResolver $property_resolver, AccommodationTypeRepositoryInterface $accommodation_types, AccommodationRepositoryInterface $accommodations, RatePlanRepositoryInterface $rate_plans, CancellationPolicyRepositoryInterface $policies, ?LoggerInterface $logger = null)
    {
        $this->property_resolver = $property_resolver;
        $this->accommodation_types = $accommodation_types;
        $this->accommodations = $accommodations;
        $this->rate_plans = $rate_plans;
        $this->policies = $policies;
        parent::__construct($logger);
    }
    /**
     * {@inheritDoc}
     */
    public function id(): string
    {
        return 'ameliastay/get-property-catalog';
    }
    /**
     * {@inheritDoc}
     */
    protected function label(): string
    {
        return \__('Get Property Catalog', 'amelia-stay');
    }
    /**
     * {@inheritDoc}
     */
    protected function description(): string
    {
        return \__('Returns accommodation types, capacities, physical rooms, rate plans, and booking policies for a property.', 'amelia-stay');
    }
    /**
     * {@inheritDoc}
     */
    protected function category(): string
    {
        return AbilityCategoryRegistrar::PORTFOLIO;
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
        return array(Capabilities::MANAGE_BOOKINGS, Capabilities::MANAGE_ACCOMMODATIONS, Capabilities::MANAGE_PROPERTIES);
    }
    /**
     * {@inheritDoc}
     */
    protected function input_schema(): array
    {
        return self::object_input_schema(array('property_id' => array('type' => 'integer', 'minimum' => 1, 'description' => \__('Property ID. Optional when only one active property exists.', 'amelia-stay')), 'include_inactive' => array('type' => 'boolean', 'default' => \false, 'description' => \__('Whether to include inactive room types, rooms, and rate plans.', 'amelia-stay'))));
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
        $input = AbilityInputReader::apply_defaults($input, array('include_inactive' => \false));
        $property_id = AbilityInputReader::optional_positive_int($input, 'property_id');
        if ($property_id instanceof WP_Error) {
            return $property_id;
        }
        $property = $this->property_resolver->resolve($property_id);
        $property_data = $property->to_api_array();
        $resolved_id = (int) ($property_data['id'] ?? 0);
        $entity_id = new EntityId($resolved_id);
        $status_filter = (bool) $input['include_inactive'] ? null : 'active';
        return array('property_id' => $resolved_id, 'property_name' => (string) ($property_data['name'] ?? ''), 'currency' => (string) ($property_data['base_currency'] ?? $property_data['currency'] ?? 'USD'), 'timezone' => (string) ($property_data['timezone'] ?? 'UTC'), 'accommodation_types' => $this->map_types($entity_id, $status_filter), 'accommodations' => $this->map_rooms($entity_id, $status_filter), 'rate_plans' => $this->map_rate_plans($entity_id, $status_filter), 'booking_policies' => $this->map_policies($entity_id));
    }
    /**
     * Project accommodation types for AI consumption.
     *
     * @param EntityId    $property_id Property ID.
     * @param string|null $status      Optional status filter.
     *
     * @return array<int, array<string, mixed>>
     */
    private function map_types(EntityId $property_id, ?string $status): array
    {
        $out = array();
        $limit = 200;
        $offset = 0;
        do {
            $batch = $this->accommodation_types->find_by_property($property_id, new AccommodationTypeQueryFilter($status, $limit, $offset, AccommodationTypeQueryFilter::ORDER_SORT_ASC))->all();
            foreach ($batch as $type) {
                $row = $type->to_api_array();
                $out[] = array('id' => (int) ($row['id'] ?? 0), 'name' => (string) ($row['name'] ?? ''), 'status' => (string) ($row['status'] ?? ''), 'max_adults' => (int) ($row['max_adults'] ?? 1), 'max_children' => (int) ($row['max_children'] ?? 0), 'max_occupancy' => (int) ($row['max_occupancy'] ?? 1), 'base_occupancy' => (int) ($row['base_occupancy'] ?? 1));
            }
            $batch_count = \count($batch);
            $offset += $limit;
        } while ($batch_count === $limit);
        return $out;
    }
    /**
     * Project physical rooms for AI consumption.
     *
     * @param EntityId    $property_id Property ID.
     * @param string|null $status      Optional status filter.
     *
     * @return array<int, array<string, mixed>>
     */
    private function map_rooms(EntityId $property_id, ?string $status): array
    {
        $out = array();
        $limit = 500;
        $offset = 0;
        do {
            $batch = $this->accommodations->find_by_property($property_id, new AccommodationQueryFilter($status, null, null, null, $limit, $offset))->all();
            foreach ($batch as $room) {
                $row = $room->to_api_array();
                $out[] = array('id' => (int) ($row['id'] ?? 0), 'accommodation_type_id' => (int) ($row['accommodation_type_id'] ?? 0), 'accommodation_number' => (string) ($row['accommodation_number'] ?? ''), 'floor' => $row['floor'] ?? null, 'status' => (string) ($row['status'] ?? ''));
            }
            $batch_count = \count($batch);
            $offset += $limit;
        } while ($batch_count === $limit);
        return $out;
    }
    /**
     * Project rate plans for AI consumption.
     *
     * @param EntityId    $property_id Property ID.
     * @param string|null $status      Optional status filter.
     *
     * @return array<int, array<string, mixed>>
     */
    private function map_rate_plans(EntityId $property_id, ?string $status): array
    {
        $out = array();
        $limit = 200;
        $offset = 0;
        do {
            $batch = $this->rate_plans->find_by_property($property_id, new RatePlanQueryFilter($status, null, $limit, $offset, RatePlanQueryFilter::ORDER_SORT_ASC))->all();
            foreach ($batch as $plan) {
                $row = $plan->to_api_array();
                $out[] = array('id' => (int) ($row['id'] ?? 0), 'name' => (string) ($row['name'] ?? ''), 'status' => (string) ($row['status'] ?? ''), 'is_public' => (bool) ($row['is_public'] ?? \false), 'parent_rate_plan_id' => $row['parent_rate_plan_id'] ?? null, 'derivation_type' => $plan->get_derivation_type(), 'derivation_value' => $plan->get_derivation_percentage_factor() ?? $plan->get_derivation_fixed_delta_cents(), 'cost_floor_cents' => $plan->get_cost_floor_cents(), 'cancellation_policy_id' => $row['cancellation_policy_id'] ?? null);
            }
            $batch_count = \count($batch);
            $offset += $limit;
        } while ($batch_count === $limit);
        return $out;
    }
    /**
     * Project booking policies for AI consumption.
     *
     * @param EntityId $property_id Property ID.
     *
     * @return array<int, array<string, mixed>>
     */
    private function map_policies(EntityId $property_id): array
    {
        $policies = $this->policies->find_by_property($property_id);
        $out = array();
        foreach ($policies as $policy) {
            $row = $policy->to_array();
            $out[] = array('id' => (int) ($row['id'] ?? 0), 'name' => (string) ($row['name'] ?? ''), 'is_default' => (bool) ($row['is_default'] ?? \false), 'deposit_type' => (string) ($row['deposit_type'] ?? 'none'), 'deposit_value' => $row['deposit_value'] ?? 0);
        }
        return $out;
    }
}
