<?php

/**
 * Transactional sort_order updates for accommodation types under a property.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Persistence\AccommodationType;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\AccommodationTypeException;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
use AmeliaStay\Domain\Shared\ValueObject\LifecycleStatus;
/**
 * Encapsulates reorder validation and persistence to keep WpdbAccommodationTypeRepository lean.
 */
final class AccommodationTypeReorder
{
    /**
     * Reassigns sort_order to match the given id order.
     *
     * @param object   $wpdb              Global `$wpdb` (tests may pass a stub object).
     * @param string   $accommodation_types_table  `amst_accommodation_types` name.
     * @param EntityId $property_id       Property id.
     * @param int[]    $ordered_ids       Accommodation type ids in desired order.
     *
     * @return void
     *
     * @throws AccommodationTypeException When the payload is invalid or the update fails.
     */
    public static function apply(object $wpdb, string $accommodation_types_table, EntityId $property_id, array $ordered_ids): void
    {
        $ints = self::normalize_reorder_ids($ordered_ids);
        if (\false === $wpdb->query('START TRANSACTION')) {
            throw new AccommodationTypeException(\esc_html__('Could not start a database transaction for accommodation type reordering.', 'amelia-stay'), 'ameliastay_accommodation_type_invalid_field', 500);
        }
        try {
            self::assert_reorder_ids_belong_to_property($wpdb, $accommodation_types_table, $property_id, $ints);
            self::persist_reorder_sort_orders($wpdb, $accommodation_types_table, $property_id, $ints);
        } catch (\Throwable $e) {
            self::rollback_after_error($wpdb, $e);
        }
        if (\false === $wpdb->query('COMMIT')) {
            $rollback_res = $wpdb->query('ROLLBACK');
            if (\false === $rollback_res) {
                throw new AccommodationTypeException(\esc_html__('Could not complete accommodation type reordering (commit failed) and recovery rollback failed.', 'amelia-stay'), 'ameliastay_accommodation_type_invalid_field', 500);
            }
            throw new AccommodationTypeException(\esc_html__('Could not complete accommodation type reordering (commit failed).', 'amelia-stay'), 'ameliastay_accommodation_type_invalid_field', 500);
        }
    }
    /**
     * Coerces and validates the id list for reordering.
     *
     * @param int[] $ordered_ids Raw ids.
     *
     * @return int[]
     *
     * @throws AccommodationTypeException When the payload is invalid.
     */
    private static function normalize_reorder_ids(array $ordered_ids): array
    {
        $ordered_ids = \array_values($ordered_ids);
        if (array() === $ordered_ids) {
            throw new AccommodationTypeException(\esc_html__('Reorder requires at least one accommodation type id.', 'amelia-stay'), 'ameliastay_accommodation_type_invalid_field', 422, array('field' => 'ids'));
        }
        $ints = array();
        foreach ($ordered_ids as $raw) {
            $ints[] = (int) $raw;
        }
        if (\count(\array_unique($ints)) !== \count($ints)) {
            throw new AccommodationTypeException(\esc_html__('Duplicate accommodation type ids in reorder payload.', 'amelia-stay'), 'ameliastay_accommodation_type_invalid_field', 422, array('field' => 'ids'));
        }
        foreach ($ints as $id) {
            if ($id < 1) {
                throw new AccommodationTypeException(\esc_html__('Invalid accommodation type id in reorder payload.', 'amelia-stay'), 'ameliastay_accommodation_type_invalid_field', 422, array('field' => 'ids'));
            }
        }
        return $ints;
    }
    /**
     * Ensures the payload is exactly the set of non-deleted accommodation type ids for the property
     * (must be called with rows locked, e.g. `SELECT ... FOR UPDATE` under an open transaction).
     *
     * @param object   $wpdb              Global `$wpdb` (tests may pass a stub object).
     * @param string   $accommodation_types_table  `amst_accommodation_types` name.
     * @param EntityId $property_id       Property id.
     * @param int[]    $ints              Accommodation type ids.
     *
     * @return void
     *
     * @throws AccommodationTypeException When any id is not owned.
     */
    private static function assert_reorder_ids_belong_to_property(object $wpdb, string $accommodation_types_table, EntityId $property_id, array $ints): void
    {
        if (array() === $ints) {
            return;
        }
        $rows = $wpdb->get_col($wpdb->prepare('SELECT id FROM %i WHERE property_id = %d AND deleted_at IS NULL AND status != %s FOR UPDATE', $accommodation_types_table, $property_id->to_int(), LifecycleStatus::Deleted()->value));
        if (!\is_array($rows)) {
            $rows = array();
        }
        $all_ids = array();
        foreach ($rows as $row_id) {
            $all_ids[] = (int) $row_id;
        }
        \sort($all_ids, \SORT_NUMERIC);
        $sorted_payload = $ints;
        \sort($sorted_payload, \SORT_NUMERIC);
        if ($all_ids !== $sorted_payload) {
            throw new AccommodationTypeException(\esc_html__('Reorder must list every non-deleted accommodation type for this property exactly once.', 'amelia-stay'), 'ameliastay_accommodation_type_invalid_field', 422, array('field' => 'ids'));
        }
    }
    /**
     * Updates sort_order in a transaction, one row per id in order.
     *
     * @param object   $wpdb              Global `$wpdb` (tests may pass a stub object).
     * @param string   $accommodation_types_table  `amst_accommodation_types` name.
     * @param EntityId $property_id       Property id.
     * @param int[]    $ints              Ordered accommodation type ids.
     *
     * @return void
     *
     * @throws AccommodationTypeException When an update step fails. Caller has already opened the transaction and locked rows in {@see self::assert_reorder_ids_belong_to_property()}.
     */
    private static function persist_reorder_sort_orders(object $wpdb, string $accommodation_types_table, EntityId $property_id, array $ints): void
    {
        $now = \current_time('mysql', \true);
        foreach ($ints as $index => $accommodation_type_id) {
            $ok = $wpdb->update($accommodation_types_table, array('sort_order' => $index + 1, 'updated_at' => $now), array('id' => $accommodation_type_id, 'property_id' => $property_id->to_int()), array('%d', '%s'), array('%d', '%d'));
            if (\false === $ok) {
                throw new AccommodationTypeException(\esc_html__('Could not reorder accommodation types.', 'amelia-stay'), 'ameliastay_accommodation_type_invalid_field', 500);
            }
        }
    }
    /**
     * Rolls back and rethrows a domain error; non-domain errors are wrapped with debug context in `data` (not previous).
     *
     * @param object     $wpdb Global `$wpdb` (tests may pass a stub object).
     * @param \Throwable $e    Error that triggered rollback.
     *
     * @return void
     *
     * @throws AccommodationTypeException Always, or rethrows the same `AccommodationTypeException` instance.
     */
    private static function rollback_after_error(object $wpdb, \Throwable $e): void
    {
        $context = self::error_context($e);
        $rb = $wpdb->query('ROLLBACK');
        if (\false === $rb) {
            throw new AccommodationTypeException(\esc_html__('Could not reorder accommodation types; database rollback also failed.', 'amelia-stay'), 'ameliastay_accommodation_type_invalid_field', 500, array('previous_message' => \esc_html($context['previous_message']), 'previous_trace' => \esc_html($context['previous_trace'])), null);
        }
        if ($e instanceof AccommodationTypeException) {
            throw $e;
        }
        throw new AccommodationTypeException(\esc_html__('Could not reorder accommodation types.', 'amelia-stay'), 'ameliastay_accommodation_type_invalid_field', 500, array('previous_message' => \esc_html($context['previous_message']), 'previous_trace' => \esc_html($context['previous_trace'])), null);
    }
    /**
     * Sanitized debug context (strings only) for exception payloads.
     *
     * @param \Throwable $e Thrown from sort_order updates or revalidation.
     *
     * @return array{previous_message: string, previous_trace: string}
     */
    private static function error_context(\Throwable $e): array
    {
        return array('previous_message' => \sanitize_text_field($e->getMessage()), 'previous_trace' => \sanitize_textarea_field($e->getTraceAsString()));
    }
}
