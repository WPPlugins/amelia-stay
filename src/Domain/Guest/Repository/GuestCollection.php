<?php

/**
 * Immutable collection of Guest entities.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Guest\Repository;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Guest\Entity\Guest;
use ArrayIterator;
use Countable;
use InvalidArgumentException;
use IteratorAggregate;
use Traversable;
/**
 * Result slice for guest search.
 */
final class GuestCollection implements Countable, IteratorAggregate
{
    /**
     * Guests in this slice.
     *
     * @var list<Guest>
     */
    private array $items;
    /**
     * Constructor.
     *
     * @param array<int, Guest> $items Guests.
     *
     * @throws InvalidArgumentException When invalid type.
     */
    public function __construct(array $items)
    {
        foreach ($items as $item) {
            if (!$item instanceof Guest) {
                throw new InvalidArgumentException('GuestCollection accepts only Guest instances.');
            }
        }
        $this->items = \array_values($items);
    }
    /**
     * All guests in stable order.
     *
     * @return list<Guest>
     */
    public function all(): array
    {
        return $this->items;
    }
    /**
     * Number of guests in the collection.
     *
     * @return int
     */
    public function count(): int
    {
        return \count($this->items);
    }
    /**
     * Iterator for foreach support.
     *
     * @return Traversable<int, Guest>
     */
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->items);
    }
}
