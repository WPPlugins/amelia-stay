<?php

/**
 * Property columns the payment methods read.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Payment;

defined( 'ABSPATH' ) || exit;

/** Selects the shared payment columns of a property and those the registered gateways name. */
final class PropertyGatewayRow
{
    /**
     * Columns every payment method may read: identity, currency and the settings map.
     */
    private const SHARED_COLUMNS = array('id', 'base_currency', 'settings');
    /**
     * Row of one property.
     *
     * @param object   $wpdb        Database connection.
     * @param int      $property_id Property ID.
     * @param string[] $columns     Gateway columns (PaymentGatewayCheckout::$property_columns).
     * @return array<string, mixed>|null Null when the property does not exist.
     */
    public static function find(object $wpdb, int $property_id, array $columns): ?array
    {
        $names = self::names($columns);
        $row = $wpdb->get_row($wpdb->prepare('SELECT ' . \implode(', ', \array_fill(0, \count($names), '%i')) . ' FROM %i WHERE id = %d LIMIT 1', array_merge($names, [$wpdb->prefix . 'amst_properties', $property_id])), \ARRAY_A);
        return \is_array($row) ? $row : null;
    }
    /**
     * Row of one property that is not deleted.
     *
     * @param object   $wpdb        Database connection.
     * @param int      $property_id Property ID.
     * @param string[] $columns     Gateway columns (PaymentGatewayCheckout::$property_columns).
     * @return array<string, mixed>|null Null when the property does not exist.
     */
    public static function active(object $wpdb, int $property_id, array $columns): ?array
    {
        $names = self::names($columns);
        $row = $wpdb->get_row($wpdb->prepare('SELECT ' . \implode(', ', \array_fill(0, \count($names), '%i')) . ' FROM %i WHERE id = %d AND status != %s LIMIT 1', array_merge($names, [$wpdb->prefix . 'amst_properties', $property_id, 'deleted'])), \ARRAY_A);
        return \is_array($row) ? $row : null;
    }
    /**
     * Shared and gateway columns, each once.
     *
     * @param string[] $columns Gateway columns.
     * @return list<string>
     */
    private static function names(array $columns): array
    {
        return \array_values(\array_unique(\array_merge(self::SHARED_COLUMNS, $columns)));
    }
}
