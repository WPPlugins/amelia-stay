<?php

/**
 * Calendar availability map repository.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Persistence\Availability;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Availability\Repository\CalendarAvailabilityRepositoryInterface;
use DateTimeImmutable;
/**
 * Delegates property-scoped calendar reads to the batch SQL projection.
 */
final class WpdbCalendarAvailabilityRepository implements CalendarAvailabilityRepositoryInterface
{
    /**
     * Batch SQL projection.
     *
     * @var WpdbAvailabilityBatchQuery
     */
    private \AmeliaStay\Infrastructure\Persistence\Availability\WpdbAvailabilityBatchQuery $query;
    /**
     * Constructor.
     *
     * @param object $wpdb WordPress database connection.
     */
    public function __construct(object $wpdb)
    {
        $this->query = new \AmeliaStay\Infrastructure\Persistence\Availability\WpdbAvailabilityBatchQuery($wpdb);
    }
    /**
     * {@inheritDoc}
     *
     * @param int $property_id Property scope.
     */
    public function count_active_by_type(int $property_id): array
    {
        return $this->query->count_active_by_type($property_id);
    }
    /**
     * {@inheritDoc}
     *
     * @param int               $property_id         Property scope.
     * @param DateTimeImmutable $from                First day, inclusive.
     * @param DateTimeImmutable $to                  Last day, inclusive.
     * @param bool              $include_checked_out Whether checked-out bookings consume their nights.
     */
    public function count_booked_by_type_for_range(int $property_id, DateTimeImmutable $from, DateTimeImmutable $to, bool $include_checked_out = \true): array
    {
        return $this->query->count_booked_by_type_for_range($property_id, $from, $to, $include_checked_out);
    }
    /**
     * {@inheritDoc}
     *
     * @param int               $property_id Property scope.
     * @param DateTimeImmutable $from        First day, inclusive.
     * @param DateTimeImmutable $to          Last day, inclusive.
     * @param DateTimeImmutable $now         Current instant.
     */
    public function count_locked_by_type_for_range(int $property_id, DateTimeImmutable $from, DateTimeImmutable $to, DateTimeImmutable $now): array
    {
        return $this->query->count_locked_by_type_for_range($property_id, $from, $to, $now);
    }
    /**
     * {@inheritDoc}
     *
     * @param int               $property_id Property scope.
     * @param DateTimeImmutable $from        First day, inclusive.
     * @param DateTimeImmutable $to          Last day, inclusive.
     */
    public function count_out_of_order_by_type_for_range(int $property_id, DateTimeImmutable $from, DateTimeImmutable $to): array
    {
        return $this->query->count_out_of_order_by_type_for_range($property_id, $from, $to);
    }
    /**
     * {@inheritDoc}
     *
     * @param int               $property_id Property scope.
     * @param DateTimeImmutable $from        First day, inclusive.
     * @param DateTimeImmutable $to          Last day, inclusive.
     */
    public function count_external_blocks_by_type_for_range(int $property_id, DateTimeImmutable $from, DateTimeImmutable $to): array
    {
        return $this->query->count_external_blocks_by_type_for_range($property_id, $from, $to);
    }
}
