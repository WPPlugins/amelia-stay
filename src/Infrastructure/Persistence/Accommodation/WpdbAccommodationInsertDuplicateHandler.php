<?php

/**
 * Maps duplicate-key insert failures to domain accommodation exceptions.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\Persistence\Accommodation;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\AccommodationException;
use AmeliaStay\Domain\Accommodation\Service\AccommodationValidation;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
/**
 * Interprets $wpdb duplicate errors for single and bulk accommodation inserts.
 */
final class WpdbAccommodationInsertDuplicateHandler
{
    /**
     * Utility class.
     */
    private function __construct()
    {
    }
    /**
     * Throw when last query failed with a duplicate key; bulk context yields bulk conflict shape.
     *
     * @param object                  $wpdb WordPress {@see \wpdb} (untyped for test doubles).
     * @param \Closure                $find_conflicting_accommodation_numbers `(EntityId, array<int, string>): array<int, string>`.
     * @param EntityId|null           $bulk_property_id Bulk batch property.
     * @param array<int, string>|null $bulk_candidate_numbers Bulk batch accommodation numbers.
     *
     * @return void
     *
     * @throws AccommodationException When duplicate is detected.
     */
    public static function throw_if_duplicate_accommodation_number(object $wpdb, \Closure $find_conflicting_accommodation_numbers, ?EntityId $bulk_property_id, ?array $bulk_candidate_numbers): void
    {
        $err = (string) $wpdb->last_error;
        if ('' === $err) {
            return;
        }
        if (\false === \stripos($err, 'duplicate')) {
            return;
        }
        if (null !== $bulk_property_id && null !== $bulk_candidate_numbers && array() !== $bulk_candidate_numbers) {
            $conflicts = $find_conflicting_accommodation_numbers($bulk_property_id, $bulk_candidate_numbers);
            if (array() !== $conflicts) {
                AccommodationValidation::assert_bulk_accommodation_numbers_not_conflicting_with_existing($conflicts);
            }
        }
        $e = new AccommodationException('Accommodation number is already in use for this property.', 'ameliastay_accommodation_number_conflict', 422, array('field' => 'accommodation_number'));
        throw $e;
    }
}
