<?php

/**
 * Encodes accommodation type entity rows for wpdb persistence.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\Persistence\AccommodationType;

defined( 'ABSPATH' ) || exit;

use RuntimeException;
/**
 * JSON encoding and column shaping for accommodation type writes.
 */
final class AccommodationTypeRowEncoder
{
    /**
     * Encode value as JSON string.
     *
     * @param mixed $value Value.
     *
     * @return string
     */
    public static function encode_json($value): string
    {
        $json = \wp_json_encode($value);
        return \false !== $json ? $json : '[]';
    }
    /**
     * Encode optional JSON column — NULL when empty array.
     *
     * @param mixed $value Value.
     *
     * @return string|null
     *
     * @throws RuntimeException When encoding fails.
     */
    public static function encode_optional_json($value): ?string
    {
        if (!\is_array($value) || array() === $value) {
            return null;
        }
        $json = \wp_json_encode($value);
        if (\false === $json) {
            throw new RuntimeException('wp_json_encode failed for optional JSON column.');
        }
        return $json;
    }
    /**
     * Build persistable row for wpdb.
     *
     * @param array<string, mixed> $row Source row.
     *
     * @return array<string, mixed>
     */
    public static function build_db_row(array $row): array
    {
        $size = $row['size_sqm'] ?? null;
        return array('property_id' => (int) $row['property_id'], 'name' => (string) $row['name'], 'slug' => (string) $row['slug'], 'code' => $row['code'], 'description' => $row['description'], 'short_description' => $row['short_description'], 'base_occupancy' => (int) $row['base_occupancy'], 'max_occupancy' => (int) $row['max_occupancy'], 'max_adults' => (int) $row['max_adults'], 'max_children' => (int) $row['max_children'], 'size_sqm' => null === $size || '' === $size ? null : (string) $size, 'bed_configurations' => (string) $row['bed_configurations'], 'photos' => $row['photos'], 'buffer_nights_before' => (int) $row['buffer_nights_before'], 'buffer_nights_after' => (int) $row['buffer_nights_after'], 'sort_order' => (int) $row['sort_order'], 'status' => (string) $row['status'], 'created_at' => (string) $row['created_at'], 'updated_at' => (string) $row['updated_at']);
    }
    /**
     * Build wpdb format specifiers matching row keys.
     *
     * @param array<string, mixed>  $row Persistable row.
     * @param array<string, string> $format_by_column Column to format map.
     *
     * @return string[]
     */
    public static function db_formats_for_row(array $row, array $format_by_column): array
    {
        $formats = array();
        foreach (\array_keys($row) as $column) {
            $formats[] = $format_by_column[$column] ?? '%s';
        }
        return $formats;
    }
}
