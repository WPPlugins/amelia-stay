<?php

/**
 * Domain event emitted when a property is created in memory.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Property\Event;

defined( 'ABSPATH' ) || exit;

/**
 * Raised from {@see Property::create()}.
 */
final class PropertyCreated
{
    /**
     * Property slug at creation time.
     *
     * @var string
     */
    private string $slug;
    /**
     * Constructor.
     *
     * @param string $slug Normalized slug.
     */
    public function __construct(string $slug)
    {
        $this->slug = $slug;
    }
    /**
     * Slug snapshot.
     */
    public function slug(): string
    {
        return $this->slug;
    }
}
