<?php

/**
 * Block persistence.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Availability\Repository;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Availability\Entity\AvailabilityBlock;
/** Stored room and accommodation type blocks, scoped by property. */
interface AvailabilityBlockRepositoryInterface
{
    /**
     * Find one block of the property.
     *
     * @param int  $property_id Property scope.
     * @param int  $id Block id.
     * @param bool $for_update Lock the row inside the running transaction.
     */
    public function find(int $property_id, int $id, bool $for_update = \false): ?AvailabilityBlock;
    /**
     * Store a new block and return its id.
     *
     * @param AvailabilityBlock $block New block.
     */
    public function insert(AvailabilityBlock $block): int;
    /**
     * Save scope, dates, notes and change time of a stored block.
     *
     * @param AvailabilityBlock $block Stored block.
     */
    public function update(AvailabilityBlock $block): void;
    /**
     * Delete one block.
     *
     * @param int $property_id Property scope.
     * @param int $id Block id.
     */
    public function delete(int $property_id, int $id): void;
    /**
     * Number of blocks assigned to a room.
     *
     * @param int $property_id Property scope.
     * @param int $accommodation_id Room.
     */
    public function count_for_room(int $property_id, int $accommodation_id): int;
    /**
     * Turn the room's blocks into blocks of an accommodation type (no room).
     *
     * @param int $property_id Property scope.
     * @param int $accommodation_id Room.
     * @param int $accommodation_type_id Type the blocks belong to afterwards.
     * @return int Blocks moved.
     */
    public function move_room_blocks_to_type(int $property_id, int $accommodation_id, int $accommodation_type_id): int;
    /**
     * Give the room's blocks the accommodation type the room moves to; they stay on the room.
     *
     * @param int $property_id Property scope.
     * @param int $accommodation_id Room.
     * @param int $accommodation_type_id Type of the room afterwards.
     * @return int Blocks changed.
     */
    public function move_room_blocks_with_room(int $property_id, int $accommodation_id, int $accommodation_type_id): int;
    /**
     * Delete every block assigned to a room.
     *
     * @param int $property_id Property scope.
     * @param int $accommodation_id Room.
     * @return int Blocks deleted.
     */
    public function delete_room_blocks(int $property_id, int $accommodation_id): int;
}
