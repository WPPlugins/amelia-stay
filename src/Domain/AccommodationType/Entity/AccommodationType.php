<?php

/**
 * Accommodation type aggregate root.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\AccommodationType\Entity;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\AccommodationTypeException;
use AmeliaStay\Domain\AccommodationType\Event\AccommodationTypeCreated;
use AmeliaStay\Domain\AccommodationType\Service\AccommodationTypeValidation;
use AmeliaStay\Domain\AccommodationType\ValueObject\AccommodationTypeCode;
use AmeliaStay\Domain\Amenity\ValueObject\AmenityAssignments;
use AmeliaStay\Domain\AccommodationType\ValueObject\BedConfigurations;
use AmeliaStay\Domain\AccommodationType\ValueObject\BufferNightsWindow;
use AmeliaStay\Domain\AccommodationType\ValueObject\Occupancy;
use AmeliaStay\Domain\AccommodationType\ValueObject\Photos;
use AmeliaStay\Domain\AccommodationType\ValueObject\AccommodationTypeDescriptions;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
use AmeliaStay\Domain\Shared\ValueObject\LifecycleStatus;
use AmeliaStay\Domain\Shared\ValueObject\UtcTimestamps;
/**
 * Aggregate root for accommodation type lifecycle and persistence boundaries.
 */
