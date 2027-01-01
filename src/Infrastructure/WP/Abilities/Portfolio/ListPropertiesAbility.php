<?php

/**
 * Ability: `ameliastay/list-properties`.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Abilities\Portfolio;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Property\Repository\PropertyQueryFilter;
use AmeliaStay\Domain\Property\Repository\PropertyRepositoryInterface;
use AmeliaStay\Domain\Property\ValueObject\PropertyType;
use AmeliaStay\Domain\Shared\ValueObject\LifecycleStatus;
use AmeliaStay\Infrastructure\WP\Abilities\AbilityCategoryRegistrar;
use AmeliaStay\Infrastructure\WP\Abilities\Support\AbilityErrorMapper;
use AmeliaStay\Infrastructure\WP\Abilities\Support\AbilityInputReader;
use AmeliaStay\Infrastructure\WP\Abilities\Support\AbstractAbility;
use AmeliaStay\Infrastructure\WP\Access\Capabilities;
use AmeliaStayVendor\Psr\Log\LoggerInterface;
/**
 * Lists portfolio properties with IDs, type, status, timezone, and currency.
 */
final class ListPropertiesAbility extends AbstractAbility
{
    /**
     * @var PropertyRepositoryInterface
     * @readonly
     */
    private PropertyRepositoryInterface $properties;
    /**
     * Constructor.
     *
     * @param PropertyRepositoryInterface $properties Property repository.
     * @param LoggerInterface|null        $logger     Optional logger.
     */
    public function __construct(PropertyRepositoryInterface $properties, ?LoggerInterface $logger = null)
    {
        $this->properties = $properties;
        parent::__construct($logger);
    }
    /**
     * {@inheritDoc}
     */
    public function id(): string
    {
        return 'ameliastay/list-properties';
    }
    /**
     * {@inheritDoc}
     */
    protected function label(): string
    {
        return \__('List Properties', 'amelia-stay');
    }
    /**
     * {@inheritDoc}
     */
    protected function description(): string
    {
        return \__('Lists hotel or rental properties in the portfolio with their IDs, status, timezone, currency, and check-in/out times.', 'amelia-stay');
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
        return array(Capabilities::MANAGE_BOOKINGS, Capabilities::MANAGE_PROPERTIES);
    }
    /**
     * {@inheritDoc}
     */
    protected function input_schema(): array
    {
        return self::object_input_schema(array('status' => array('type' => 'string', 'enum' => array(LifecycleStatus::Active()->value, LifecycleStatus::Inactive()->value), 'description' => \__('Optional status filter (active or inactive).', 'amelia-stay')), 'type' => array('type' => 'string', 'enum' => PropertyType::allowed_strings(), 'description' => \__('Optional property type filter.', 'amelia-stay')), 'page' => array('type' => 'integer', 'minimum' => 1, 'default' => 1, 'description' => \__('Page number (1-based).', 'amelia-stay')), 'per_page' => array('type' => 'integer', 'minimum' => 1, 'maximum' => 100, 'default' => 25, 'description' => \__('Items per page (max 100).', 'amelia-stay'))));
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
        $status = AbilityInputReader::optional_string($input, 'status');
        if (null !== $status && !\in_array($status, array(LifecycleStatus::Active()->value, LifecycleStatus::Inactive()->value), \true)) {
            return AbilityErrorMapper::invalid_field('status', \__('Status must be "active" or "inactive".', 'amelia-stay'));
        }
        $type = AbilityInputReader::optional_string($input, 'type');
        if (null !== $type && !\in_array($type, PropertyType::allowed_strings(), \true)) {
            return AbilityErrorMapper::invalid_field('type', \__('Unsupported property type filter.', 'amelia-stay'));
        }
        $pagination = AbilityInputReader::pagination($input, 25, 100);
        $offset = ($pagination['page'] - 1) * $pagination['per_page'];
        $collection = $this->properties->find_all(new PropertyQueryFilter($status, $type, null, $pagination['per_page'], $offset));
        $items = array();
        foreach ($collection->all() as $property) {
            $row = $property->to_api_array();
            $items[] = array('id' => (int) ($row['id'] ?? 0), 'name' => (string) ($row['name'] ?? ''), 'slug' => (string) ($row['slug'] ?? ''), 'type' => (string) ($row['type'] ?? ''), 'status' => (string) ($row['status'] ?? ''), 'timezone' => (string) ($row['timezone'] ?? 'UTC'), 'currency' => (string) ($row['base_currency'] ?? $row['currency'] ?? 'USD'), 'country_code' => (string) ($row['country_code'] ?? ''), 'city' => (string) ($row['city'] ?? ''), 'check_in_time' => (string) ($row['check_in_time'] ?? ''), 'check_out_time' => (string) ($row['check_out_time'] ?? ''));
        }
        return array('items' => $items, 'page' => $pagination['page'], 'per_page' => $pagination['per_page'], 'total_count' => $this->count_matching($status, $type));
    }
    /**
     * Count properties matching the active `status` and `type` filters.
     *
     * @param string|null $status Optional status filter.
     * @param string|null $type   Optional property type filter.
     */
    private function count_matching(?string $status, ?string $type): int
    {
        if (null === $status && null === $type) {
            return $this->properties->count();
        }
        $total = 0;
        $limit = 200;
        $offset = 0;
        do {
            $batch_count = $this->properties->find_all(new PropertyQueryFilter($status, $type, null, $limit, $offset))->count();
            $total += $batch_count;
            $offset += $limit;
        } while ($batch_count === $limit);
        return $total;
    }
}
