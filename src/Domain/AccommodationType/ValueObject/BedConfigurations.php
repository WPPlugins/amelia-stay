<?php

/**
 * Bed configuration options for an accommodation type.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\AccommodationType\ValueObject;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\AccommodationTypeException;
use AmeliaStay\Domain\Shared\ValueObject\ValueObject;
/**
 * Validates bed configuration JSON structure.
 */
final class BedConfigurations implements ValueObject
{
    /**
     * Allowed bed type slugs.
     */
    public const ALLOWED_BED_TYPES = array('single', 'double', 'queen', 'king', 'twin', 'sofa_bed', 'bunk', 'futon', 'crib');
    /**
     * Normalized configuration list.
     *
     * @var list<array{name: string, beds: list<array{type: string, count: int}>}>
     */
    private array $configurations;
    /**
     * Constructor.
     *
     * @param mixed $raw Raw array from request or decoded JSON.
     *
     * @throws AccommodationTypeException When structure is invalid.
     */
    public function __construct($raw)
    {
        $this->configurations = self::normalize_and_validate($raw);
    }
    /**
     * Build from raw input.
     *
     * @param mixed $raw Raw value.
     *
     * @return list<array{name: string, beds: list<array{type: string, count: int}>}>
     *
     * @throws AccommodationTypeException When invalid.
     */
    private static function normalize_and_validate($raw): array
    {
        if (!\is_array($raw)) {
            throw new AccommodationTypeException('Bed configurations must be an array.', 'ameliastay_accommodation_type_invalid_field', 422, array('field' => 'bed_configurations'));
        }
        if (array() === $raw) {
            throw new AccommodationTypeException('At least one bed configuration is required.', 'ameliastay_accommodation_type_invalid_field', 422, array('field' => 'bed_configurations'));
        }
        $allowed_types = \array_flip(self::ALLOWED_BED_TYPES);
        $out = array();
        foreach ($raw as $config) {
            $out[] = self::normalize_one_configuration($config, $allowed_types);
        }
        return $out;
    }
    /**
     * Validate a single configuration entry.
     *
     * @param mixed              $config        Raw config row.
     * @param array<string, int> $allowed_types Allowed bed type lookup.
     *
     * @return array{name: string, beds: list<array{type: string, count: int}>}
     *
     * @throws AccommodationTypeException When invalid.
     */
    private static function normalize_one_configuration($config, array $allowed_types): array
    {
        if (!\is_array($config)) {
            throw new AccommodationTypeException('Each bed configuration must be an object.', 'ameliastay_accommodation_type_invalid_field', 422, array('field' => 'bed_configurations'));
        }
        $name = isset($config['name']) ? \trim((string) $config['name']) : '';
        if ('' === $name) {
            throw new AccommodationTypeException('Bed configuration name is required.', 'ameliastay_accommodation_type_invalid_field', 422, array('field' => 'bed_configurations'));
        }
        if (\strlen($name) > 100) {
            throw new AccommodationTypeException('Bed configuration name is too long.', 'ameliastay_accommodation_type_invalid_field', 422, array('field' => 'bed_configurations'));
        }
        $beds = $config['beds'] ?? null;
        if (!\is_array($beds) || array() === $beds) {
            throw new AccommodationTypeException('Each bed configuration needs at least one bed entry.', 'ameliastay_accommodation_type_invalid_field', 422, array('field' => 'bed_configurations'));
        }
        return array('name' => $name, 'beds' => self::normalize_bed_entries($beds, $allowed_types));
    }
    /**
     * Validate bed rows under one configuration.
     *
     * @param array<int, mixed>  $beds          Raw bed list.
     * @param array<string, int> $allowed_types Allowed bed type lookup.
     *
     * @return list<array{type: string, count: int}>
     *
     * @throws AccommodationTypeException When invalid.
     */
    private static function normalize_bed_entries(array $beds, array $allowed_types): array
    {
        $bed_list = array();
        foreach ($beds as $bed) {
            $bed_list[] = self::normalize_single_bed($bed, $allowed_types);
        }
        return $bed_list;
    }
    /**
     * Validate one bed entry.
     *
     * @param mixed              $bed           Raw bed row.
     * @param array<string, int> $allowed_types Allowed bed type lookup.
     *
     * @return array{type: string, count: int}
     *
     * @throws AccommodationTypeException When invalid.
     */
    private static function normalize_single_bed($bed, array $allowed_types): array
    {
        if (!\is_array($bed)) {
            throw new AccommodationTypeException('Each bed entry must be an object.', 'ameliastay_accommodation_type_invalid_field', 422, array('field' => 'bed_configurations'));
        }
        $type = isset($bed['type']) ? \trim((string) $bed['type']) : '';
        if (!isset($allowed_types[$type])) {
            throw new AccommodationTypeException('Invalid bed type.', 'ameliastay_accommodation_type_invalid_field', 422, array('field' => 'bed_configurations'));
        }
        $count = isset($bed['count']) ? (int) $bed['count'] : 0;
        if ($count < 1) {
            throw new AccommodationTypeException('Bed count must be a positive integer.', 'ameliastay_accommodation_type_invalid_field', 422, array('field' => 'bed_configurations'));
        }
        return array('type' => $type, 'count' => $count);
    }
    /**
     * Encodable array for JSON persistence.
     *
     * @return list<array{name: string, beds: list<array{type: string, count: int}>}>
     */
    public function to_array(): array
    {
        return $this->configurations;
    }
    /**
     * {@inheritDoc}
     *
     * @param object $other Other value object.
     */
    public function equals(object $other): bool
    {
        return $other instanceof self && $this->configurations === $other->configurations;
    }
}
