<?php

/**
 * Accommodation aggregate root.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Accommodation\Entity;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\AccommodationException;
use AmeliaStay\Domain\Accommodation\Event\AccommodationCreated;
use AmeliaStay\Domain\Accommodation\Service\AccommodationValidation;
use AmeliaStay\Domain\Accommodation\ValueObject\HousekeepingStatus;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
use AmeliaStay\Domain\Shared\ValueObject\LifecycleStatus;
use AmeliaStay\Domain\Shared\ValueObject\UtcTimestamps;
/**
 * Aggregate root for individual accommodation inventory units.
 */
final class Accommodation
{
    /**
     * Primary key when persisted.
     *
     * @var EntityId|null
     */
    private ?EntityId $id;
    /**
     * Owning property.
     *
     * @var EntityId
     */
    private EntityId $property_id;
    /**
     * Accommodation type reference.
     *
     * @var EntityId
     */
    private EntityId $accommodation_type_id;
    /**
     * Display accommodation number.
     *
     * @var string
     */
    private string $accommodation_number;
    /**
     * Floor label or null.
     *
     * @var string|null
     */
    private ?string $floor;
    /**
     * Housekeeping status.
     *
     * @var HousekeepingStatus
     */
    private HousekeepingStatus $housekeeping_status;
    /**
     * Staff notes.
     *
     * @var string|null
     */
    private ?string $notes;
    /**
     * Sort order within accommodation type.
     *
     * @var int
     */
    private int $sort_order;
    /**
     * Lifecycle status.
     *
     * @var LifecycleStatus
     */
    private LifecycleStatus $status;
    /**
     * Created/updated UTC timestamps.
     *
     * @var UtcTimestamps
     */
    private UtcTimestamps $timestamps;
    /**
     * Denormalized accommodation type name from joins (not persisted).
     *
     * @var string|null
     */
    private ?string $accommodation_type_name;
    /**
     * Buffered domain events.
     *
     * @var list<object>
     */
    private array $domain_events = array();
    /**
     * Named constructor for new accommodations.
     *
     * @param array<string, mixed> $data Input payload.
     *
     * @return self
     *
     * @throws AccommodationException When validation fails.
     */
    public static function create(array $data): self
    {
        $property_id_int = AccommodationValidation::assert_property_id($data['property_id'] ?? 0);
        $accommodation_type_id = AccommodationValidation::assert_accommodation_type_id($data['accommodation_type_id'] ?? 0);
        $accommodation_number = AccommodationValidation::assert_accommodation_number((string) ($data['accommodation_number'] ?? ''));
        $floor = AccommodationValidation::normalize_floor($data['floor'] ?? null);
        $notes = AccommodationValidation::normalize_notes($data['notes'] ?? null);
        $sort_order = isset($data['sort_order']) ? AccommodationValidation::assert_sort_order((int) $data['sort_order']) : 0;
        $hk_raw = isset($data['housekeeping_status']) ? (string) $data['housekeeping_status'] : HousekeepingStatus::Clean()->value;
        $housekeeping = HousekeepingStatus::from_string($hk_raw);
        $status = isset($data['status']) ? AccommodationValidation::assert_status((string) $data['status']) : LifecycleStatus::Active();
        if (LifecycleStatus::Deleted() === $status) {
            throw new AccommodationException('Cannot create an accommodation with deleted status.', 'ameliastay_accommodation_invalid_field', 422, array('field' => 'status'));
        }
        $self = new self();
        $self->id = null;
        $self->property_id = new EntityId($property_id_int);
        $self->accommodation_type_id = new EntityId($accommodation_type_id);
        $self->accommodation_number = $accommodation_number;
        $self->floor = $floor;
        $self->housekeeping_status = $housekeeping;
        $self->notes = $notes;
        $self->sort_order = $sort_order;
        $self->status = $status;
        $self->timestamps = new UtcTimestamps();
        $self->accommodation_type_name = null;
        $self->domain_events[] = new AccommodationCreated($property_id_int, $accommodation_number);
        return $self;
    }
    /**
     * Hydrate from a database row.
     *
     * @param array<string, mixed>|\stdClass $row Database row.
     *
     * @return self
     *
     * @throws AccommodationException When id is missing or invalid.
     */
    public static function reconstitute($row): self
    {
        $row = (array) $row;
        $id_value = isset($row['id']) ? (int) $row['id'] : 0;
        if ($id_value < 1) {
            throw new AccommodationException('Cannot reconstitute accommodation without a valid id.', 'ameliastay_accommodation_invalid_field', 422, array('field' => 'id'));
        }
        $property_id = AccommodationValidation::assert_property_id($row['property_id'] ?? 0);
        $accommodation_type = AccommodationValidation::assert_accommodation_type_id($row['accommodation_type_id'] ?? 0);
        $accommodation_number = AccommodationValidation::assert_accommodation_number((string) ($row['accommodation_number'] ?? ''));
        $floor = AccommodationValidation::normalize_floor($row['floor'] ?? null);
        $notes = AccommodationValidation::normalize_notes($row['notes'] ?? null);
        $sort_order = AccommodationValidation::assert_sort_order((int) ($row['sort_order'] ?? 0));
        $status = AccommodationValidation::assert_status((string) ($row['status'] ?? LifecycleStatus::Active()->value));
        $hk_raw = isset($row['housekeeping_status']) ? (string) $row['housekeeping_status'] : HousekeepingStatus::Clean()->value;
        $housekeeping = HousekeepingStatus::from_string($hk_raw);
        $timestamps = (new UtcTimestamps())->stamp((string) ($row['created_at'] ?? ''), (string) ($row['updated_at'] ?? ''));
        $accommodation_type_name = null;
        if (isset($row['accommodation_type_name']) && \is_string($row['accommodation_type_name']) && '' !== \trim($row['accommodation_type_name'])) {
            $accommodation_type_name = \trim($row['accommodation_type_name']);
        }
        $self = new self();
        $self->id = new EntityId($id_value);
        $self->property_id = new EntityId($property_id);
        $self->accommodation_type_id = new EntityId($accommodation_type);
        $self->accommodation_number = $accommodation_number;
        $self->floor = $floor;
        $self->housekeeping_status = $housekeeping;
        $self->notes = $notes;
        $self->sort_order = $sort_order;
        $self->status = $status;
        $self->timestamps = $timestamps;
        $self->accommodation_type_name = $accommodation_type_name;
        return $self;
    }
    /**
     * Persistable associative array (DB column names only).
     *
     * @return array<string, mixed>
     */
    public function to_array(): array
    {
        $data = array('property_id' => $this->property_id->to_int(), 'accommodation_type_id' => $this->accommodation_type_id->to_int(), 'accommodation_number' => $this->accommodation_number, 'floor' => $this->floor, 'housekeeping_status' => $this->housekeeping_status->to_string(), 'notes' => $this->notes, 'sort_order' => $this->sort_order, 'status' => $this->status->value, 'created_at' => $this->timestamps->created(), 'updated_at' => $this->timestamps->updated());
        if (null !== $this->id) {
            $data['id'] = $this->id->to_int();
        }
        return $data;
    }
    /**
     * API-facing representation.
     *
     * @return array<string, mixed>
     */
    public function to_api_array(): array
    {
        $out = array('id' => null === $this->id ? null : $this->id->to_int(), 'property_id' => $this->property_id->to_int(), 'accommodation_type_id' => $this->accommodation_type_id->to_int(), 'accommodation_number' => $this->accommodation_number, 'floor' => $this->floor, 'housekeeping_status' => $this->housekeeping_status->to_string(), 'notes' => $this->notes, 'sort_order' => $this->sort_order, 'status' => $this->status->value, 'created_at' => $this->timestamps->created(), 'updated_at' => $this->timestamps->updated(), 'accommodation_type_name' => $this->accommodation_type_name);
        return $out;
    }
    /**
     * Drain recorded domain events.
     *
     * @return list<object>
     */
    public function pull_domain_events(): array
    {
        $events = $this->domain_events;
        $this->domain_events = array();
        return $events;
    }
    /**
     * Identifier when persisted.
     */
    public function id(): ?int
    {
        return null === $this->id ? null : $this->id->to_int();
    }
    /**
     * Owning property id.
     */
    public function property_id(): int
    {
        return $this->property_id->to_int();
    }
    /**
     * Assign id after first insert (repository only).
     *
     * @param int $id Persisted id.
     *
     * @return void
     *
     * @throws AccommodationException When id is invalid.
     */
    public function assign_id_after_insert(int $id): void
    {
        if ($id < 1) {
            throw new AccommodationException('Invalid accommodation id after insert.', 'ameliastay_accommodation_invalid_field', 422, array('field' => 'id'));
        }
        $this->id = new EntityId($id);
    }
    /**
     * Mark timestamps from persistence layer.
     *
     * @param string $created Created at UTC mysql.
     * @param string $updated Updated at UTC mysql.
     *
     * @return void
     */
    public function stamp_timestamps(string $created, string $updated): void
    {
        $this->timestamps = $this->timestamps->stamp($created, $updated);
    }
    /**
     * Replace mutable fields from a partial payload (PATCH semantics).
     *
     * @param array<string, mixed> $data Changed fields only.
     *
     * @return void
     *
     * @throws AccommodationException When validation fails.
     */
    public function apply_update(array $data): void
    {
        if (isset($data['accommodation_type_id'])) {
            $this->accommodation_type_id = new EntityId(AccommodationValidation::assert_accommodation_type_id($data['accommodation_type_id']));
        }
        if (isset($data['accommodation_number'])) {
            $this->accommodation_number = AccommodationValidation::assert_accommodation_number((string) $data['accommodation_number']);
        }
        if (\array_key_exists('floor', $data)) {
            $this->floor = AccommodationValidation::normalize_floor($data['floor']);
        }
        if (isset($data['housekeeping_status'])) {
            $this->housekeeping_status = HousekeepingStatus::from_string((string) $data['housekeeping_status']);
        }
        if (\array_key_exists('notes', $data)) {
            $this->notes = AccommodationValidation::normalize_notes($data['notes']);
        }
        if (isset($data['sort_order'])) {
            $this->sort_order = AccommodationValidation::assert_sort_order((int) $data['sort_order']);
        }
        if (isset($data['status'])) {
            $next = AccommodationValidation::assert_status((string) $data['status']);
            if (LifecycleStatus::Deleted() === $next) {
                throw new AccommodationException('Cannot set accommodation status to deleted via update.', 'ameliastay_accommodation_invalid_field', 422, array('field' => 'status'));
            }
            $this->status = $next;
        }
    }
    /**
     * Construct an empty aggregate used by static factories.
     */
    private function __construct()
    {
        $this->timestamps = new UtcTimestamps();
    }
}
