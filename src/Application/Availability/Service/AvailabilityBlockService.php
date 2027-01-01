<?php

/**
 * Create, change and delete room and accommodation type blocks.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Availability\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Accommodation\Repository\AccommodationRepositoryInterface;
use AmeliaStay\Domain\AccommodationType\Repository\AccommodationTypeRepositoryInterface;
use AmeliaStay\Application\Availability\DTO\AvailabilityBlockRequest;
use AmeliaStay\Domain\Availability\Entity\AvailabilityBlock;
use AmeliaStay\Domain\Availability\Port\ClockProviderInterface;
use AmeliaStay\Domain\Availability\Repository\AvailabilityBlockRepositoryInterface;
use AmeliaStay\Domain\Availability\Repository\AvailabilityRepositoryInterface;
use AmeliaStay\Domain\Calendar\ExternalBlockCapacityConflictDetector;
use AmeliaStay\Domain\Exception\AccommodationException;
use AmeliaStay\Domain\Shared\Port\LockManagerInterface;
use AmeliaStay\Domain\Shared\Port\TransactionManagerInterface;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
use Throwable;
/**
 * Every write runs in one transaction that first locks the active rooms of each affected
 * accommodation type (the lock bookings and room assignment take), after the calendar sync mutex
 * of those types was acquired, so a block change, a booking and a sync of the same type never
 * interleave. A preview performs the same change and rolls it back, so its conflicts are those
 * of the old block removed and the new one added.
 *
 * Conflicts are informational: a block is saved even when it overlaps bookings.
 */
