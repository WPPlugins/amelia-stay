<?php

/**
 * Immutable collection of AccommodationType entities.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\AccommodationType\Repository;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\AccommodationType\Entity\AccommodationType;
use ArrayIterator;
use Countable;
use InvalidArgumentException;
use IteratorAggregate;
use Traversable;
/**
 * Result of {@see AccommodationTypeRepositoryInterface::find_by_property()}.
 */
final class AccommodationTypeCollection implements Countable, IteratorAggregate
{
    /**
     * Immutable set of accommodation types.
     *
     * @var list<AccommodationType>
     */
    private array $items;
    /**
     * Constructor.
     *
     * @param array<int, AccommodationType> $items Accommodation types.
     *
     * @throws InvalidArgumentException When any item is not a AccommodationType.
     */
    public function __construct(array $items)
    {
        foreach ($items as $item) {
            if (!$item instanceof AccommodationType) {
                throw new InvalidArgumentException('AccommodationTypeCollection accepts only AccommodationType instances.');
            }
        }
        $this->items = \array_values($items);
    }
    /**
     * All items.
     *
     * @return list<AccommodationType>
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
     * @return Traversable<int, AccommodationType>
     */
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->items);
    }
}
