<?php

/**
 * Accommodation booking count persistence contract.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Accommodation\Repository;

defined( 'ABSPATH' ) || exit;

use DateTimeImmutable;
/**
 * Provides assigned booking counts for accommodation admin list enrichment.
 */
interface AccommodationBookingCountRepositoryInterface
{
    /**
     * Count active bookings per assigned room whose stay ends after a date.
     *
     * @param int               $property_id Property scope.
     * @param DateTimeImmutable $after       Stays ending on or before this date are ignored.
     *
     * @return array<int, int> Booking count keyed by accommodation id.
     */
    public function count_assigned_after(int $property_id, DateTimeImmutable $after): array;
}