final class AvailabilityBlockService
{
    /**
     * @var AvailabilityBlockRepositoryInterface
     */
    private AvailabilityBlockRepositoryInterface $blocks;
    /**
     * @var AccommodationTypeRepositoryInterface
     */
    private AccommodationTypeRepositoryInterface $types;
    /**
     * @var AccommodationRepositoryInterface
     */
    private AccommodationRepositoryInterface $rooms;
    /**
     * @var AvailabilityRepositoryInterface
     */
    private AvailabilityRepositoryInterface $availability;
    /**
     * @var TransactionManagerInterface
     */
    private TransactionManagerInterface $transactions;
    /**
     * @var LockManagerInterface
     */
    private LockManagerInterface $locks;
    /**
     * @var ExternalBlockCapacityConflictDetector
     */
    private ExternalBlockCapacityConflictDetector $conflicts;
    /**
     * @var ClockProviderInterface
     */
    private ClockProviderInterface $clock;
    /** Seconds the sync mutex is held at most. */
    private const SYNC_LOCK_TTL = 60;
    /**
     * Constructor.
     *
     * @param AvailabilityBlockRepositoryInterface  $blocks Block persistence.
     * @param AccommodationTypeRepositoryInterface  $types Accommodation types.
     * @param AccommodationRepositoryInterface      $rooms Rooms.
     * @param AvailabilityRepositoryInterface       $availability Inventory row locks.
     * @param TransactionManagerInterface           $transactions Transaction boundary.
     * @param LockManagerInterface                  $locks Calendar sync mutex.
     * @param ExternalBlockCapacityConflictDetector $conflicts Capacity conflicts.
     * @param ClockProviderInterface                $clock Current time.
     */
    public function __construct(AvailabilityBlockRepositoryInterface $blocks, AccommodationTypeRepositoryInterface $types, AccommodationRepositoryInterface $rooms, AvailabilityRepositoryInterface $availability, TransactionManagerInterface $transactions, LockManagerInterface $locks, ExternalBlockCapacityConflictDetector $conflicts, ClockProviderInterface $clock)
    {
        $this->blocks = $blocks;
        $this->types = $types;
        $this->rooms = $rooms;
        $this->availability = $availability;
        $this->transactions = $transactions;
        $this->locks = $locks;
        $this->conflicts = $conflicts;
        $this->clock = $clock;
    }
    /**
     * Find one block.
     *
     * @param int $property_id Property scope.
     * @param int $id Block id.
     * @throws AccommodationException When the block does not exist.
     */
    public function get(int $property_id, int $id): AvailabilityBlock
    {
        $block = $this->blocks->find($property_id, $id);
        if (null === $block) {
            throw self::not_found();
        }
        return $block;
    }
    /**
     * Save a new block.
     *
     * @param int                 $property_id Property scope.
     * @param array<string,mixed> $target accommodation_type_id, accommodation_id, start_date, end_date, notes.
     * @param int                 $actor_user_id Creating user.
     * @return array{block:AvailabilityBlock,conflicts:array{type_nights:list<array<string,mixed>>,room_nights:list<array<string,mixed>>}}
     * @throws Throwable When validation or persistence fails.
     */
    public function create(int $property_id, array $target, int $actor_user_id): array
    {
        $block = $this->new_block($property_id, $target, $actor_user_id);
        return $this->write($property_id, null, $block, \false);
    }
    /**
     * Change scope, dates or notes of a block.
     *
     * @param int                 $property_id Property scope.
     * @param int                 $id Block id.
     * @param array<string,mixed> $target accommodation_type_id, accommodation_id, start_date, end_date, notes.
     * @param string|null         $expected_version Version the change was based on.
     * @return array{block:AvailabilityBlock,conflicts:array{type_nights:list<array<string,mixed>>,room_nights:list<array<string,mixed>>}}
     * @throws Throwable When validation or persistence fails.
     */
    public function update(int $property_id, int $id, array $target, ?string $expected_version): array
    {
        $current = $this->get($property_id, $id);
        $changed = $this->get($property_id, $id);
        $this->apply($changed, $target);
        return $this->write($property_id, $current, $changed, \false, $expected_version);
    }
    /**
     * Conflicts a new or changed block would cause; nothing is saved.
     *
     * @param int                 $property_id Property scope.
     * @param int|null            $id Block being changed, or null for a new one.
     * @param array<string,mixed> $target accommodation_type_id, accommodation_id, start_date, end_date, notes.
     * @return array{block:AvailabilityBlock,conflicts:array{type_nights:list<array<string,mixed>>,room_nights:list<array<string,mixed>>}}
     * @throws Throwable When validation or persistence fails.
     */
    public function preview(int $property_id, ?int $id, array $target): array
    {
        if (null === $id) {
            return $this->write($property_id, null, $this->new_block($property_id, $target, 0), \true);
        }
        $current = $this->get($property_id, $id);
        $changed = $this->get($property_id, $id);
        $this->apply($changed, $target);
        return $this->write($property_id, $current, $changed, \true);
    }
    /**
     * Delete a block.
     *
     * @param int         $property_id Property scope.
     * @param int         $id Block id.
     * @param string|null $expected_version Version of the block the user saw.
     * @throws Throwable When the block is missing or changed, or the delete fails.
     */
    public function delete(int $property_id, int $id, ?string $expected_version = null): void
    {
        $current = $this->get($property_id, $id);
        $types = array($current->placement()->accommodation_type_id);
        $this->locked($property_id, $types, function () use ($property_id, $id, $current, $expected_version): void {
            $this->assert_current($property_id, $current, $expected_version);
            $this->blocks->delete($property_id, $id);
        });
    }
    /**
     * Build a staff block from request fields.
     *
     * @param int                 $property_id Property scope.
     * @param array<string,mixed> $target Requested fields.
     * @param int                 $actor_user_id Creating user.
     * @throws AccommodationException When a field is invalid.
     */
    private function new_block(int $property_id, array $target, int $actor_user_id): AvailabilityBlock
    {
        $request = new AvailabilityBlockRequest($target);
        return AvailabilityBlock::create($property_id, $request->placement(), $request->notes(), $actor_user_id);
    }
    /**
     * Apply request fields to a stored block; omitted fields keep their value.
     *
     * @param AvailabilityBlock   $block Block to change.
     * @param array<string,mixed> $target Requested fields.
     * @throws AccommodationException When a field is invalid.
     */
    private function apply(AvailabilityBlock $block, array $target): void
    {
        $request = new AvailabilityBlockRequest($target);
        $block->revise($request->placement($block), $request->notes($block));
    }
    /**
     * Save (or try and roll back) a block under the inventory locks and read its conflicts.
     *
     * @param int                    $property_id Property scope.
     * @param AvailabilityBlock|null $current Stored state before the change.
     * @param AvailabilityBlock      $changed State to save.
     * @param bool                   $dry_run Roll back instead of committing.
     * @param string|null            $expected_version Version the change was based on.
     * @return array{block:AvailabilityBlock,conflicts:array{type_nights:list<array<string,mixed>>,room_nights:list<array<string,mixed>>}}
     * @throws Throwable When validation or persistence fails.
     */
    private function write(int $property_id, ?AvailabilityBlock $current, AvailabilityBlock $changed, bool $dry_run, ?string $expected_version = null): array
    {
        $types = array($changed->placement()->accommodation_type_id);
        if (null !== $current) {
            $types[] = $current->placement()->accommodation_type_id;
        }
        return $this->locked($property_id, $types, function () use ($property_id, $current, $changed, $expected_version): array {
            if (null !== $current) {
                $this->assert_current($property_id, $current, $expected_version);
            }
            // Read after the locks: a room that is being deleted, deactivated or moved takes them too.
            $this->assert_scope($property_id, $changed);
            $changed->touch($this->clock->now());
            $block = $changed;
            if (null === $current) {
                $block = AvailabilityBlock::from_row(self::row($changed, $this->blocks->insert($changed)));
            } else {
                $this->blocks->update($changed);
            }
            return array('block' => $block, 'conflicts' => $this->conflicts_of($property_id, $block));
        }, $dry_run);
    }
    /**
     * Lock the stored block and require it to be the one the change is based on: the locked types and
     * the omitted fields come from the state read before the locks.
     *
     * @param int               $property_id Property scope.
     * @param AvailabilityBlock $current State read before the locks.
     * @param string|null       $expected_version Version of the block the user saw.
     * @throws AccommodationException When the block is gone or changed meanwhile.
     */
    private function assert_current(int $property_id, AvailabilityBlock $current, ?string $expected_version): void
    {
        $stored = $this->blocks->find($property_id, (int) $current->id, \true);
        if (null === $stored) {
            throw self::not_found();
        }
        $version = $stored->version();
        if ($version !== $current->version() || null !== $expected_version && $version !== $expected_version) {
            throw self::stale();
        }
    }
    /**
     * Run work inside the sync mutex and one transaction with the inventory row locks.
     *
     * @template T
     * @param int           $property_id Property scope.
     * @param int[]         $type_ids Affected accommodation types.
     * @param callable(): T $work Work to run.
     * @param bool          $dry_run Roll back instead of committing.
     * @return T
     * @throws AccommodationException When a calendar sync holds the dates.
     * @throws Throwable When locking or the work fails.
     */
    private function locked(int $property_id, array $type_ids, callable $work, bool $dry_run = \false)
    {
        $type_ids = \array_values(\array_unique($type_ids));
        \sort($type_ids);
        $held = array();
        try {
            foreach ($type_ids as $type_id) {
                $key = LockManagerInterface::CALENDAR_SYNC_PREFIX . $type_id;
                if (!$this->locks->acquire($key, self::SYNC_LOCK_TTL)) {
                    throw new AccommodationException(\esc_html__('These dates are being updated. Try again in a minute.', 'amelia-stay'), 'ameliastay_block_sync_running', 409);
                }
                $held[] = $key;
            }
            $this->transactions->begin();
            try {
                foreach ($type_ids as $type_id) {
                    $this->availability->lock_accommodations_for_update($property_id, $type_id);
                }
                $result = $work();
                $dry_run ? $this->transactions->rollback() : $this->transactions->commit();
            } catch (Throwable $exception) {
                $this->transactions->rollback();
                throw $exception;
            }
        } finally {
            foreach ($held as $key) {
                $this->locks->release($key);
            }
        }
        return $result;
    }
    /**
     * Over-capacity nights of the block's type and, for a room block, of its room.
     *
     * @param int               $property_id Property scope.
     * @param AvailabilityBlock $block Saved block.
     * @return array{type_nights:list<array<string,mixed>>,room_nights:list<array<string,mixed>>}
     */
    private function conflicts_of(int $property_id, AvailabilityBlock $block): array
    {
        $place = $block->placement();
        $type_nights = array();
        foreach ($this->conflicts->over_capacity_ranges($property_id, $place->accommodation_type_id, $place->check_in, $place->check_out) as $range) {
            $type_nights[] = array('accommodation_type_id' => $place->accommodation_type_id, 'from' => $range['from'], 'to' => $range['to']);
        }
        $room_nights = array();
        if (null !== $place->accommodation_id) {
            foreach ($this->conflicts->room_over_occupancy($property_id, $place->accommodation_type_id, $place->accommodation_id, $place->check_in, $place->check_out) as $night) {
                $room_nights[] = array('accommodation_id' => $place->accommodation_id, 'date' => $night['date'], 'excess_units' => $night['excess_units']);
            }
        }
        return array('type_nights' => $type_nights, 'room_nights' => $room_nights);
    }
    /**
     * Require the type (and room) to exist in the property; a room must be active and of the type.
     *
     * @param int               $property_id Property scope.
     * @param AvailabilityBlock $block Block to save.
     * @throws AccommodationException When the scope is invalid.
     */
    private function assert_scope(int $property_id, AvailabilityBlock $block): void
    {
        $place = $block->placement();
        if (null === $this->types->find_by_id(new EntityId($property_id), new EntityId($place->accommodation_type_id))) {
            throw new AccommodationException(\esc_html__('Accommodation type not found for this property.', 'amelia-stay'), 'ameliastay_block_invalid_field', 422, array('field' => 'accommodation_type_id'));
        }
        $room_id = $place->accommodation_id;
        if (null === $room_id) {
            return;
        }
        $room = $this->rooms->find_by_id(new EntityId($room_id));
        $row = null !== $room ? $room->to_array() : array();
        if ((int) ($row['property_id'] ?? 0) !== $property_id || (int) ($row['accommodation_type_id'] ?? 0) !== $place->accommodation_type_id || 'active' !== ($row['status'] ?? '')) {
            throw new AccommodationException(\esc_html__('Choose an active accommodation of this type.', 'amelia-stay'), 'ameliastay_block_invalid_field', 422, array('field' => 'accommodation_id'));
        }
    }
    /**
     * Row of a newly inserted block.
     *
     * @param AvailabilityBlock $block Inserted block.
     * @param int               $id New id.
     * @return array<string,mixed>
     */
    private static function row(AvailabilityBlock $block, int $id): array
    {
        return array('id' => $id, 'property_id' => $block->property_id, 'accommodation_type_id' => $block->placement()->accommodation_type_id, 'accommodation_id' => $block->placement()->accommodation_id, 'external_check_in' => $block->placement()->check_in->format('Y-m-d'), 'external_check_out' => $block->placement()->check_out->format('Y-m-d'), 'notes' => $block->notes(), 'source' => $block->source, 'created_by' => $block->created_by, 'updated_at' => $block->updated_at());
    }
    /** The block is no longer the one the change is based on. */
    private static function stale(): AccommodationException
    {
        return new AccommodationException(\esc_html__('This block changed after you opened it. Review the latest calendar state.', 'amelia-stay'), 'ameliastay_block_stale', 409);
    }
    /** Block not found in the property. */
    private static function not_found(): AccommodationException
    {
        return new AccommodationException(\esc_html__('Block not found.', 'amelia-stay'), 'ameliastay_block_not_found', 404);
    }
}
