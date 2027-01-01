<?php

/**
 * Immutable collection of Booking entities.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Booking\Repository;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Booking\Entity\Booking;
use ArrayIterator;
use Countable;
use InvalidArgumentException;
use IteratorAggregate;
use Traversable;
/**
 * Result slice for booking search.
 */
final class BookingCollection implements Countable, IteratorAggregate
{
    /**
     * Booking entities.
     *
     * @var list<Booking>
     */
    private array $items;
    /**
     * Constructor.
     *
     * @param array<int, Booking> $items Bookings.
     *
     * @throws InvalidArgumentException When an element is not a Booking.
     */
    public function __construct(array $items)
    {
        foreach ($items as $item) {
            if (!$item instanceof Booking) {
                throw new InvalidArgumentException('BookingCollection accepts only Booking instances.');
            }
        }
        $this->items = \array_values($items);
    }
    /**
     * All bookings as array.
     *
     * @return list<Booking>
     */
    public function all(): array
    {
        return $this->items;
    }
    /**
     * Number of bookings in the collection.
     */
    public function count(): int
    {
        return \count($this->items);
    }
    /**
     * Iterator for foreach support.
     *
     * @return Traversable<int, Booking>
     */
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->items);
    }
}
