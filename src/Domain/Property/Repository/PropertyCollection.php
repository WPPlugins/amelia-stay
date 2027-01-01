<?php

/**
 * Immutable collection of Property entities.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Property\Repository;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Property\Entity\Property;
use ArrayIterator;
use Countable;
use InvalidArgumentException;
use IteratorAggregate;
use Traversable;
/**
 * Result of {@see PropertyRepositoryInterface::find_all()}.
 */
final class PropertyCollection implements Countable, IteratorAggregate
{
    /**
     * Immutable set of properties.
     *
     * @var list<Property>
     */
    private array $items;
    /**
     * Constructor.
     *
     * @param array<int, Property> $items Properties.
     *
     * @throws InvalidArgumentException When any item is not a Property.
     */
    public function __construct(array $items)
    {
        foreach ($items as $item) {
            if (!$item instanceof Property) {
                throw new InvalidArgumentException('PropertyCollection accepts only Property instances.');
            }
        }
        $this->items = \array_values($items);
    }
    /**
     * All items.
     *
     * @return list<Property>
     */
    public function all(): array
    {
        return $this->items;
    }
    /**
     * Number of items.
     */
    public function count(): int
    {
        return \count($this->items);
    }
    /**
     * Iterator over items.
     *
     * @return Traversable<int, Property>
     */
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->items);
    }
}
