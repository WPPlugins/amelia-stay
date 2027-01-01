<?php

/**
 * Normalization for editable admin table column settings.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Options;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\Container\ContainerFactory;
use AmeliaStay\Infrastructure\WP\Translations\AdminLabels;
use AmeliaStay\Infrastructure\WP\Translations\Pages\Bookings\BookingsLabels;
use AmeliaStay\Infrastructure\WP\Translations\Pages\Finance\FinanceTransactionLabels;
use AmeliaStay\Infrastructure\WP\Translations\Pages\Pricing\RatePlanLabels;
use AmeliaStay\Infrastructure\WP\Translations\Pages\Pricing\BookingPolicyLabels;
use AmeliaStay\Infrastructure\WP\Translations\Pages\Property\AccommodationLabels;
/**
 * Keeps page-column defaults and client input sanitation out of the main settings normalizer.
 */
final class PluginPageColumnSettingsNormalizer
{
    /**
     * Default table column preferences per admin page.
     *
     * @return array<string, list<array<string, mixed>>>
     */
    public static function defaults(): array
    {
        $tax_columns = AdminLabels::pricing_tax_columns();
        $type_columns = AdminLabels::property_accommodation_type_columns();
        $amenity_columns = AdminLabels::property_amenity_columns();
        $room_columns = AccommodationLabels::columns();
        $tx_columns = FinanceTransactionLabels::columns();
        $defaults = array('bookingsPage' => self::booking_columns(), 'ratePlansPage' => self::rate_plan_columns(), 'bookingPoliciesPage' => self::booking_policy_columns(), 'financeTransactionsPage' => array(self::column('transaction_date', $tx_columns['date'], 120, \true, \true), self::column('booking', $tx_columns['booking'], 200), self::column('guest', $tx_columns['guest'], 160), self::column('type', $tx_columns['type'], 120), self::column('method', $tx_columns['method'], 160), self::column('status', $tx_columns['status'], 160), self::column('amount', $tx_columns['amount'], 120, \true, \true)), 'financeTaxesPage' => array(self::column('sort_order', $tax_columns['order'], 120, \true), self::column('public_title', $tax_columns['publicTitle'], 280, \true, \true), self::column('internal_name', $tax_columns['internalName'], 240, \true, \false, \false), self::column('code', $tax_columns['code'], 160, \false, \false, \false), self::column('kind', $tax_columns['kind'], 120, \true), self::column('charge_type', $tax_columns['type'], 240, \true), self::column('amount', $tax_columns['amount'], 160), self::column('behavior', $tax_columns['behavior'], 240), self::column('applies_to', $tax_columns['appliesTo'], 200), self::column('accommodation_types', $tax_columns['accommodationTypes'], 200), self::column('starts_at', $tax_columns['dateScope'], 280, \true), self::column('limits', $tax_columns['limits'], 240), self::column('status', $tax_columns['status'], 120, \true)), 'guestsPage' => self::guest_columns(), 'propertyAccommodationTypesPage' => array(self::column('sort_order', $type_columns['number'], 80, \true, \true), self::column('name', $type_columns['name'], 280, \true, \true), self::column('code', $type_columns['code'], 120, \false, \false, \false), self::column('beds', $type_columns['beds'], 160), self::column('base_occupancy', $type_columns['baseOccupancy'], 160, \true), self::column('max_occupancy', $type_columns['maxOccupancy'], 160, \true), self::column('unit_count', $type_columns['units'], 160, \true), self::column('status', $type_columns['status'], 120, \true)), 'propertyAccommodationsPage' => array(self::column('name', $room_columns['name'], 200, \true, \true), self::column('accommodation_type', $room_columns['accommodationType'], 200, \true), self::column('status', $room_columns['status'], 260), self::column('floor', $room_columns['floor'], 120), self::column('notes', $room_columns['notes'], 280)), 'propertyAmenitiesPage' => array(self::column('name', $amenity_columns['name'], 280, \true, \true), self::column('category', $amenity_columns['category'], 280, \true), self::column('type', $amenity_columns['type'], 160), self::column('usage', $amenity_columns['usage'], 280, \true)));
        foreach (ContainerFactory::get_module_registry()->all() as $module) {
            $defaults = \array_merge_recursive($defaults, $module->page_column_defaults());
        }
        return $defaults;
    }
    /**
     * Default guest columns shared by the list and edit-table dialog.
     *
     * @return list<array<string, mixed>>
     */
    private static function guest_columns(): array
    {
        $guest_columns = AdminLabels::guest_columns();
        return array(self::column('id', $guest_columns['id'], 80, \false, \false, \false), self::column('guest', $guest_columns['guest'], 280, \true, \true), self::column('phone', $guest_columns['phone'], 160), self::column('email', $guest_columns['email'], 240), self::column('country', $guest_columns['nationality'], 160), self::column('notes', $guest_columns['note'], 80, \false, \false, \true), self::column('total_stays', $guest_columns['totalStays'], 160, \true), self::column('total_nights', $guest_columns['totalNights'], 160, \true, \false, \false), self::column('total_spend', $guest_columns['totalSpend'], 160, \true), self::column('first_stay', $guest_columns['firstStay'], 160, \true, \false, \false), self::column('last_stay', $guest_columns['lastStay'], 160, \true), self::column('cancelled_bookings', $guest_columns['cancelledBookings'], 180, \false, \false, \false), self::column('created_at', $guest_columns['created'], 160, \true, \false, \false));
    }
    /**
     * Default booking columns shared by the list and edit-table dialog.
     *
     * @return list<array<string, mixed>>
     */
    private static function booking_columns(): array
    {
        $labels = BookingsLabels::columns();
        return array(self::column('guest', $labels['booking'], 280, \true, \true), self::column('stay', $labels['stay'], 160, \true), self::column('accommodation', $labels['accommodation'], 200), self::column('guests', $labels['occupancy'], 120), self::column('status', $labels['status'], 160, \true), self::column('payment', $labels['payment'], 200, \true), self::column('total', $labels['total'], 120, \true), self::column('source', $labels['source'], 120), self::column('created_at', $labels['created_at'], 160, \true, \false, \false));
    }
    /**
     * Rate plan columns registered with the shared edit-table flow.
     *
     * @return list<array<string, mixed>>
     */
    private static function rate_plan_columns(): array
    {
        $labels = RatePlanLabels::columns();
        return array(self::column('name', $labels['name'], 280, \true, \true), self::column('type', $labels['type'], 120, \true), self::column('formula', $labels['formula'], 200), self::column('policy', $labels['policy'], 200, \true), self::column('status', $labels['status'], 120, \true), self::column('visibility', $labels['visibility'], 120));
    }
    /**
     * Booking policy base widths use 40px steps; the table owns its action column.
     *
     * @return list<array<string, mixed>>
     */
    private static function booking_policy_columns(): array
    {
        $labels = BookingPolicyLabels::columns();
        return array(self::column('name', $labels['name'], 200, \true, \true), self::column('deposit', $labels['deposit'], 160), self::column('balance', $labels['balance'], 200), self::column('free', $labels['free'], 160), self::column('late', $labels['late'], 160));
    }
    /**
     * Normalize all page column settings while preserving saved visibility/order for known columns.
     *
     * @param mixed $settings Raw settings value.
     * @return array<string, list<array<string, mixed>>>
     */
    public static function normalize($settings): array
    {
        $defaults = self::defaults();
        if (!\is_array($settings)) {
            return $defaults;
        }
        $normalized = array();
        foreach ($defaults as $page => $default_columns) {
            $saved_columns = isset($settings[$page]) && \is_array($settings[$page]) ? $settings[$page] : array();
            $saved_columns = self::normalize_saved_columns_for_page($page, $saved_columns);
            $normalized[$page] = self::merge_page_columns($default_columns, $saved_columns);
        }
        return \AmeliaStay\Infrastructure\WP\Options\PluginSettingsStore::with_retained_columns($normalized);
    }
    /**
     * Only the pages registered on this blog: a saved layout of a page no module registers now
     * stays stored ({@see PluginSettingsStore::with_retained_columns()}) but is not output.
     *
     * @param array<string, mixed> $pages Normalized page column settings.
     * @return array<string, list<array<string, mixed>>>
     */
    public static function registered_pages(array $pages): array
    {
        /** Registered pages only. @var array<string, list<array<string, mixed>>> $registered */
        $registered = \array_intersect_key($pages, self::defaults());
        return $registered;
    }
    /**
     * Sanitize client-provided columns for one page.
     *
     * @param string $page    Page key.
     * @param mixed  $columns Raw column list.
     * @return list<array<string, mixed>>
     */
    public static function sanitize_page_columns(string $page, $columns): array
    {
        $defaults = self::defaults();
        if (!isset($defaults[$page]) || !\is_array($columns)) {
            return $defaults[$page] ?? array();
        }
        return self::merge_page_columns($defaults[$page], $columns);
    }
    /**
     * Create one default column.
     *
     * @param string $prop     Column property key.
     * @param string $label    Column label.
     * @param int    $width    Column width.
     * @param bool   $sortable Whether column can be sorted.
     * @param bool   $required Whether column must stay visible.
     * @param bool   $visible  Default visibility.
     * @return array<string, mixed>
     */
    public static function column(string $prop, string $label, int $width, bool $sortable = \false, bool $required = \false, bool $visible = \true): array
    {
        $column = array('prop' => $prop, 'visible' => $visible, 'width' => $width, 'label' => $label, 'sortable' => $sortable);
        if ($required) {
            $column['required'] = \true;
        }
        return $column;
    }
    /**
     * Merge saved columns into defaults by prop.
     *
     * @param list<array<string, mixed>> $default_columns Default columns.
     * @param array<mixed>               $saved_columns   Saved/client columns.
     * @return list<array<string, mixed>>
     */
    private static function merge_page_columns(array $default_columns, array $saved_columns): array
    {
        $defaults_by_prop = \array_column($default_columns, null, 'prop');
        $merged = array();
        $merged_prop = array();
        foreach ($saved_columns as $column) {
            if (!\is_array($column) || !isset($column['prop'])) {
                continue;
            }
            $prop = (string) $column['prop'];
            if (isset($defaults_by_prop[$prop]) && !isset($merged_prop[$prop])) {
                $merged[] = self::sanitize_column(\array_merge($defaults_by_prop[$prop], $column, array('prop' => $prop)), $defaults_by_prop[$prop]);
                $merged_prop[$prop] = \true;
            }
        }
        return self::append_missing_defaults($merged, $merged_prop, $default_columns);
    }
    /**
     * Normalize saved columns for page-specific schema migrations.
     *
     * @param string       $page          Page key.
     * @param array<mixed> $saved_columns Saved/client columns.
     * @return array<mixed>
     */
    private static function normalize_saved_columns_for_page(string $page, array $saved_columns): array
    {
        if ('bookingsPage' === $page) {
            return \AmeliaStay\Infrastructure\WP\Options\PluginBookingColumnMigration::migrate($saved_columns);
        }
        if ('financeTaxesPage' === $page) {
            return self::finance_tax_visibility_migration_columns($saved_columns);
        }
        return $saved_columns;
    }
    /**
     * Preserve visibility from the previous tax table while splitting name columns.
     *
     * @param array<mixed> $saved_columns Saved/client columns.
     * @return array<mixed>
     */
    private static function finance_tax_visibility_migration_columns(array $saved_columns): array
    {
        $migrated = array();
        foreach ($saved_columns as $column) {
            if (!\is_array($column) || !isset($column['prop'])) {
                continue;
            }
            $prop = (string) $column['prop'];
            if ('name' === $prop) {
                $column['prop'] = 'public_title';
            }
            $migrated[] = $column;
        }
        return $migrated;
    }
    /**
     * Append default columns that were not present in saved/client input.
     *
     * @param list<array<string, mixed>> $merged          Merged columns.
     * @param array<string, true>        $merged_prop     Props already merged.
     * @param list<array<string, mixed>> $default_columns Default columns.
     * @return list<array<string, mixed>>
     */
    private static function append_missing_defaults(array $merged, array $merged_prop, array $default_columns): array
    {
        foreach ($default_columns as $default_column) {
            $prop = (string) $default_column['prop'];
            if (!isset($merged_prop[$prop])) {
                $merged[] = self::sanitize_column($default_column, $default_column);
            }
        }
        return $merged;
    }
    /**
     * Sanitize one table column shape.
     *
     * @param array<string, mixed> $column         Raw merged column.
     * @param array<string, mixed> $default_column Default column.
     * @return array<string, mixed>
     */
    private static function sanitize_column(array $column, array $default_column): array
    {
        $required = \AmeliaStay\Infrastructure\WP\Options\PluginSettingsNormalizer::coerce_bool($column['required'] ?? $default_column['required'] ?? \false);
        return array_filter(array('prop' => \sanitize_key((string) ($column['prop'] ?? $default_column['prop'] ?? '')), 'visible' => $required ? \true : \AmeliaStay\Infrastructure\WP\Options\PluginSettingsNormalizer::coerce_bool($column['visible'] ?? $default_column['visible'] ?? \true), 'width' => self::sanitize_width($default_column['width'] ?? 160), 'label' => \sanitize_text_field((string) ($default_column['label'] ?? $column['label'] ?? '')), 'sortable' => \AmeliaStay\Infrastructure\WP\Options\PluginSettingsNormalizer::coerce_bool($default_column['sortable'] ?? $column['sortable'] ?? \false), 'required' => $required, 'showLabel' => isset($column['showLabel']) ? \AmeliaStay\Infrastructure\WP\Options\PluginSettingsNormalizer::coerce_bool($column['showLabel']) : null), static fn($value): bool => null !== $value);
    }
    /**
     * Sanitize width with a small lower bound for usable columns.
     *
     * @param mixed $width Raw width.
     */
    private static function sanitize_width($width): int
    {
        return max(40, \absint($width));
    }
}
