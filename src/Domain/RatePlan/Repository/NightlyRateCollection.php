<?php

/**
 * Immutable collection of NightlyRate entities.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\RatePlan\Repository;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\RatePlan\Entity\NightlyRate;
use ArrayIterator;
use Countable;
use InvalidArgumentException;
use IteratorAggregate;
use Traversable;
/**
 * Typed collection of nightly rate entities.
 */
final class NightlyRateCollection implements Countable, IteratorAggregate
{
    /**
     * Immutable set of nightly rates.
     *
     * @var list<NightlyRate>
     */
    private array $items;
    /**
     * Constructor.
     *
     * @param array<int, NightlyRate> $items Nightly rates.
     *
     * @throws InvalidArgumentException When any item is not a NightlyRate.
     */
    public function __construct(array $items)
    {
        foreach ($items as $item) {
            if (!$item instanceof NightlyRate) {
                throw new InvalidArgumentException('NightlyRateCollection accepts only NightlyRate instances.');
            }
        }
        $this->items = \array_values($items);
    }
    /**
     * All items.
     *
     * @return list<NightlyRate>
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
     * @return Traversable<int, NightlyRate>
     */
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->items);
    }
}
