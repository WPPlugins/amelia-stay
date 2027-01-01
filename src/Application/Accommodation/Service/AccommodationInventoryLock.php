<?php

/**
 * Transaction that changes one room.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Accommodation\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Accommodation\Entity\Accommodation;
use AmeliaStay\Domain\Accommodation\Repository\AccommodationRepositoryInterface;
use AmeliaStay\Domain\Availability\Repository\AvailabilityRepositoryInterface;
use AmeliaStay\Domain\Exception\AccommodationException;
use AmeliaStay\Domain\Shared\Port\TransactionManagerInterface;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
use Throwable;
/**
 * Begins a transaction that holds a room, and with it the inventory of its accommodation type,
 * before anything is read. Under InnoDB REPEATABLE READ the first plain read fixes what the
 * transaction sees, so a read before the locks would miss a block or booking that another request
 * committed while this one waited (see {@see \AmeliaStay\Application\Booking\Service\RoomLocks}).
 *
 * Locks are taken in the order every inventory write uses: the rooms of each accommodation type in
 * ascending type order, then the room itself, which the type lock skips while it is inactive.
 */
final class AccommodationInventoryLock
{
    /**
     * @var TransactionManagerInterface
     */
    private TransactionManagerInterface $transactions;
    /**
     * @var AccommodationRepositoryInterface
     */
    private AccommodationRepositoryInterface $accommodations;
    /**
     * @var AvailabilityRepositoryInterface
     */
    private AvailabilityRepositoryInterface $availability;
    /** Attempts while the room keeps moving to another type before its lock is held. */
    private const ATTEMPTS = 3;
    /**
     * Constructor.
     *
     * @param TransactionManagerInterface      $transactions   Transaction manager.
     * @param AccommodationRepositoryInterface $accommodations Accommodation repository.
     * @param AvailabilityRepositoryInterface  $availability   Inventory row locks.
     */
    public function __construct(TransactionManagerInterface $transactions, AccommodationRepositoryInterface $accommodations, AvailabilityRepositoryInterface $availability)
    {
        $this->transactions = $transactions;
        $this->accommodations = $accommodations;
        $this->availability = $availability;
    }
    /**
     * Begin a transaction that holds the inventory of the room's type and of other types.
     *
     * @param int   $property_id      Property scope.
     * @param int   $accommodation_id Room.
     * @param int[] $other_type_ids   Further accommodation types the change affects.
     * @return Accommodation The room as stored now; the caller commits or rolls back.
     *
     * @throws AccommodationException When the room is gone or keeps moving to another type; no transaction stays open.
     */
    public function begin_with_inventory(int $property_id, int $accommodation_id, array $other_type_ids = array()): Accommodation
    {
        for ($attempt = 0; $attempt < self::ATTEMPTS; $attempt++) {
            $type_ids = $other_type_ids;
            $type_ids[] = self::type_id($this->find($property_id, $accommodation_id, \false));
            $type_ids = \array_unique($type_ids);
            \sort($type_ids);
            $room = $this->begin_locked($property_id, $accommodation_id, $type_ids);
            if (\in_array(self::type_id($room), $type_ids, \true)) {
                return $room;
            }
            // The room moved to a type that is not locked, which can no longer be locked in order.
            $this->transactions->rollback();
        }
        throw new AccommodationException(\esc_html__('This accommodation is being changed by another user. Reload it and try again.', 'amelia-stay'), 'ameliastay_accommodation_changed', 409);
    }
    /**
     * Begin a transaction that holds only the room, for a change that keeps its type and status.
     *
     * @param int $property_id      Property scope.
     * @param int $accommodation_id Room.
     * @return Accommodation The room as stored now; the caller commits or rolls back.
     *
     * @throws Throwable When the room is gone or the lock fails; no transaction stays open.
     */
    public function begin_with_room(int $property_id, int $accommodation_id): Accommodation
    {
        return $this->begin_locked($property_id, $accommodation_id, array());
    }
    /**
     * Begin, lock the types and the room, and read the room; roll back on failure.
     *
     * @param int   $property_id      Property scope.
     * @param int   $accommodation_id Room.
     * @param int[] $type_ids         Accommodation types in ascending order.
     * @throws Throwable When the room is gone or a lock fails.
     */
    private function begin_locked(int $property_id, int $accommodation_id, array $type_ids): Accommodation
    {
        $this->transactions->begin();
        try {
            foreach ($type_ids as $type_id) {
                $this->availability->lock_accommodations_for_update($property_id, $type_id);
            }
            return $this->find($property_id, $accommodation_id, \true);
        } catch (Throwable $exception) {
            $this->transactions->rollback();
            throw $exception;
        }
    }
    /**
     * Read the room of the property.
     *
     * @param int  $property_id      Property scope.
     * @param int  $accommodation_id Room.
     * @param bool $for_update       Lock the room before it is read.
     * @throws AccommodationException When the property has no such room.
     */
    private function find(int $property_id, int $accommodation_id, bool $for_update): Accommodation
    {
        $room = $this->accommodations->find_by_id(new EntityId($accommodation_id), $for_update);
        if (null === $room || $room->property_id() !== $property_id) {
            throw new AccommodationException(\esc_html__('Accommodation not found.', 'amelia-stay'), 'ameliastay_accommodation_not_found', 404);
        }
        return $room;
    }
    /**
     * Accommodation type of a room.
     *
     * @param Accommodation $room Room.
     */
    private static function type_id(Accommodation $room): int
    {
        return (int) $room->to_array()['accommodation_type_id'];
    }
}
