<?php

/**
 * Domain event emitted when a rate plan is created in memory.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\RatePlan\Event;

defined( 'ABSPATH' ) || exit;

/**
 * Raised when a new rate plan aggregate is created via the entity factory.
 */
final class RatePlanCreated
{
    /**
     * Owning property id.
     *
     * @var int
     */
    private int $property_id;
    /**
     * Rate plan slug at creation time.
     *
     * @var string
     */
    private string $slug;
    /**
     * Constructor.
     *
     * @param int    $property_id Property id.
     * @param string $slug        Normalized slug.
     */
    public function __construct(int $property_id, string $slug)
    {
        $this->property_id = $property_id;
        $this->slug = $slug;
    }
    /**
     * Property id snapshot.
     */
    public function property_id(): int
    {
        return $this->property_id;
    }
    /**
     * Slug snapshot.
     */
    public function slug(): string
    {
        return $this->slug;
    }
}
