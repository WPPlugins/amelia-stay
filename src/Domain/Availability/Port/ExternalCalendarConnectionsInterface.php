<?php

/**
 * Core external connection read port.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Availability\Port;

defined( 'ABSPATH' ) || exit;

/** The hooks type and room lifecycle changes run through. */
interface ExternalCalendarConnectionsInterface
{
    /**
     * Run inside the type deletion transaction, right before the soft-delete.
     *
     * @param int $property_id Property scope.
     * @param int $type_id Accommodation type.
     */
    public function before_type_delete(int $property_id, int $type_id): void;
    /**
     * Run inside the transaction that deletes a room, before anything else is written. Touches
     * calendar connections (and the link of their blocks to them) only: the room's blocks
     * themselves are moved or deleted by the room workflow.
     *
     * @param int $property_id Property scope.
     * @param int $accommodation_id Physical room.
     */
    public function before_room_delete(int $property_id, int $accommodation_id): void;
    /**
     * Run inside the transaction that deactivates a room or moves it to another type, before
     * anything else is written. The room's connections either refuse the change or stay with the
     * room and belong to its type afterwards.
     *
     * @param int $property_id Property scope.
     * @param int $accommodation_id Physical room.
     * @param int $accommodation_type_id Type of the room after the change.
     */
    public function before_room_change(int $property_id, int $accommodation_id, int $accommodation_type_id): void;
}
