<?php

/**
 * Amenity entity.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Amenity\Entity;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Amenity\ValueObject\AmenityApplicability;
use AmeliaStay\Domain\Exception\AmenityException;
/**
 * Portfolio-wide amenity definition.
 */
final class Amenity
{
    /**
     * @var int|null
     */
    private ?int $id;
    /**
     * @var int
     */
    private int $category_id;
    /**
     * @var string
     */
    private string $slug;
    /**
     * @var string
     */
    private string $name;
    /**
     * @var string|null
     */
    private ?string $icon_name;
    /**
     * @var int
     */
    private int $sort_order;
    /**
     * @var bool
     */
    private bool $is_system;
    /**
     * @var AmenityApplicability
     */
    private AmenityApplicability $applicability;
    /**
     * Constructor.
     *
     * @param int|null             $id          Amenity id.
     * @param int                  $category_id Category id.
     * @param string               $slug        Stable slug.
     * @param string               $name        Display name.
     * @param string|null          $icon_name   Optional icon.
     * @param int                  $sort_order  Catalog order.
     * @param bool                 $is_system   System flag.
     * @param AmenityApplicability $applicability Assignment applicability.
     * @throws AmenityException When invariants are invalid.
     */
    private function __construct(?int $id, int $category_id, string $slug, string $name, ?string $icon_name, int $sort_order, bool $is_system, AmenityApplicability $applicability)
    {
        $this->id = $id;
        $this->category_id = $category_id;
        $this->slug = $slug;
        $this->name = $name;
        $this->icon_name = $icon_name;
        $this->sort_order = $sort_order;
        $this->is_system = $is_system;
        $this->applicability = $applicability;
        $this->name = trim($this->name);
        self::assert_valid($this->category_id, $this->slug, $this->name);
    }
    /**
     * Create a user-defined amenity.
     *
     * @param int         $category_id Category id.
     * @param string      $slug        Generated slug.
     * @param string      $name        Display name.
     * @param string|null $icon_name   Optional icon.
     * @param int         $sort_order  Catalog order.
     */
    public static function create_custom(int $category_id, string $slug, string $name, ?string $icon_name = null, int $sort_order = 0): self
    {
        return new self(null, $category_id, $slug, $name, $icon_name, $sort_order, \false, AmenityApplicability::accommodation_type());
    }
    /**
     * Reconstitute from a persistence row.
     *
     * @param array<string, mixed> $row Database row.
     */
    public static function from_row(array $row): self
    {
        return new self((int) ($row['id'] ?? 0), (int) ($row['category_id'] ?? 0), (string) ($row['slug'] ?? ''), (string) ($row['name'] ?? ''), self::normalize_optional($row['icon_name'] ?? null), (int) ($row['sort_order'] ?? 0), (bool) ($row['is_system'] ?? \false), new AmenityApplicability((string) ($row['applicability'] ?? AmenityApplicability::ACCOMMODATION_TYPE)));
    }
    /**
     * Update mutable custom fields.
     *
     * @param int         $category_id Category id.
     * @param string      $name        Display name.
     * @param string|null $icon_name   Optional icon.
     * @throws AmenityException When the amenity is system-defined or invalid.
     */
    public function update_custom(int $category_id, string $name, ?string $icon_name): void
    {
        if ($this->is_system) {
            throw new AmenityException('System amenities cannot be edited.', 'ameliastay_amenity_system_immutable', 409);
        }
        $normalized_name = trim($name);
        $normalized_icon = self::normalize_optional($icon_name);
        self::assert_valid($category_id, $this->slug, $normalized_name);
        $this->category_id = $category_id;
        $this->name = $normalized_name;
        $this->icon_name = $normalized_icon;
    }
    /**
     * Guard deletion of system amenities.
     *
     * @throws AmenityException When the amenity is system-defined.
     */
    public function assert_deletable(): void
    {
        if ($this->is_system) {
            throw new AmenityException('System amenities cannot be deleted.', 'ameliastay_amenity_system_immutable', 409);
        }
    }
    /**
     * Assign the generated persistence id.
     *
     * @param int $id Generated id.
     * @throws AmenityException When the id is invalid or already assigned.
     */
    public function assign_id(int $id): void
    {
        if (null !== $this->id || $id < 1) {
            throw new AmenityException('Invalid amenity id.', 'ameliastay_amenity_invalid_field', 422, array('field' => 'id'));
        }
        $this->id = $id;
    }
    /**
     * Amenity id.
     */
    public function id(): ?int
    {
        return $this->id;
    }
    /**
     * Stable amenity slug.
     */
    public function slug(): string
    {
        return $this->slug;
    }
    /**
     * Fallback or custom display name.
     */
    public function name(): string
    {
        return $this->name;
    }
    /**
     * Owning predefined category id.
     */
    public function category_id(): int
    {
        return $this->category_id;
    }
    /**
     * Whether this is an immutable predefined amenity.
     */
    public function is_system(): bool
    {
        return $this->is_system;
    }
    /**
     * Scalar representation.
     *
     * @return array<string, mixed>
     */
    public function to_array(): array
    {
        return array('id' => $this->id, 'category_id' => $this->category_id, 'slug' => $this->slug, 'name' => $this->name, 'icon_name' => $this->icon_name, 'sort_order' => $this->sort_order, 'is_system' => $this->is_system, 'applicability' => $this->applicability->value());
    }
    /**
     * Validate entity invariants.
     *
     * @param int    $category_id Category id.
     * @param string $slug        Stable slug.
     * @param string $name        Display name.
     * @throws AmenityException When an invariant is invalid.
     */
    private static function assert_valid(int $category_id, string $slug, string $name): void
    {
        if ($category_id < 1) {
            throw new AmenityException('Amenity category is required.', 'ameliastay_amenity_invalid_field', 422, array('field' => 'category_id'));
        }
        if ('' === trim($name) || 200 < mb_strlen($name, 'UTF-8')) {
            throw new AmenityException('Amenity name is required and may not exceed 200 characters.', 'ameliastay_amenity_invalid_field', 422, array('field' => 'name'));
        }
        if (!preg_match('/^[a-z0-9]+(?:_[a-z0-9]+)*$/', $slug)) {
            throw new AmenityException('Amenity slug is invalid.', 'ameliastay_amenity_invalid_field', 422, array('field' => 'slug'));
        }
    }
    /**
     * Normalize optional user input.
     *
     * @param mixed $value Input value.
     */
    private static function normalize_optional($value): ?string
    {
        $value = null === $value ? '' : trim((string) $value);
        return '' === $value ? null : $value;
    }
}
