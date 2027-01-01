<?php

/**
 * Domain event emitted when an accommodation type is created in memory.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\AccommodationType\Event;

defined( 'ABSPATH' ) || exit;

/**
 * Raised when a new accommodation type aggregate is created via the entity factory.
 */
final class AccommodationTypeCreated
{
    /**
     * Owning property id.
     *
     * @var int
     */
    private int $property_id;
    /**
     * Accommodation type slug at creation time.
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
