<?php

/**
 * Maps charge rules to admin REST response arrays.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Rest\Finance\ChargeRule;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Finance\Entity\ChargeRule;
use AmeliaStay\Domain\AccommodationType\Repository\AccommodationTypeQueryFilter;
use AmeliaStay\Domain\AccommodationType\Repository\AccommodationTypeRepositoryInterface;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
/**
 * Adds REST-only display details to charge rule API rows.
 */
final class ChargeRuleResponseMapper
{
    /**
     * Accommodation types repository.
     *
     * @var AccommodationTypeRepositoryInterface
     */
    private AccommodationTypeRepositoryInterface $accommodation_types;
    /**
     * Constructor.
     *
     * @param AccommodationTypeRepositoryInterface $accommodation_types Accommodation types.
     */
    public function __construct(AccommodationTypeRepositoryInterface $accommodation_types)
    {
        $this->accommodation_types = $accommodation_types;
    }
    /**
     * Map rules to REST response arrays.
     *
     * @param int               $property_id Property id.
     * @param array<ChargeRule> $rules       Charge rules.
     *
     * @return list<array<string, mixed>>
     */
    public function to_list(int $property_id, array $rules): array
    {
        $accommodation_type_names = $this->accommodation_type_name_map($property_id);
        $out = array();
        foreach ($rules as $rule) {
            $out[] = $this->to_array_with_names($rule, $accommodation_type_names);
        }
        return $out;
    }
    /**
     * Map one rule to a REST response array.
     *
     * @param int        $property_id Property id.
     * @param ChargeRule $rule        Charge rule.
     *
     * @return array<string, mixed>
     */
    public function to_array(int $property_id, ChargeRule $rule): array
    {
        return $this->to_array_with_names($rule, $this->accommodation_type_name_map($property_id));
    }
    /**
     * Convert a charge rule to API data with accommodation type names.
     *
     * @param ChargeRule         $rule            Rule aggregate.
     * @param array<int, string> $accommodation_type_names Accommodation type names keyed by id.
     *
     * @return array<string, mixed>
     */
    private function to_array_with_names(ChargeRule $rule, array $accommodation_type_names): array
    {
        $data = $rule->to_api_array();
        $data['accommodation_types'] = $this->selected_accommodation_types_for_rule($data, $accommodation_type_names);
        return $data;
    }
    /**
     * Build selected accommodation type display data.
     *
     * @param array<string, mixed> $rule_data       Rule API data.
     * @param array<int, string>   $accommodation_type_names Accommodation type names keyed by id.
     *
     * @return list<array{id: int, name: string}>
     */
    private function selected_accommodation_types_for_rule(array $rule_data, array $accommodation_type_names): array
    {
        if (!empty($rule_data['applies_to_all_accommodation_types'])) {
            return array();
        }
        $out = array();
        foreach ($rule_data['accommodation_type_ids'] as $accommodation_type_id) {
            $id = (int) $accommodation_type_id;
            $name = $accommodation_type_names[$id] ?? '#' . $id;
            $out[] = array('id' => $id, 'name' => $name);
        }
        return $out;
    }
    /**
     * Load accommodation type names for a property.
     *
     * @param int $property_id Property id.
     *
     * @return array<int, string>
     */
    private function accommodation_type_name_map(int $property_id): array
    {
        $map = array();
        $limit = 1000;
        $offset = 0;
        do {
            $collection = $this->accommodation_types->find_by_property(new EntityId($property_id), new AccommodationTypeQueryFilter(null, $limit, $offset, AccommodationTypeQueryFilter::ORDER_SORT_ASC));
            foreach ($collection as $accommodation_type) {
                $data = $accommodation_type->to_api_array();
                $id = (int) ($data['id'] ?? 0);
                if ($id > 0) {
                    $map[$id] = (string) $data['name'];
                }
            }
            $count = $collection->count();
            $offset += $limit;
        } while ($count === $limit);
        return $map;
    }
}
