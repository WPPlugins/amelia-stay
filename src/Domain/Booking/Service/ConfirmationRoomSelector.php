<?php

/**
 * Room selection for newly confirmed bookings.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Booking\Service;

defined( 'ABSPATH' ) || exit;

/**
 * Prefer the lightest upcoming workload, then natural room number and id.
 */
final class ConfirmationRoomSelector
{
    /**
     * Select an eligible room without changing the bulk assignment ranking.
     *
     * @param array<int,array{accommodation_id:int,accommodation_number:string,upcoming_bookings:int}> $eligible Eligible rooms.
     * @return int|null
     */
    public function select(array $eligible): ?int
    {
        \usort($eligible, static function (array $left, array $right): int {
            $count_order = $left['upcoming_bookings'] <=> $right['upcoming_bookings'];
            if (0 !== $count_order) {
                return $count_order;
            }
            $number_order = \strnatcasecmp($left['accommodation_number'], $right['accommodation_number']);
            return 0 !== $number_order ? $number_order : $left['accommodation_id'] <=> $right['accommodation_id'];
        });
        return $eligible[0]['accommodation_id'] ?? null;
    }
}
