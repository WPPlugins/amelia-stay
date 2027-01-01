<?php

/**
 * Preserve saved Bookings column preferences through the table schema change.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Options;

defined( 'ABSPATH' ) || exit;

/** Maps the original booking list column keys to the approved table. */
final class PluginBookingColumnMigration
{
    /**
     * Rename earlier booking columns without discarding user order or visibility.
     *
     * @param array<mixed> $columns Saved preferences.
     * @return array<mixed>
     */
    public static function migrate(array $columns): array
    {
        $aliases = array('booking_number' => 'guest', 'check_in' => 'stay', 'total_amount_cents' => 'total', 'occupancy' => 'guests');
        foreach ($columns as &$column) {
            if (is_array($column) && isset($column['prop'])) {
                $column['prop'] = $aliases[$column['prop']] ?? $column['prop'];
            }
        }
        unset($column);
        return $columns;
    }
}
