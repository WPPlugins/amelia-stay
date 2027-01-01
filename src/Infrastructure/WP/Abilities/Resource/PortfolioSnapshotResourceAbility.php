<?php

/**
 * MCP Resource Ability: `ameliastay/resource-portfolio`.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Abilities\Resource;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\AccommodationType\Repository\AccommodationTypeQueryFilter;
use AmeliaStay\Domain\AccommodationType\Repository\AccommodationTypeRepositoryInterface;
use AmeliaStay\Domain\Property\Repository\PropertyQueryFilter;
use AmeliaStay\Domain\Property\Repository\PropertyRepositoryInterface;
use AmeliaStay\Domain\RatePlan\Repository\RatePlanQueryFilter;
use AmeliaStay\Domain\RatePlan\Repository\RatePlanRepositoryInterface;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
use AmeliaStay\Infrastructure\WP\Abilities\AbilityCategoryRegistrar;
use AmeliaStay\Infrastructure\WP\Abilities\Support\AbstractAbility;
use AmeliaStay\Infrastructure\WP\Access\Capabilities;
use AmeliaStay\Infrastructure\WP\Options\McpPluginSettings;
use Closure;
use AmeliaStayVendor\Psr\Log\LoggerInterface;
/**
 * Exposes a compact JSON snapshot of active properties, room types, rate plans, and feature flags at `ameliastay://portfolio`.
 */
