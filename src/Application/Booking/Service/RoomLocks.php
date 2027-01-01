<?php

/**
 * Physical-room locks taken before a transaction reads anything.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Booking\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Accommodation\Exception\AccommodationNotLockableException;
use AmeliaStay\Domain\Accommodation\Repository\AccommodationServicePeriodRepositoryInterface;
/**
 * The rooms a room writer locked, taken before the first consistent read of its transaction.
 *
 * Under InnoDB REPEATABLE READ the first plain read fixes what the transaction sees. Hydrating
 * the booking is such a read, so a room lock taken after it would let the overlap check miss an
 * assignment another transaction committed while this one waited for the room (AMST-236).
 *
 * A missing or inactive room is left out; the caller reports it where it validates the target,
 * so error precedence stays as it was. A failed lock (lock wait timeout, deadlock) propagates:
 * after a deadlock InnoDB has rolled the whole transaction back, so no lock is held any more.
 */
final class RoomLocks
{
    /**
     * @var array<int, int>
     */
    private array $requested_ids;
    /**
     * @var array<int, int>
     */
    private array $accommodation_ids;
    /**
     * Constructor.
     *
     * @param array<int,int> $requested_ids     Rooms the caller asked to lock.
     * @param array<int,int> $accommodation_ids Locked room ids.
     */
    private function __construct(array $requested_ids, array $accommodation_ids)
    {
        $this->requested_ids = $requested_ids;
        $this->accommodation_ids = $accommodation_ids;
    }
    /**
     * Lock rooms in ascending id order, the order the accommodation-type lock uses.
     *
     * @param AccommodationServicePeriodRepositoryInterface $periods           Room lock port.
     * @param int                                           $property_id       Property scope.
     * @param array<int,int|null>                           $accommodation_ids Target rooms; null means none.
     */
    public static function acquire(AccommodationServicePeriodRepositoryInterface $periods, int $property_id, array $accommodation_ids): self
    {
        $ids = \array_values(\array_unique(\array_filter($accommodation_ids, static fn(?int $id): bool => null !== $id)));
        \sort($ids);
        $locked = array();
        foreach ($ids as $accommodation_id) {
            try {
                $periods->lock_accommodation($property_id, $accommodation_id);
                $locked[] = $accommodation_id;
            } catch (AccommodationNotLockableException $exception) {
                continue;
            }
        }
        return new self($ids, $locked);
    }
    /**
     * Whether the caller asked to lock a room, whether or not it could be locked.
     *
     * @param int $accommodation_id Room id.
     */
    public function requested(int $accommodation_id): bool
    {
        return \in_array($accommodation_id, $this->requested_ids, \true);
    }
    /**
     * Whether this transaction holds the lock of a room.
     *
     * @param int $accommodation_id Room id.
     */
    public function holds(int $accommodation_id): bool
    {
        return \in_array($accommodation_id, $this->accommodation_ids, \true);
    }
}