final class AccommodationType
{
    use \AmeliaStay\Domain\AccommodationType\Entity\RecordsAccommodationTypeDomainEvents;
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
     * Display name.
     *
     * @var string
     */
    private string $name;
    /**
     * URL slug unique per property.
     *
     * @var string
     */
    private string $slug;
    /**
     * Optional short admin code.
     *
     * @var AccommodationTypeCode
     */
    private AccommodationTypeCode $code;
    /**
     * Long and short descriptions.
     *
     * @var AccommodationTypeDescriptions
     */
    private AccommodationTypeDescriptions $descriptions;
    /**
     * Occupancy rules.
     *
     * @var Occupancy
     */
    private Occupancy $occupancy;
    /**
     * Size in square metres as decimal string, or null.
     *
     * @var string|null
     */
    private ?string $size_sqm;
    /**
     * Bed configuration options.
     *
     * @var BedConfigurations
     */
    private BedConfigurations $bed_configurations;
    /**
     * Ordered amenity assignments.
     *
     * @var AmenityAssignments
     */
    private AmenityAssignments $amenity_assignments;
    /**
     * Photo references.
     *
     * @var Photos
     */
    private Photos $photos;
    /**
     * Directional buffer nights around existing stays.
     *
     * @var BufferNightsWindow
     */
    private BufferNightsWindow $buffer_nights_window;
    /**
     * Manual sort order.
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
     * Named constructor for new accommodation types.
     *
     * @param array<string, mixed> $data Input payload.
     *
     * @return self
     *
     * @throws AccommodationTypeException When validation fails.
     */
    public static function create(array $data): self
    {
        $p = \AmeliaStay\Domain\AccommodationType\Entity\AccommodationTypeAssembly::parts_for_create($data);
        $self = new self();
        $self->id = null;
        $self->property_id = $p['property_id'];
        $self->name = $p['name'];
        $self->slug = $p['slug'];
        $self->code = $p['code'];
        $self->descriptions = $p['descriptions'];
        $self->occupancy = $p['occupancy'];
        $self->size_sqm = $p['size_sqm'];
        $self->bed_configurations = $p['bed_configurations'];
        $self->amenity_assignments = $p['amenity_assignments'];
        $self->photos = $p['photos'];
        $self->buffer_nights_window = $p['buffer_nights_window'];
        $self->sort_order = $p['sort_order'];
        $self->status = $p['status'];
        $self->timestamps = new UtcTimestamps();
        $self->record_domain_event(new AccommodationTypeCreated($self->property_id->to_int(), $self->slug));
        return $self;
    }
    /**
     * Hydrate from a database row.
     *
     * @param array<string, mixed>|\stdClass $row Database row.
     *
     * @return self
     *
     * @throws AccommodationTypeException When id is missing or invalid.
     */
    public static function reconstitute($row): self
    {
        $p = \AmeliaStay\Domain\AccommodationType\Entity\AccommodationTypeAssembly::parts_for_row((array) $row);
        $self = new self();
        $self->id = $p['id'];
        $self->property_id = $p['property_id'];
        $self->name = $p['name'];
        $self->slug = $p['slug'];
        $self->code = $p['code'];
        $self->descriptions = $p['descriptions'];
        $self->occupancy = $p['occupancy'];
        $self->size_sqm = $p['size_sqm'];
        $self->bed_configurations = $p['bed_configurations'];
        $self->amenity_assignments = $p['amenity_assignments'];
        $self->photos = $p['photos'];
        $self->buffer_nights_window = $p['buffer_nights_window'];
        $self->sort_order = $p['sort_order'];
        $self->status = $p['status'];
        $self->timestamps = $p['timestamps'];
        return $self;
    }
    /**
     * Persistable associative array (DB column names).
     *
     * @return array<string, mixed>
     */
    public function to_array(): array
    {
        $occ = $this->occupancy->to_array();
        $data = \array_merge(array('property_id' => $this->property_id->to_int(), 'name' => $this->name, 'slug' => $this->slug, 'code' => $this->code->value(), 'description' => $this->descriptions->description(), 'short_description' => $this->descriptions->short_description(), 'base_occupancy' => $occ['base_occupancy'], 'max_occupancy' => $occ['max_occupancy'], 'max_adults' => $occ['max_adults'], 'max_children' => $occ['max_children'], 'size_sqm' => $this->size_sqm, 'bed_configurations' => $this->bed_configurations->to_array(), 'amenity_assignments' => $this->amenity_assignments->all(), 'amenity_ids' => $this->amenity_assignments->ids(), 'photos' => $this->photos->to_array(), 'sort_order' => $this->sort_order, 'status' => $this->status->value, 'created_at' => $this->timestamps->created(), 'updated_at' => $this->timestamps->updated()), $this->buffer_nights_window->to_array());
        if (null !== $this->id) {
            $data['id'] = $this->id->to_int();
        }
        return $data;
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
    /** Clear a generated id when the surrounding insert transaction rolls back. */
    public function clear_id_after_failed_insert(): void
    {
        $this->id = null;
    }
    /**
     * Assign id after first insert (repository only).
     *
     * @param int $id Persisted id.
     *
     * @throws AccommodationTypeException When id is invalid.
     */
    public function assign_id_after_insert(int $id): void
    {
        if ($id < 1) {
            throw new AccommodationTypeException('Invalid accommodation type id after insert.', 'ameliastay_accommodation_type_invalid_field', 422, array('field' => 'id'));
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
     * Replace mutable fields from a partial payload (PATCH semantics for provided keys).
     *
     * @param array<string, mixed> $data Changed fields only.
     *
     * @return void
     *
     * @throws AccommodationTypeException When validation fails.
     */
    public function apply_update(array $data): void
    {
        $this->apply_identity_patch($data);
        $this->apply_descriptions_patch($data);
        $this->apply_occupancy_patch($data);
        $this->apply_layout_patch($data);
        $this->apply_status_patch($data);
    }
    /**
     * Update name and slug when present.
     *
     * @param array<string, mixed> $data Payload.
     *
     * @return void
     */
    private function apply_identity_patch(array $data): void
    {
        if (isset($data['name'])) {
            $this->name = AccommodationTypeValidation::assert_name((string) $data['name']);
        }
        if (isset($data['slug'])) {
            $this->slug = AccommodationTypeValidation::assert_slug((string) $data['slug']);
        }
        if (\array_key_exists('code', $data)) {
            $this->code = new AccommodationTypeCode($data['code']);
        }
    }
    /**
     * Update descriptions when keys are present.
     *
     * @param array<string, mixed> $data Payload.
     *
     * @return void
     */
    private function apply_descriptions_patch(array $data): void
    {
        if (!\array_key_exists('description', $data) && !\array_key_exists('short_description', $data)) {
            return;
        }
        $this->descriptions = $this->descriptions->apply_patch($data);
    }
    /**
     * Rebuild occupancy when any occupancy field changes.
     *
     * @param array<string, mixed> $data Payload.
     *
     * @return void
     */
    private function apply_occupancy_patch(array $data): void
    {
        $occ_keys = array('base_occupancy', 'max_occupancy', 'max_adults', 'max_children');
        foreach ($occ_keys as $key) {
            if (\array_key_exists($key, $data)) {
                $current = $this->occupancy->to_array();
                $base = \array_key_exists('base_occupancy', $data) ? (int) $data['base_occupancy'] : $current['base_occupancy'];
                $max = \array_key_exists('max_occupancy', $data) ? (int) $data['max_occupancy'] : $current['max_occupancy'];
                $adults = \array_key_exists('max_adults', $data) ? (int) $data['max_adults'] : $current['max_adults'];
                $child = \array_key_exists('max_children', $data) ? (int) $data['max_children'] : $current['max_children'];
                $this->occupancy = new Occupancy($base, $max, $adults, $child);
                return;
            }
        }
    }
    /**
     * Update size, beds, amenity assignments, photos, buffer, sort order.
     *
     * @param array<string, mixed> $data Payload.
     *
     * @return void
     */
    private function apply_layout_patch(array $data): void
    {
        if (\array_key_exists('size_sqm', $data)) {
            $this->size_sqm = AccommodationTypeValidation::normalize_size_sqm($data['size_sqm']);
        }
        if (\array_key_exists('bed_configurations', $data)) {
            $this->bed_configurations = new BedConfigurations($data['bed_configurations']);
        }
        if (\array_key_exists('amenity_assignments', $data) || \array_key_exists('amenity_ids', $data)) {
            $assignments = \array_key_exists('amenity_assignments', $data) ? $data['amenity_assignments'] : $data['amenity_ids'];
            $this->amenity_assignments = new AmenityAssignments((array) $assignments);
        }
        if (\array_key_exists('photos', $data)) {
            $this->photos = new Photos($data['photos']);
        }
        $this->apply_buffer_nights_patch($data);
        if (isset($data['sort_order'])) {
            $this->sort_order = AccommodationTypeValidation::assert_sort_order((int) $data['sort_order']);
        }
    }
    /**
     * Update directional buffer nights when any buffer field is present.
     *
     * @param array<string, mixed> $data Payload.
     *
     * @return void
     */
    private function apply_buffer_nights_patch(array $data): void
    {
        if (\array_key_exists('buffer_nights_before', $data) || \array_key_exists('buffer_nights_after', $data)) {
            $current = $this->buffer_nights_window->to_array();
            $before = \array_key_exists('buffer_nights_before', $data) ? (int) $data['buffer_nights_before'] : $current['buffer_nights_before'];
            $after = \array_key_exists('buffer_nights_after', $data) ? (int) $data['buffer_nights_after'] : $current['buffer_nights_after'];
            $this->buffer_nights_window = new BufferNightsWindow($before, $after);
        }
    }
    /**
     * Update lifecycle status when allowed.
     *
     * @param array<string, mixed> $data Payload.
     *
     * @return void
     *
     * @throws AccommodationTypeException When deleted status is requested.
     */
    private function apply_status_patch(array $data): void
    {
        if (!isset($data['status'])) {
            return;
        }
        $next = AccommodationTypeValidation::assert_status((string) $data['status']);
        if (LifecycleStatus::Deleted() === $next) {
            throw new AccommodationTypeException('Cannot set accommodation type status to deleted via update.', 'ameliastay_accommodation_type_invalid_field', 422, array('field' => 'status'));
        }
        $this->status = $next;
    }
    /**
     * API-facing representation.
     *
     * @return array<string, mixed>
     */
    public function to_api_array(): array
    {
        $occ = $this->occupancy->to_array();
        return \array_merge(array('id' => null === $this->id ? null : $this->id->to_int(), 'property_id' => $this->property_id->to_int(), 'name' => $this->name, 'slug' => $this->slug, 'code' => $this->code->value(), 'description' => $this->descriptions->description(), 'short_description' => $this->descriptions->short_description(), 'base_occupancy' => $occ['base_occupancy'], 'max_occupancy' => $occ['max_occupancy'], 'max_adults' => $occ['max_adults'], 'max_children' => $occ['max_children'], 'size_sqm' => null === $this->size_sqm ? null : (float) $this->size_sqm, 'bed_configurations' => $this->bed_configurations->to_array(), 'amenities' => $this->amenity_assignments->slugs(), 'amenity_ids' => $this->amenity_assignments->ids(), 'amenity_assignments' => $this->amenity_assignments->all(), 'photos' => $this->photos->to_array(), 'sort_order' => $this->sort_order, 'status' => $this->status->value, 'created_at' => $this->timestamps->created(), 'updated_at' => $this->timestamps->updated()), $this->buffer_nights_window->to_array());
    }
    /**
     * Construct an empty aggregate used by static factories.
     */
    private function __construct()
    {
        $this->descriptions = AccommodationTypeDescriptions::from_raw(null, null);
        $this->code = new AccommodationTypeCode();
        $this->timestamps = new UtcTimestamps();
    }
}
