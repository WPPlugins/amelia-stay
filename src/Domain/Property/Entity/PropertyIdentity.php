<?php

/**
 * Property identity and classification data.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Property\Entity;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Property\Service\PropertyValidation;
use AmeliaStay\Domain\Property\ValueObject\PropertyType;
use AmeliaStay\Domain\Property\ValueObject\StarRating;
/**
 * Holds fields that define the property's core identity.
 */
final class PropertyIdentity
{
    /**
     * Property display name.
     *
     * @var string
     */
    private string $name;
    /**
     * URL-safe slug.
     *
     * @var string
     */
    private string $slug;
    /**
     * Property business type.
     *
     * @var PropertyType
     */
    private PropertyType $type;
    /**
     * Optional long description.
     *
     * @var string|null
     */
    private ?string $description;
    /**
     * Optional star rating.
     *
     * @var StarRating
     */
    private StarRating $star_rating;
    /**
     * Utility constructor.
     */
    private function __construct()
    {
    }
    /**
     * Build identity from create/update payload.
     *
     * @param array<string, mixed> $data Source payload.
     *
     * @return self
     */
    public static function from_input(array $data): self
    {
        $self = new self();
        $self->name = PropertyValidation::assert_name((string) ($data['name'] ?? ''));
        $self->slug = PropertyValidation::assert_slug((string) ($data['slug'] ?? ''));
        $self->type = PropertyType::from_string((string) ($data['type'] ?? ''));
        $self->description = PropertyValidation::normalize_optional_string($data['description'] ?? null, 'description', 65535);
        $star = $data['star_rating'] ?? null;
        $self->star_rating = new StarRating($star);
        return $self;
    }
    /**
     * Build identity from a persisted row.
     *
     * @param array<string, mixed> $row Database row.
     *
     * @return self
     */
    public static function from_row(array $row): self
    {
        return self::from_input(array('name' => $row['name'] ?? '', 'slug' => $row['slug'] ?? '', 'type' => $row['type'] ?? '', 'description' => $row['description'] ?? null, 'star_rating' => isset($row['star_rating']) ? $row['star_rating'] : null));
    }
    /**
     * Apply partial updates to identity fields.
     *
     * @param array<string, mixed> $data Partial update payload.
     *
     * @return void
     */
    public function apply_update(array $data): void
    {
        if (isset($data['name'])) {
            $this->name = PropertyValidation::assert_name((string) $data['name']);
        }
        if (isset($data['slug'])) {
            $this->slug = PropertyValidation::assert_slug((string) $data['slug']);
        }
        if (isset($data['type'])) {
            $this->type = PropertyType::from_string((string) $data['type']);
        }
        if (\array_key_exists('description', $data)) {
            $this->description = PropertyValidation::normalize_optional_string($data['description'], 'description', 65535);
        }
        if (\array_key_exists('star_rating', $data)) {
            $star = $data['star_rating'];
            $this->star_rating = new StarRating($star);
        }
    }
    /**
     * Return current slug.
     *
     * @return string
     */
    public function slug(): string
    {
        return $this->slug;
    }
    /**
     * Convert identity fields for DB persistence.
     *
     * @return array<string, mixed>
     */
    public function to_db_array(): array
    {
        return array('name' => $this->name, 'slug' => $this->slug, 'type' => $this->type->value(), 'description' => $this->description, 'star_rating' => $this->star_rating->value());
    }
    /**
     * Convert identity fields for API responses.
     *
     * @return array<string, mixed>
     */
    public function to_api_array(): array
    {
        return $this->to_db_array();
    }
}