final class PortfolioSnapshotResourceAbility extends AbstractAbility
{
    /**
     * @var PropertyRepositoryInterface
     * @readonly
     */
    private PropertyRepositoryInterface $properties;
    /**
     * @var AccommodationTypeRepositoryInterface
     * @readonly
     */
    private AccommodationTypeRepositoryInterface $accommodation_types;
    /**
     * @var RatePlanRepositoryInterface
     * @readonly
     */
    private RatePlanRepositoryInterface $rate_plans;
    /**
     * @var Closure
     * @readonly
     */
    private Closure $features;
    /**
     * Canonical MCP resource URI.
     */
    public const URI = 'ameliastay://portfolio';
    /**
     * Constructor.
     *
     * @param PropertyRepositoryInterface          $properties          Property repository.
     * @param AccommodationTypeRepositoryInterface $accommodation_types Accommodation type repository.
     * @param RatePlanRepositoryInterface          $rate_plans          Rate plan repository.
     * @param Closure                              $features            Returns the features the modules report, by name.
     * @param LoggerInterface|null                 $logger              Optional logger.
     */
    public function __construct(PropertyRepositoryInterface $properties, AccommodationTypeRepositoryInterface $accommodation_types, RatePlanRepositoryInterface $rate_plans, Closure $features, ?LoggerInterface $logger = null)
    {
        $this->properties = $properties;
        $this->accommodation_types = $accommodation_types;
        $this->rate_plans = $rate_plans;
        $this->features = $features;
        parent::__construct($logger);
    }
    /**
     * {@inheritDoc}
     */
    public function id(): string
    {
        return 'ameliastay/resource-portfolio';
    }
    /**
     * {@inheritDoc}
     */
    public function mcp_type(): string
    {
        return self::MCP_TYPE_RESOURCE;
    }
    /**
     * {@inheritDoc}
     */
    protected function label(): string
    {
        return \__('Amelia Stay Portfolio Snapshot', 'amelia-stay');
    }
    /**
     * {@inheritDoc}
     */
    protected function description(): string
    {
        return \__('Compact JSON directory of active properties, currencies, timezones, accommodation type IDs and rate plan IDs.', 'amelia-stay');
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
        return array(Capabilities::VIEW_REPORTS, Capabilities::MANAGE_BOOKINGS, Capabilities::MANAGE_PROPERTIES);
    }
    /**
     * {@inheritDoc}
     */
    protected function extra_mcp_meta(): array
    {
        return array('uri' => self::URI, 'mimeType' => 'application/json', 'annotations' => array('audience' => array('assistant'), 'priority' => 0.85));
    }
    private const PROPERTY_LIMIT = 50;
    private const ITEM_LIMIT = 100;
    /**
     * Execute the ability with normalized input.
     *
     * @param array<string, mixed> $input Normalized input.
     *
     * @return mixed
     */
    protected function handle(array $input)
    {
        unset($input);
        $fetched_properties = $this->properties->find_all(new PropertyQueryFilter('active', null, null, self::PROPERTY_LIMIT + 1, 0))->all();
        $properties_truncated = \count($fetched_properties) > self::PROPERTY_LIMIT;
        $active_properties = \array_slice($fetched_properties, 0, self::PROPERTY_LIMIT);
        $property_rows = array();
        foreach ($active_properties as $property) {
            $data = $property->to_api_array();
            $property_id = (int) ($data['id'] ?? 0);
            if (0 >= $property_id) {
                continue;
            }
            $entity_id = new EntityId($property_id);
            $types = $this->compact_types($entity_id);
            $plans = $this->compact_plans($entity_id);
            $row = array('id' => $property_id, 'name' => (string) ($data['name'] ?? ''), 'currency' => (string) ($data['base_currency'] ?? $data['currency'] ?? 'USD'), 'timezone' => (string) ($data['timezone'] ?? 'UTC'), 'check_in_time' => (string) ($data['check_in_time'] ?? '15:00'), 'check_out_time' => (string) ($data['check_out_time'] ?? '11:00'), 'accommodation_types' => $types['items'], 'accommodation_types_truncated' => $types['truncated'], 'rate_plans' => $plans['items'], 'rate_plans_truncated' => $plans['truncated']);
            if ($types['truncated']) {
                $row['accommodation_types_more_ability'] = 'ameliastay/get-property-catalog';
            }
            if ($plans['truncated']) {
                $row['rate_plans_more_ability'] = 'ameliastay/list-rate-plans';
            }
            $property_rows[] = $row;
        }
        $snapshot = array('mcp_readonly_mode' => McpPluginSettings::is_readonly_mode(), 'properties' => $property_rows, 'properties_truncated' => $properties_truncated);
        $features = ($this->features)();
        if (array() !== $features) {
            $snapshot['features'] = $features;
        }
        if ($properties_truncated) {
            $snapshot['properties_more_ability'] = 'ameliastay/list-properties';
        }
        $json = \wp_json_encode($snapshot);
        return array(array('uri' => self::URI, 'mimeType' => 'application/json', 'text' => \false === $json ? '{}' : $json));
    }
    /**
     * Return compact room type IDs and names for a property, plus truncation flag.
     *
     * @param EntityId $property_id Property ID.
     *
     * @return array{items: array<int, array<string, mixed>>, truncated: bool}
     */
    private function compact_types(EntityId $property_id): array
    {
        $fetched = $this->accommodation_types->find_by_property($property_id, new AccommodationTypeQueryFilter('active', self::ITEM_LIMIT + 1, 0, AccommodationTypeQueryFilter::ORDER_SORT_ASC))->all();
        $truncated = \count($fetched) > self::ITEM_LIMIT;
        $types = \array_slice($fetched, 0, self::ITEM_LIMIT);
        $out = array();
        foreach ($types as $type) {
            $row = $type->to_api_array();
            $out[] = array('id' => (int) ($row['id'] ?? 0), 'name' => (string) ($row['name'] ?? ''), 'max_occupancy' => (int) ($row['max_occupancy'] ?? 1));
        }
        return array('items' => $out, 'truncated' => $truncated);
    }
    /**
     * Return compact rate plan IDs and names for a property, plus truncation flag.
     *
     * @param EntityId $property_id Property ID.
     *
     * @return array{items: array<int, array<string, mixed>>, truncated: bool}
     */
    private function compact_plans(EntityId $property_id): array
    {
        $fetched = $this->rate_plans->find_by_property($property_id, new RatePlanQueryFilter('active', null, self::ITEM_LIMIT + 1, 0, RatePlanQueryFilter::ORDER_SORT_ASC))->all();
        $truncated = \count($fetched) > self::ITEM_LIMIT;
        $plans = \array_slice($fetched, 0, self::ITEM_LIMIT);
        $out = array();
        foreach ($plans as $plan) {
            $row = $plan->to_api_array();
            $out[] = array('id' => (int) ($row['id'] ?? 0), 'name' => (string) ($row['name'] ?? ''), 'is_public' => (bool) ($row['is_public'] ?? \false));
        }
        return array('items' => $out, 'truncated' => $truncated);
    }
}
