<?php

/**
 * Dates on which a room or an accommodation type is closed.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Availability\Entity;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Availability\ValueObject\BlockPlacement;
use AmeliaStay\Domain\Exception\AccommodationException;
use DateTimeImmutable;
use DateTimeZone;
/**
 * A block closes `[check_in, check_out)` (hotel nights, exclusive end). With a room it occupies
 * that room and one unit of its accommodation type; without a room it takes one unit of the type
 * (pooled). It is never a booking. `source` records how it was created: by staff (`manual`) or
 * from a calendar import (`ical`); both kinds are edited and deleted the same way.
 */
final class AvailabilityBlock
{
    /**
     * @var int|null
     * @readonly
     */
    public ?int $id;
    /**
     * @var int
     * @readonly
     */
    public int $property_id;
    /**
     * @var BlockPlacement
     */
    private BlockPlacement $placement;
    /**
     * @var string|null
     */
    private ?string $notes;
    /**
     * @var string
     * @readonly
     */
    public string $source;
    /**
     * @var int
     * @readonly
     */
    public int $created_by;
    /**
     * @var string|null
     */
    private ?string $updated_at;
    /** Longest note, in characters. */
    public const MAX_NOTES = 1000;
    /**
     * Constructor.
     *
     * @param int|null       $id Block id; null until stored.
     * @param int            $property_id Property scope.
     * @param BlockPlacement $placement Type, room and closed nights.
     * @param string|null    $notes Staff notes.
     * @param string         $source `manual` or `ical`.
     * @param int            $created_by Creating user, 0 when unknown.
     * @param string|null    $updated_at Last staff change (UTC), when known.
     */
    private function __construct(?int $id, int $property_id, BlockPlacement $placement, ?string $notes, string $source, int $created_by, ?string $updated_at)
    {
        $this->id = $id;
        $this->property_id = $property_id;
        $this->placement = $placement;
        $this->notes = $notes;
        $this->source = $source;
        $this->created_by = $created_by;
        $this->updated_at = $updated_at;
    }
    /**
     * A new block created by staff.
     *
     * @param int            $property_id Property scope.
     * @param BlockPlacement $placement Type, room and closed nights.
     * @param string|null    $notes Staff notes.
     * @param int            $created_by Creating user.
     * @throws AccommodationException When the notes are invalid.
     */
    public static function create(int $property_id, BlockPlacement $placement, ?string $notes, int $created_by): self
    {
        $block = new self(null, $property_id, $placement, null, 'manual', \max(0, $created_by), null);
        $block->revise($placement, $notes);
        return $block;
    }
    /**
     * Rebuild a stored block.
     *
     * @param array<string,mixed> $row Stored row.
     */
    public static function from_row(array $row): self
    {
        return new self((int) $row['id'], (int) $row['property_id'], BlockPlacement::stored((int) $row['accommodation_type_id'], isset($row['accommodation_id']) ? (int) $row['accommodation_id'] : null, new DateTimeImmutable(\substr((string) $row['external_check_in'], 0, 10), new DateTimeZone('UTC')), new DateTimeImmutable(\substr((string) $row['external_check_out'], 0, 10), new DateTimeZone('UTC'))), isset($row['notes']) && '' !== (string) $row['notes'] ? (string) $row['notes'] : null, 'manual' === ($row['source'] ?? '') ? 'manual' : 'ical', (int) ($row['created_by'] ?? 0), isset($row['updated_at']) && '' !== (string) $row['updated_at'] ? (string) $row['updated_at'] : null);
    }
    /**
     * Change scope, dates and notes.
     *
     * @param BlockPlacement $placement Type, room and closed nights.
     * @param string|null    $notes Staff notes.
     * @throws AccommodationException When the notes are too long.
     */
    public function revise(BlockPlacement $placement, ?string $notes): void
    {
        $notes = null === $notes ? null : \trim($notes);
        if (null !== $notes && \mb_strlen($notes) > self::MAX_NOTES) {
            throw new AccommodationException('Notes are too long.', 'ameliastay_block_invalid_field', 422, array('field' => 'notes'));
        }
        $this->placement = $placement;
        $this->notes = '' === $notes ? null : $notes;
    }
    /**
     * Record the time of a staff change.
     *
     * @param DateTimeImmutable $now Current UTC time.
     */
    public function touch(DateTimeImmutable $now): void
    {
        $this->updated_at = $now->format('Y-m-d H:i:s');
    }
    /** Type, room and closed nights. */
    public function placement(): BlockPlacement
    {
        return $this->placement;
    }
    /** Staff notes. */
    public function notes(): ?string
    {
        return $this->notes;
    }
    /** Last staff change (UTC), when known. */
    public function updated_at(): ?string
    {
        return $this->updated_at;
    }
    /**
     * Opaque token of the editable state, compared before a change is saved so a change made
     * meanwhile (by staff or by a calendar sync) is not overwritten.
     */
    public function version(): string
    {
        $place = $this->placement;
        return \substr(\hash('sha256', \implode('|', array((string) $this->id, (string) $place->accommodation_type_id, (string) $place->accommodation_id, $place->check_in->format('Y-m-d'), $place->check_out->format('Y-m-d'), (string) $this->notes, (string) $this->updated_at))), 0, 16);
    }
    /**
     * Public shape.
     *
     * @return array{id:int|null,property_id:int,accommodation_type_id:int,accommodation_id:int|null,start_date:string,end_date:string,notes:string|null,source:string,created_by:int,updated_at:string|null,version:string}
     */
    public function to_array(): array
    {
        return array('id' => $this->id, 'property_id' => $this->property_id, 'accommodation_type_id' => $this->placement->accommodation_type_id, 'accommodation_id' => $this->placement->accommodation_id, 'start_date' => $this->placement->check_in->format('Y-m-d'), 'end_date' => $this->placement->check_out->format('Y-m-d'), 'notes' => $this->notes, 'source' => $this->source, 'created_by' => $this->created_by, 'updated_at' => $this->updated_at, 'version' => $this->version());
    }
}
