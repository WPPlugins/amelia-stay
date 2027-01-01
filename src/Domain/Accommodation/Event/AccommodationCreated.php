<?php

/**
 * Domain event emitted when an accommodation is created in memory.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Accommodation\Event;

defined( 'ABSPATH' ) || exit;

/**
 * Raised when a new accommodation aggregate is created via the entity factory.
 */
final class AccommodationCreated
{
    /**
     * Owning property id.
     *
     * @var int
     */
    private int $property_id;
    /**
     * Accommodation number at creation time.
     *
     * @var string
     */
    private string $accommodation_number;
    /**
     * Constructor.
     *
     * @param int    $property_id Property id.
     * @param string $accommodation_number Normalized accommodation number.
     */
    public function __construct(int $property_id, string $accommodation_number)
    {
        $this->property_id = $property_id;
        $this->accommodation_number = $accommodation_number;
    }
    /**
     * Property id snapshot.
     */
    public function property_id(): int
    {
        return $this->property_id;
    }
    /**
     * Accommodation number snapshot.
     */
    public function accommodation_number(): string
    {
        return $this->accommodation_number;
    }
}
