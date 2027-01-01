<?php

/**
 * Validates bulk accommodation entity batches before persistence.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\Persistence\Accommodation;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\AccommodationException;
use AmeliaStay\Domain\Accommodation\Entity\Accommodation;
/**
 * Ensures bulk accommodation arrays are homogeneous and well-formed.
 */
final class WpdbAccommodationBulkValidator
{
    /**
     * Utility class.
     */
    private function __construct()
    {
    }
    /**
     * Validate entities and return property id plus accommodation numbers.
     *
     * @param array<int, Accommodation> $accommodations Accommodation entities.
     *
     * @return array{0: int, 1: array<int, string>}
     *
     * @throws AccommodationException When the batch is invalid.
     */
    public static function property_id_and_accommodation_numbers(array $accommodations): array
    {
        if (array() === $accommodations) {
            throw new AccommodationException('Bulk create requires at least one accommodation.', 'ameliastay_accommodation_invalid_field', 422, array('field' => 'accommodations'));
        }
        $property_id = null;
        $numbers = array();
        foreach ($accommodations as $accommodation) {
            if (!$accommodation instanceof Accommodation) {
                throw new AccommodationException('Bulk create accepts only Accommodation instances.', 'ameliastay_accommodation_invalid_field', 422);
            }
            if (null !== $accommodation->id()) {
                throw new AccommodationException('Bulk create accommodations must not have an id.', 'ameliastay_accommodation_invalid_field', 422, array('field' => 'accommodations'));
            }
            $pid = $accommodation->property_id();
            if (null === $property_id) {
                $property_id = $pid;
            } elseif ($property_id !== $pid) {
                throw new AccommodationException('Bulk create requires a single property_id for all accommodations.', 'ameliastay_accommodation_invalid_field', 422, array('field' => 'accommodations'));
            }
            $row = $accommodation->to_array();
            $numbers[] = (string) $row['accommodation_number'];
        }
        return array((int) $property_id, $numbers);
    }
}
