<?php

/**
 * Immutable collection of Accommodation entities.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Accommodation\Repository;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Accommodation\Entity\Accommodation;
use ArrayIterator;
use Countable;
use InvalidArgumentException;
use IteratorAggregate;
use Traversable;
/**
 * Result of accommodation repository list methods.
 */
final class AccommodationCollection implements Countable, IteratorAggregate
{
    /**
     * Immutable set of accommodations.
     *
     * @var list<Accommodation>
     */
    private array $items;
    /**
     * Constructor.
     *
     * @param array<int, Accommodation> $items Accommodations.
     *
     * @throws InvalidArgumentException When any item is not a Accommodation.
     */
    public function __construct(array $items)
    {
        foreach ($items as $item) {
            if (!$item instanceof Accommodation) {
                throw new InvalidArgumentException('AccommodationCollection accepts only Accommodation instances.');
            }
        }
        $this->items = \array_values($items);
    }
    /**
     * All items.
     *
     * @return list<Accommodation>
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
     * @return Traversable<int, Accommodation>
     */
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->items);
    }
}
