<?php

/**
 * Typed collection of per-night booking items.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Booking\ValueObject;

defined( 'ABSPATH' ) || exit;

use ArrayIterator;
use Countable;
use InvalidArgumentException;
use IteratorAggregate;
use Traversable;
/**
 * Immutable list of {@see BookingItem} instances.
 */
final class BookingItemCollection implements Countable, IteratorAggregate
{
    /**
     * Booking items.
     *
     * @var list<BookingItem>
     */
    private array $items;
    /**
     * Constructor.
     *
     * @param array<int, BookingItem> $items Nightly rate lines.
     *
     * @throws InvalidArgumentException When an element is not a BookingItem.
     */
    public function __construct(array $items)
    {
        foreach ($items as $item) {
            if (!$item instanceof \AmeliaStay\Domain\Booking\ValueObject\BookingItem) {
                throw new InvalidArgumentException('BookingItemCollection accepts only BookingItem instances.');
            }
        }
        $this->items = \array_values($items);
    }
    /**
     * All items as array.
     *
     * @return list<BookingItem>
     */
    public function all(): array
    {
        return $this->items;
    }
    /**
     * Number of items in the collection.
     */
    public function count(): int
    {
        return \count($this->items);
    }
    /**
     * Sum of all nightly rate amounts in minor currency unit.
     */
    public function subtotal_cents(): int
    {
        $total = 0;
        foreach ($this->items as $item) {
            $total += $item->rate_amount_cents;
        }
        return $total;
    }
    /**
     * Return a new collection with booking_id set on every item.
     *
     * @param int $booking_id New booking PK.
     */
    public function with_booking_id(int $booking_id): self
    {
        $mapped = array();
        foreach ($this->items as $item) {
            $mapped[] = $item->with_booking_id($booking_id);
        }
        return new self($mapped);
    }
    /**
     * Iterator for foreach support.
     *
     * @return Traversable<int, BookingItem>
     */
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->items);
    }
}
