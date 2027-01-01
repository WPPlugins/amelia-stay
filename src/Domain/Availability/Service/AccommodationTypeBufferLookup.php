<?php

/**
 * Buffer-night window lookup for an accommodation type.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Availability\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\AccommodationType\Repository\AccommodationTypeRepositoryInterface;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
/**
 * Resolves the preparation/turnover buffers the ledger widens bookings with.
 */
final class AccommodationTypeBufferLookup
{
    /**
     * @var AccommodationTypeRepositoryInterface
     */
    private AccommodationTypeRepositoryInterface $accommodation_types;
    /**
     * Constructor.
     *
     * @param AccommodationTypeRepositoryInterface $accommodation_types Accommodation type reads.
     */
    public function __construct(AccommodationTypeRepositoryInterface $accommodation_types)
    {
        $this->accommodation_types = $accommodation_types;
    }
    /**
     * Buffer nights for a property-scoped accommodation type.
     *
     * @param int $property_id           Property id.
     * @param int $accommodation_type_id Accommodation type id.
     *
     * @return array{before: int, after: int}|null Null when the type is not in the property.
     */
    public function find(int $property_id, int $accommodation_type_id): ?array
    {
        if ($property_id < 1 || $accommodation_type_id < 1) {
            return null;
        }
        $type = $this->accommodation_types->find_by_id(new EntityId($property_id), new EntityId($accommodation_type_id));
        if (null === $type) {
            return null;
        }
        $row = $type->to_array();
        return array('before' => (int) ($row['buffer_nights_before'] ?? 0), 'after' => (int) ($row['buffer_nights_after'] ?? 0));
    }
}
