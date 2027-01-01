<?php

/**
 * Accommodation deletion workflow.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Accommodation\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Availability\Port\ExternalCalendarConnectionsInterface;
use AmeliaStay\Domain\Availability\Repository\AvailabilityBlockRepositoryInterface;
use AmeliaStay\Application\Booking\Service\BookingAssignmentExecutor;
use AmeliaStay\Domain\Accommodation\Entity\Accommodation;
use AmeliaStay\Domain\Accommodation\Repository\AccommodationRepositoryInterface;
use AmeliaStay\Domain\Booking\Entity\Booking;
use AmeliaStay\Domain\Booking\ValueObject\ActorType;
use AmeliaStay\Domain\Booking\ValueObject\BookingStatus;
use AmeliaStay\Domain\Exception\AccommodationException;
use AmeliaStay\Domain\Exception\BookingException;
use AmeliaStay\Domain\Shared\Port\TransactionManagerInterface;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
use Throwable;
/**
 * Deletes an accommodation and moves its upcoming bookings to Unassigned. A room with blocks is
 * deleted only when the caller says what happens to them: `move` turns them into blocks of the
 * room's accommodation type, `delete` removes them. Without a choice the deletion is refused
 * with the number of blocks.
 */
final class AccommodationDeletionService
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
     * @var AccommodationBookingImpactService
     */
    private \AmeliaStay\Application\Accommodation\Service\AccommodationBookingImpactService $impact;
    /**
     * @var BookingAssignmentExecutor
     */
    private BookingAssignmentExecutor $assignments;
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
    /** Keep the room's blocks as blocks of its accommodation type. */
    public const BLOCKS_MOVE = 'move';
    /** Delete the room's blocks with the room. */
    public const BLOCKS_DELETE = 'delete';
    /**
     * Constructor.
     *
     * @param TransactionManagerInterface          $transactions   Transaction manager.
     * @param AccommodationRepositoryInterface     $accommodations Accommodation repository.
     * @param AccommodationBookingImpactService    $impact         Assigned booking lookup.
     * @param BookingAssignmentExecutor            $assignments    Room assignment executor.
     * @param ExternalCalendarConnectionsInterface $ical_guard Fixed connection cleanup or guard.
     * @param AvailabilityBlockRepositoryInterface $blocks Room and type blocks.
     * @param AccommodationInventoryLock           $inventory Room and type locks.
     */
    public function __construct(TransactionManagerInterface $transactions, AccommodationRepositoryInterface $accommodations, \AmeliaStay\Application\Accommodation\Service\AccommodationBookingImpactService $impact, BookingAssignmentExecutor $assignments, ExternalCalendarConnectionsInterface $ical_guard, AvailabilityBlockRepositoryInterface $blocks, \AmeliaStay\Application\Accommodation\Service\AccommodationInventoryLock $inventory)
    {
        $this->transactions = $transactions;
        $this->accommodations = $accommodations;
        $this->impact = $impact;
        $this->assignments = $assignments;
        $this->ical_guard = $ical_guard;
        $this->blocks = $blocks;
        $this->inventory = $inventory;
    }
    /**
     * Soft-delete the accommodation after unassigning its upcoming bookings.
     *
     * @param int         $property_id      Property scope.
     * @param int         $accommodation_id Accommodation id.
     * @param int         $actor_user_id    Acting admin user id.
     * @param string|null $blocks_action    `move` or `delete` for the room's blocks.
     *
     * @return int Number of bookings moved to Unassigned.
     *
     * @throws AccommodationException When a guest is in-house, blocks need a choice or the deletion fails.
     * @throws BookingException When a booking cannot be unassigned.
     */
    public function delete(int $property_id, int $accommodation_id, int $actor_user_id, ?string $blocks_action = null): int
    {
        $room = $this->begin($property_id, $accommodation_id);
        try {
            $this->ical_guard->before_room_delete($property_id, $accommodation_id);
            $this->resolve_blocks($property_id, $accommodation_id, (int) $room->to_array()['accommodation_type_id'], $blocks_action);
            $bookings = $this->impact->upcoming_bookings($property_id, $accommodation_id);
            $this->assert_no_in_house_guest($bookings);
            foreach ($bookings as $booking) {
                $this->assignments->execute($property_id, (int) $booking->id, null, ActorType::admin(), $actor_user_id > 0 ? $actor_user_id : null);
            }
            $this->accommodations->soft_delete(new EntityId($property_id), new EntityId($accommodation_id));
            $this->transactions->commit();
        } catch (AccommodationException|BookingException $exception) {
            $this->transactions->rollback();
            throw $exception;
        } catch (Throwable $cause) {
            $this->transactions->rollback();
            $failure = self::failure($cause);
            throw $failure;
        }
        return \count($bookings);
    }
    /**
     * Begin with the inventory of the room's type locked, before its blocks and bookings are read,
     * so none of them is added to the room, or missed, while it is being deleted.
     *
     * @param int $property_id      Property scope.
     * @param int $accommodation_id Room.
     *
     * @throws AccommodationException When the room is gone, is being changed or cannot be locked.
     */
    private function begin(int $property_id, int $accommodation_id): Accommodation
    {
        try {
            return $this->inventory->begin_with_inventory($property_id, $accommodation_id);
        } catch (AccommodationException $exception) {
            throw $exception;
        } catch (Throwable $cause) {
            $failure = self::failure($cause);
            throw $failure;
        }
    }
    /**
     * Failure that is not the caller's to resolve.
     *
     * @param Throwable $cause Original failure.
     */
    private static function failure(Throwable $cause): AccommodationException
    {
        return AccommodationException::for_deletion_failure(\esc_html__('Could not delete accommodation.', 'amelia-stay'), $cause);
    }
    /**
     * Move or delete the room's blocks, or refuse when the caller has not chosen.
     *
     * @param int         $property_id      Property scope.
     * @param int         $accommodation_id Room.
     * @param int         $type_id          Accommodation type of the room.
     * @param string|null $blocks_action    `move`, `delete` or null.
     *
     * @throws AccommodationException When the room has blocks and no valid choice was made.
     */
    private function resolve_blocks(int $property_id, int $accommodation_id, int $type_id, ?string $blocks_action): void
    {
        $count = $this->blocks->count_for_room($property_id, $accommodation_id);
        if (0 === $count) {
            return;
        }
        if (self::BLOCKS_DELETE === $blocks_action) {
            $this->blocks->delete_room_blocks($property_id, $accommodation_id);
            return;
        }
        if (self::BLOCKS_MOVE === $blocks_action) {
            $this->blocks->move_room_blocks_to_type($property_id, $accommodation_id, $type_id);
            return;
        }
        $exception = new AccommodationException(\esc_html__('This accommodation has blocked dates. Choose whether to keep them for its accommodation type or delete them.', 'amelia-stay'), 'ameliastay_accommodation_has_blocks', 409, array('block_count' => $count));
        throw $exception;
    }
    /**
     * Refuse to delete a room that a guest currently occupies.
     *
     * @param Booking[] $bookings Assigned in-house and upcoming bookings.
     *
     * @throws AccommodationException When a booking is checked in.
     */
    private function assert_no_in_house_guest(array $bookings): void
    {
        foreach ($bookings as $booking) {
            if (BookingStatus::CheckedIn() === $booking->status) {
                throw new AccommodationException(\esc_html(\__('This accommodation has a checked-in guest. Move the stay to another accommodation before deleting it.', 'amelia-stay')), 'ameliastay_accommodation_in_house', 409);
            }
        }
    }
}
