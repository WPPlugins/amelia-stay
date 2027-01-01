<?php

/**
 * Gateway settings columns of a property.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Payment\Settings;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\Payment\PropertyGatewayRow;
/**
 * Reads and writes the gateway columns of `amst_properties` for the Settings REST.
 */
final class GatewaySettingsRepository
{
    /**
     * Row of one property that is not deleted, with the columns of one gateway.
     *
     * @param int      $property_id Property ID.
     * @param string[] $columns     Gateway columns the caller reads.
     * @return array<string, mixed>|null Null when the property does not exist.
     */
    public function find(int $property_id, array $columns): ?array
    {
        global $wpdb;
        return PropertyGatewayRow::active($wpdb, $property_id, $columns);
    }
    /**
     * Whether any property of this site has a Square seller connected.
     */
    public function any_square_seller(): bool
    {
        global $wpdb;
        return null !== $wpdb->get_var($wpdb->prepare('SELECT id FROM %i WHERE square_merchant_id IS NOT NULL AND square_merchant_id != %s AND status != %s LIMIT 1', $wpdb->prefix . 'amst_properties', '', 'deleted'));
    }
    /**
     * Whether another property of this site uses the same Square seller in the same environment.
     *
     * Square revokes every token of a seller at once, so such a seller must not be revoked.
     *
     * @param int    $property_id Property that lets the seller go.
     * @param string $merchant_id Square merchant ID.
     * @param bool   $test_mode   Sandbox seller.
     */
    public function other_property_uses_square_merchant(int $property_id, string $merchant_id, bool $test_mode): bool
    {
        global $wpdb;
        return null !== $wpdb->get_var($wpdb->prepare('SELECT id FROM %i WHERE id != %d AND square_merchant_id = %s AND square_test_mode = %d AND status != %s LIMIT 1', $wpdb->prefix . 'amst_properties', $property_id, $merchant_id, $test_mode ? 1 : 0, 'deleted'));
    }
    /**
     * Write gateway columns only while the row still holds the given values.
     *
     * @param int                            $property_id Property ID.
     * @param array<string, int|string|null> $columns     Columns to write.
     * @param array<string, string>          $expected    Columns that must still hold these values.
     * @return int|null Rows written (0 when the row changed meanwhile); null when the database rejected the write.
     */
    public function update_if(int $property_id, array $columns, array $expected): ?int
    {
        global $wpdb;
        $formats = \array_map(static fn($value): string => \is_int($value) ? '%d' : '%s', \array_values($columns));
        $written = $wpdb->update($wpdb->prefix . 'amst_properties', $columns, array('id' => $property_id) + $expected, $formats, \array_merge(array('%d'), \array_fill(0, \count($expected), '%s')));
        return \false === $written ? null : (int) $written;
    }
    /**
     * Write only the given columns.
     *
     * @param int                            $property_id Property ID.
     * @param array<string, int|string|null> $columns     Column updates; null stores NULL.
     * @return bool False when the database rejected the write.
     */
    public function update(int $property_id, array $columns): bool
    {
        global $wpdb;
        $columns['updated_at'] = \gmdate('Y-m-d H:i:s');
        $formats = \array_map(static fn($value): string => \is_int($value) ? '%d' : '%s', \array_values($columns));
        return \false !== $wpdb->update($wpdb->prefix . 'amst_properties', $columns, array('id' => $property_id), $formats, array('%d'));
    }
}
