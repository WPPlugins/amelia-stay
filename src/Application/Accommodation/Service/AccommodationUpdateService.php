<?php

/**
 * Accommodation update workflow.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Accommodation\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Accommodation\Entity\Accommodation;
use AmeliaStay\Domain\Accommodation\Repository\AccommodationRepositoryInterface;
use AmeliaStay\Domain\Availability\Port\ExternalCalendarConnectionsInterface;
use AmeliaStay\Domain\Availability\Repository\AvailabilityBlockRepositoryInterface;
use AmeliaStay\Domain\Shared\Port\TransactionManagerInterface;
use Throwable;
/**
 * Applies a change to the room as stored when its lock is held, so fields the change does not name
 * keep what another request saved meanwhile. Deactivating a room or moving it to another type first
 * runs the fixed-connection hook, in the same transaction. A room's blocks stay with the room: they
 * follow it to another type, and while it is inactive they take nothing from its type, which has
 * already lost the room itself. Blocks are never deleted here.
 */
final class AccommodationUpdateService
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
     * @var ExternalCalendarConnectionsInterface
     */
    private ExternalCalendarConnectionsInterface $ical_guard;
    /**
     * @var AvailabilityBlockRepositoryInterface
     */
    private AvailabilityBlockRepositoryInterface $blocks;
    /**
     * @var AccommodationInventoryLock
     */
    private \AmeliaStay\Application\Accommodation\Service\AccommodationInventoryLock $inventory;
    /**
     * Constructor.
     *
     * @param TransactionManagerInterface          $transactions   Transaction manager.
     * @param AccommodationRepositoryInterface     $accommodations Accommodation repository.
     * @param ExternalCalendarConnectionsInterface $ical_guard     Fixed connection hook.
     * @param AvailabilityBlockRepositoryInterface $blocks         Room blocks.
     * @param AccommodationInventoryLock           $inventory      Room and type locks.
     */
    public function __construct(TransactionManagerInterface $transactions, AccommodationRepositoryInterface $accommodations, ExternalCalendarConnectionsInterface $ical_guard, AvailabilityBlockRepositoryInterface $blocks, \AmeliaStay\Application\Accommodation\Service\AccommodationInventoryLock $inventory)
    {
        $this->transactions = $transactions;
        $this->accommodations = $accommodations;
        $this->ical_guard = $ical_guard;
        $this->blocks = $blocks;
        $this->inventory = $inventory;
    }
    /**
     * Apply and save validated changes.
     *
     * @param int                 $property_id      Property scope.
     * @param int                 $accommodation_id Room.
     * @param array<string,mixed> $changes          Validated fields to change; other fields keep their value.
     * @return Accommodation The saved room.
     *
     * @throws Throwable When a lock, the hook, the update or the save fails; nothing is changed.
     */
    public function update(int $property_id, int $accommodation_id, array $changes): Accommodation
    {
        $room = $this->begin($property_id, $accommodation_id, $changes);
        try {
            $this->release_from_type($room, $changes);
            if (array() !== $changes) {
                $room->apply_update($changes);
                $this->accommodations->save($room);
            }
            $this->transactions->commit();
        } catch (Throwable $exception) {
            $this->transactions->rollback();
            throw $exception;
        }
        return $room;
    }
    /**
     * Begin with the locks the change needs: a type or status change adds a room to or takes one
     * from an inventory; any other change needs the room only and does not wait for bookings.
     *
     * @param int                 $property_id      Property scope.
     * @param int                 $accommodation_id Room.
     * @param array<string,mixed> $changes          Validated fields to change.
     * @throws Throwable When the room is gone or a lock fails.
     */
    private function begin(int $property_id, int $accommodation_id, array $changes): Accommodation
    {
        if (!isset($changes['accommodation_type_id']) && !isset($changes['status'])) {
            return $this->inventory->begin_with_room($property_id, $accommodation_id);
        }
        return $this->inventory->begin_with_inventory($property_id, $accommodation_id, isset($changes['accommodation_type_id']) ? array((int) $changes['accommodation_type_id']) : array());
    }
    /**
     * Run the connection hook and move the room's blocks when the room leaves its type. Other edits
     * of a room that is inactive already do not count as deactivating it: it may keep its calendar
     * connection, which must not block a rename.
     *
     * @param Accommodation       $room    Room as stored now.
     * @param array<string,mixed> $changes Validated fields to change.
     */
    private function release_from_type(Accommodation $room, array $changes): void
    {
        $current = $room->to_array();
        $type_id = (int) ($changes['accommodation_type_id'] ?? $current['accommodation_type_id']);
        $moves = $type_id !== (int) $current['accommodation_type_id'];
        $deactivates = 'inactive' !== (string) $current['status'] && 'inactive' === ($changes['status'] ?? '');
        if (!$moves && !$deactivates) {
            return;
        }
        $this->ical_guard->before_room_change($room->property_id(), (int) $room->id(), $type_id);
        if ($moves) {
            $this->blocks->move_room_blocks_with_room($room->property_id(), (int) $room->id(), $type_id);
        }
    }
}
