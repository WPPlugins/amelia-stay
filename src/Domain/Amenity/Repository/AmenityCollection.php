<?php

/**
 * Amenity collection.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Amenity\Repository;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Amenity\Entity\Amenity;
use ArrayIterator;
use Countable;
use InvalidArgumentException;
use IteratorAggregate;
use Traversable;
/**
 * Immutable amenity result set.
 */
final class AmenityCollection implements Countable, IteratorAggregate
{
    /**
     * Amenity items.
     *
     * @var Amenity[]
     */
    private array $items;
    /**
     * Constructor.
     *
     * @param Amenity[] $items Amenity entities.
     * @throws InvalidArgumentException When an item is not an amenity.
     */
    public function __construct(array $items)
    {
        foreach ($items as $item) {
            if (!$item instanceof Amenity) {
                throw new InvalidArgumentException('AmenityCollection accepts only Amenity instances.');
            }
        }
        $this->items = array_values($items);
    }
    /**
     * All items.
     *
     * @return Amenity[]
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
        return count($this->items);
    }
    /**
     * Iterator.
     *
     * @return Traversable<int, Amenity>
     */
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->items);
    }
}
