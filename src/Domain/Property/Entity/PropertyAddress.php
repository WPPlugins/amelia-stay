<?php

/**
 * Property address and geolocation data.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Property\Entity;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Property\Service\PropertyValidation;
/**
 * Holds address/contact location fields for a property.
 */
final class PropertyAddress
{
    /**
     * Optional first address line (empty string when unset).
     *
     * @var string
     */
    private string $address_line_1;
    /**
     * Optional second address line.
     *
     * @var string|null
     */
    private ?string $address_line_2;
    /**
     * Optional city (empty string when unset).
     *
     * @var string
     */
    private string $city;
    /**
     * Optional state or province.
     *
     * @var string|null
     */
    private ?string $state_province;
    /**
     * Optional postal/ZIP code.
     *
     * @var string|null
     */
    private ?string $postal_code;
    /**
     * Two-letter ISO country code.
     *
     * @var string
     */
    private string $country_code;
    /**
     * Optional geolocation latitude.
     *
     * @var float|null
     */
    private ?float $latitude;
    /**
     * Optional geolocation longitude.
     *
     * @var float|null
     */
    private ?float $longitude;
    /**
     * Utility constructor.
     */
    private function __construct()
    {
    }
    /**
     * Build address from create/update payload.
     *
     * @param array<string, mixed> $data Source payload.
     *
     * @return self
     */
    public static function from_input(array $data): self
    {
        $self = new self();
        $self->address_line_1 = PropertyValidation::assert_address_line_1((string) ($data['address_line_1'] ?? ''));
        $self->address_line_2 = PropertyValidation::normalize_optional_string($data['address_line_2'] ?? null, 'address_line_2', 255);
        $self->city = PropertyValidation::assert_city((string) ($data['city'] ?? ''));
        $self->state_province = PropertyValidation::normalize_optional_string($data['state_province'] ?? null, 'state_province', 100);
        $self->postal_code = PropertyValidation::normalize_optional_string($data['postal_code'] ?? null, 'postal_code', 20);
        $self->country_code = PropertyValidation::assert_country_code((string) ($data['country_code'] ?? ''));
        $self->latitude = PropertyValidation::normalize_coordinate($data['latitude'] ?? null);
        $self->longitude = PropertyValidation::normalize_coordinate($data['longitude'] ?? null);
        return $self;
    }
    /**
     * Build address fields from a persisted row.
     *
     * @param array<string, mixed> $row Database row.
     *
     * @return self
     */
    public static function from_row(array $row): self
    {
        return self::from_input(array('address_line_1' => $row['address_line_1'] ?? '', 'address_line_2' => $row['address_line_2'] ?? null, 'city' => $row['city'] ?? '', 'state_province' => $row['state_province'] ?? null, 'postal_code' => $row['postal_code'] ?? null, 'country_code' => $row['country_code'] ?? '', 'latitude' => $row['latitude'] ?? null, 'longitude' => $row['longitude'] ?? null));
    }
    /**
     * Apply partial updates to address fields.
     *
     * @param array<string, mixed> $data Partial update payload.
     *
     * @return void
     */
    public function apply_update(array $data): void
    {
        $this->apply_primary_updates($data);
        $this->apply_secondary_updates($data);
    }
    /**
     * Apply required and frequently updated fields.
     *
     * @param array<string, mixed> $data Partial update payload.
     *
     * @return void
     */
    private function apply_primary_updates(array $data): void
    {
        if (isset($data['address_line_1'])) {
            $this->address_line_1 = PropertyValidation::assert_address_line_1((string) $data['address_line_1']);
        }
        if (isset($data['city'])) {
            $this->city = PropertyValidation::assert_city((string) $data['city']);
        }
        if (isset($data['country_code'])) {
            $this->country_code = PropertyValidation::assert_country_code((string) $data['country_code']);
        }
    }
    /**
     * Apply optional and geolocation fields.
     *
     * @param array<string, mixed> $data Partial update payload.
     *
     * @return void
     */
    private function apply_secondary_updates(array $data): void
    {
        if (\array_key_exists('address_line_2', $data)) {
            $this->address_line_2 = PropertyValidation::normalize_optional_string($data['address_line_2'], 'address_line_2', 255);
        }
        if (\array_key_exists('state_province', $data)) {
            $this->state_province = PropertyValidation::normalize_optional_string($data['state_province'], 'state_province', 100);
        }
        if (\array_key_exists('postal_code', $data)) {
            $this->postal_code = PropertyValidation::normalize_optional_string($data['postal_code'], 'postal_code', 20);
        }
        if (\array_key_exists('latitude', $data)) {
            $this->latitude = PropertyValidation::normalize_coordinate($data['latitude']);
        }
        if (\array_key_exists('longitude', $data)) {
            $this->longitude = PropertyValidation::normalize_coordinate($data['longitude']);
        }
    }
    /**
     * Convert address fields for DB persistence.
     *
     * @return array<string, mixed>
     */
    public function to_db_array(): array
    {
        return array('address_line_1' => $this->address_line_1, 'address_line_2' => $this->address_line_2, 'city' => $this->city, 'state_province' => $this->state_province, 'postal_code' => $this->postal_code, 'country_code' => $this->country_code, 'latitude' => $this->latitude, 'longitude' => $this->longitude);
    }
    /**
     * Convert address fields for API responses.
     *
     * @return array<string, mixed>
     */
    public function to_api_array(): array
    {
        return $this->to_db_array();
    }
    /**
     * Postal address as printed lines: street, second line, then "City, State Postal, CC".
     *
     * Missing parts are left out, so no line is empty and no separator dangles.
     *
     * @return list<string>
     */
    public function lines(): array
    {
        $city_state = self::joined(', ', array($this->city, (string) $this->state_province));
        $locality = self::joined(' ', array($city_state, (string) $this->postal_code));
        return self::non_empty(array($this->address_line_1, (string) $this->address_line_2, self::joined(', ', array($locality, $this->country_code))));
    }
    /**
     * Join the non-empty parts with a separator.
     *
     * @param string   $separator Separator.
     * @param string[] $parts     Parts, possibly empty.
     *
     * @return string
     */
    private static function joined(string $separator, array $parts): string
    {
        return \implode($separator, self::non_empty($parts));
    }
    /**
     * Drop empty strings and reindex.
     *
     * @param string[] $parts Parts, possibly empty.
     *
     * @return list<string>
     */
    private static function non_empty(array $parts): array
    {
        return \array_values(\array_filter($parts, static fn(string $part): bool => '' !== $part));
    }
}
