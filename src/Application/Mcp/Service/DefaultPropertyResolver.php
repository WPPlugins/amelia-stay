<?php

/**
 * Resolves explicit or single-property default `property_id` for abilities.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Mcp\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\PropertyException;
use AmeliaStay\Domain\Property\Entity\Property;
use AmeliaStay\Domain\Property\Repository\PropertyQueryFilter;
use AmeliaStay\Domain\Property\Repository\PropertyRepositoryInterface;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
use AmeliaStay\Domain\Shared\ValueObject\LifecycleStatus;
/**
 * Resolves a target `Property` aggregate:
 * - when `$property_id` is supplied, loads that non-deleted property;
 * - when `$property_id` is omitted (`null`), auto-selects the sole active property on single-property sites,
 *   or raises a domain exception when zero or multiple active properties exist.
 */
final class DefaultPropertyResolver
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
     */
    public function __construct(PropertyRepositoryInterface $properties)
    {
        $this->properties = $properties;
    }
    /**
     * Resolve a property aggregate from an optional property ID.
     *
     * @param int|null $property_id Explicit property ID, or `null` to auto-resolve.
     *
     * @throws PropertyException When no matching property exists or disambiguation is required.
     */
    public function resolve(?int $property_id): Property
    {
        if (null !== $property_id) {
            if (1 > $property_id) {
                throw new PropertyException('Property not found.', 'ameliastay_property_not_found', 404);
            }
            $property = $this->properties->find_by_id(new EntityId($property_id));
            if (null === $property) {
                throw new PropertyException('Property not found.', 'ameliastay_property_not_found', 404);
            }
            return $property;
        }
        $active = $this->properties->find_all(new PropertyQueryFilter(LifecycleStatus::Active()->value, null, null, 10, 0))->all();
        if (1 === \count($active)) {
            return $active[0];
        }
        if (0 === \count($active)) {
            throw new PropertyException('Property not found.', 'ameliastay_property_not_found', 404);
        }
        $choices = array();
        foreach ($active as $candidate) {
            $row = $candidate->to_api_array();
            $choices[] = array('id' => (int) ($row['id'] ?? 0), 'name' => (string) ($row['name'] ?? ''));
        }
        $exception = new PropertyException('property_id is required when multiple properties are active.', 'ameliastay_missing_property_id', 400, array('available_properties' => $choices));
        throw $exception;
    }
}
