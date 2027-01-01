<?php

/**
 * Immutable collection of RatePlan entities.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\RatePlan\Repository;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\RatePlan\Entity\RatePlan;
use ArrayIterator;
use Countable;
use InvalidArgumentException;
use IteratorAggregate;
use Traversable;
/**
 * Result of {@see RatePlanRepositoryInterface::find_by_property()}.
 */
final class RatePlanCollection implements Countable, IteratorAggregate
{
    /**
     * Immutable set of rate plans.
     *
     * @var list<RatePlan>
     */
    private array $items;
    /**
     * Constructor.
     *
     * @param array<int, RatePlan> $items Rate plans.
     *
     * @throws InvalidArgumentException When any item is not a RatePlan.
     */
    public function __construct(array $items)
    {
        foreach ($items as $item) {
            if (!$item instanceof RatePlan) {
                throw new InvalidArgumentException('RatePlanCollection accepts only RatePlan instances.');
            }
        }
        $this->items = \array_values($items);
    }
    /**
     * All items.
     *
     * @return list<RatePlan>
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
     * @return Traversable<int, RatePlan>
     */
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->items);
    }
}
