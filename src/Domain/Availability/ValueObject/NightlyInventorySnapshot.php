<?php

/**
 * Per-night inventory consumption for one accommodation type.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Availability\ValueObject;

defined( 'ABSPATH' ) || exit;

/**
 * Active accommodations and the nightly units consumed by each source.
 *
 * Maps are keyed by Y-m-d and may be sparse; a missing night counts as zero.
 */
final class NightlyInventorySnapshot
{
    /**
     * @var int
     * @readonly
     */
    public int $active;
    /**
     * @var array<string, int>
     */
    private array $booked;
    /**
     * @var array<string, int>
     */
    private array $locked;
    /**
     * @var array<string, int>
     */
    private array $ooo;
    /**
     * @var array<string, int>
     */
    private array $blocks;
    /**
     * Constructor.
     *
     * @param int                $active Active physical accommodations.
     * @param array<string, int> $booked Booked units per night (buffer-widened).
     * @param array<string, int> $locked Unexpired checkout holds per night.
     * @param array<string, int> $ooo    Distinct out-of-order accommodations per night.
     * @param array<string, int> $blocks Date blocks per night.
     */
    public function __construct(int $active, array $booked, array $locked, array $ooo, array $blocks)
    {
        $this->active = $active;
        $this->booked = $booked;
        $this->locked = $locked;
        $this->ooo = $ooo;
        $this->blocks = $blocks;
    }
    /**
     * Booked units on a night.
     *
     * @param string $date Night (Y-m-d).
     */
    public function booked_on(string $date): int
    {
        return (int) ($this->booked[$date] ?? 0);
    }
    /**
     * Held units on a night.
     *
     * @param string $date Night (Y-m-d).
     */
    public function locked_on(string $date): int
    {
        return (int) ($this->locked[$date] ?? 0);
    }
    /**
     * Out-of-order accommodations on a night.
     *
     * @param string $date Night (Y-m-d).
     */
    public function ooo_on(string $date): int
    {
        return (int) ($this->ooo[$date] ?? 0);
    }
    /**
     * Date blocks on a night.
     *
     * @param string $date Night (Y-m-d).
     */
    public function blocks_on(string $date): int
    {
        return (int) ($this->blocks[$date] ?? 0);
    }
    /**
     * Sellable units left on a night; negative when demand exceeds capacity.
     *
     * @param string $date Night (Y-m-d).
     */
    public function remaining_on(string $date): int
    {
        return $this->active - $this->booked_on($date) - $this->locked_on($date) - $this->ooo_on($date) - $this->blocks_on($date);
    }
    /**
     * Whether releasing checkout and payment holds alone frees a unit.
     *
     * @param string $date Night (Y-m-d).
     */
    public function held_only_on(string $date): bool
    {
        $remaining = $this->remaining_on($date);
        return $remaining <= 0 && $remaining + $this->locked_on($date) > 0;
    }
}
