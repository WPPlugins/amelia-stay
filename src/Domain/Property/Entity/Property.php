<?php

/**
 * Property aggregate root.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Property\Entity;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\PropertyException;
use AmeliaStay\Domain\Property\Event\PropertyCreated;
use AmeliaStay\Domain\Property\Service\PropertyPayloadNormalizer;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
/**
 * Aggregate root for property lifecycle and persistence boundaries.
 */
final class Property
{
    use \AmeliaStay\Domain\Property\Entity\HasPropertySettings;
    public const SETTING_COLLECT_GUEST_ID_DOCUMENTS = 'collect_guest_id_documents';
    public const SETTING_GUEST_ID_DOCUMENT_BOOKING_FORM = 'guest_id_document_booking_form';
    public const SETTING_AUTO_ASSIGN_ROOM_ON_CONFIRMATION = 'auto_assign_room_on_confirmation';
    /**
     * Primary key when persisted.
     *
     * @var EntityId|null
     */
    private ?EntityId $id;
    /**
     * Core identity fields.
     *
     * @var PropertyIdentity
     */
    private \AmeliaStay\Domain\Property\Entity\PropertyIdentity $identity;
    /**
     * Address and location fields.
     *
     * @var PropertyAddress
     */
    private \AmeliaStay\Domain\Property\Entity\PropertyAddress $address;
    /**
     * Operational policy fields.
     *
     * @var PropertyOperations
     */
    private \AmeliaStay\Domain\Property\Entity\PropertyOperations $operations;
    /**
     * UTC created timestamp (MySQL format).
     *
     * @var string
     */
    private string $created_at;
    /**
     * UTC updated timestamp (MySQL format).
     *
     * @var string
     */
    private string $updated_at;
    /**
     * Buffered domain events.
     *
     * @var list<object>
     */
    private array $domain_events = array();
    /**
     * Named constructor for new properties.
     *
     * @param array<string, mixed> $data Input payload.
     *
     * @return self
     */
    public static function create(array $data): self
    {
        $self = new self();
        $self->identity = \AmeliaStay\Domain\Property\Entity\PropertyIdentity::from_input($data);
        $self->address = \AmeliaStay\Domain\Property\Entity\PropertyAddress::from_input($data);
        $self->operations = \AmeliaStay\Domain\Property\Entity\PropertyOperations::from_input($data);
        $self->settings = PropertyPayloadNormalizer::normalize_settings_array($data['settings'] ?? array());
        $self->id = null;
        $self->created_at = '';
        $self->updated_at = '';
        $self->domain_events[] = new PropertyCreated($self->identity->slug());
        return $self;
    }
    /**
     * Hydrate from a database row (object or array).
     *
     * @param array<string, mixed>|\stdClass $row Database row.
     *
     * @return self
     *
     * @throws PropertyException When id is missing or invalid.
     */
    public static function reconstitute($row): self
    {
        $row = (array) $row;
        $self = new self();
        $id_value = isset($row['id']) ? (int) $row['id'] : 0;
        if ($id_value < 1) {
            throw new PropertyException('Cannot reconstitute property without a valid id.', 'ameliastay_property_invalid_field', 422, array('field' => 'id'));
        }
        $self->id = new EntityId($id_value);
        $self->identity = \AmeliaStay\Domain\Property\Entity\PropertyIdentity::from_row($row);
        $self->address = \AmeliaStay\Domain\Property\Entity\PropertyAddress::from_row($row);
        $self->operations = \AmeliaStay\Domain\Property\Entity\PropertyOperations::from_row($row);
        $self->settings = PropertyPayloadNormalizer::decode_settings_value($row['settings'] ?? null);
        $self->created_at = (string) ($row['created_at'] ?? '');
        $self->updated_at = (string) ($row['updated_at'] ?? '');
        return $self;
    }
    /**
     * Persistable associative array (DB column names).
     *
     * @return array<string, mixed>
     */
    public function to_array(): array
    {
        $data = array('status' => $this->operations->status(), 'settings' => $this->settings, 'created_at' => $this->created_at, 'updated_at' => $this->updated_at);
        $data = \array_merge($this->identity->to_db_array(), $this->address->to_db_array(), $this->operations->to_db_array(), $data);
        if (null !== $this->id) {
            $data['id'] = $this->id->to_int();
        }
        return $data;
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
     *
     * @return int|null
     */
    public function id(): ?int
    {
        return null === $this->id ? null : $this->id->to_int();
    }
    /**
     * Assign id after first insert (repository only).
     *
     * @param int $id Persisted id.
     *
     * @return void
     *
     * @throws PropertyException When id is invalid.
     */
    public function assign_id_after_insert(int $id): void
    {
        if ($id < 1) {
            throw new PropertyException('Invalid property id after insert.', 'ameliastay_property_invalid_field', 422, array('field' => 'id'));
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
        $this->created_at = $created;
        $this->updated_at = $updated;
    }
    /**
     * Replace mutable fields from a full or partial payload (PATCH semantics for provided keys).
     *
     * @param array<string, mixed> $data Changed fields only.
     *
     * @return void
     */
    public function apply_update(array $data): void
    {
        $this->identity->apply_update($data);
        $this->address->apply_update($data);
        $this->operations->apply_update($data);
    }
    /**
     * Postal address as printed lines (see PropertyAddress::lines()).
     *
     * @return list<string>
     */
    public function address_lines(): array
    {
        return $this->address->lines();
    }
    /**
     * API-facing representation.
     *
     * @return array<string, mixed>
     */
    public function to_api_array(): array
    {
        return \array_merge($this->identity->to_api_array(), $this->address->to_api_array(), $this->operations->to_api_array(), array('id' => null === $this->id ? null : $this->id->to_int(), 'settings' => (object) \array_merge(array(self::SETTING_AUTO_ASSIGN_ROOM_ON_CONFIRMATION => \false, self::SETTING_COLLECT_GUEST_ID_DOCUMENTS => \false, self::SETTING_GUEST_ID_DOCUMENT_BOOKING_FORM => 'off'), $this->settings), 'created_at' => $this->created_at, 'updated_at' => $this->updated_at));
    }
    /**
     * Construct an empty aggregate used by static factories.
     */
    private function __construct()
    {
    }
}
