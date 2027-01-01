<?php

/**
 * Batched pricing source queries.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Persistence\RatePlan;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\PricingException;
use AmeliaStay\Infrastructure\Persistence\WpdbTransactionManager;
use AmeliaStay\Domain\RatePlan\Repository\PricingSnapshotRepositoryInterface;
use AmeliaStay\Domain\Shared\ValueObject\DateRange;
/**
 * A conservative snapshot includes every plan/type in the selected property.
 */
final class WpdbPricingSnapshotRepository implements PricingSnapshotRepositoryInterface
{
    /**
     * @var object
     */
    private object $wpdb;
    /**
     * Constructor.
     *
     * @param object $wpdb Database connection.
     */
    public function __construct(object $wpdb)
    {
        $this->wpdb = $wpdb;
    }
    /**
     * Read consistent sources without locking, or current rows under the mutation lock.
     *
     * @param int            $property_id Property scope.
     * @param DateRange|null $range Inclusive dates.
     * @param bool           $for_update Whether this is a mutation read.
     * @return array<string, mixed>
     * @throws \Throwable When property or a query is unavailable.
     */
    public function read(int $property_id, ?DateRange $range, bool $for_update = \false): array
    {
        $transactions = new WpdbTransactionManager($this->wpdb);
        if ($for_update) {
            $transactions->begin();
        } else {
            $transactions->begin_snapshot();
        }
        try {
            if ($for_update) {
                (new \AmeliaStay\Infrastructure\Persistence\RatePlan\WpdbPricingOperationRepository($this->wpdb))->lock($property_id);
            }
            $result = $this->load($property_id, $range, $for_update);
            $transactions->commit();
            return $result;
        } catch (\Throwable $error) {
            $transactions->rollback();
            throw $error;
        }
    }
    /**
     * Load source rows using the selected consistency mode.
     *
     * @param int            $property_id Property scope.
     * @param DateRange|null $range Dates.
     * @param bool           $for_update Lock current rows.
     * @return array<string, mixed>
     * @throws PricingException On a missing property.
     */
    private function load(int $property_id, ?DateRange $range, bool $for_update): array
    {
        $wpdb = $this->wpdb;
        if ($for_update) {
            $property = $wpdb->get_row($wpdb->prepare('SELECT id, base_currency, timezone, status FROM %i WHERE id = %d AND status != %s FOR UPDATE', $wpdb->prefix . 'amst_properties', $property_id, 'deleted'), \ARRAY_A);
        } else {
            $property = $wpdb->get_row($wpdb->prepare('SELECT id, base_currency, timezone, status FROM %i WHERE id = %d AND status != %s', $wpdb->prefix . 'amst_properties', $property_id, 'deleted'), \ARRAY_A);
        }
        $this->assert_query();
        if (!is_array($property)) {
            throw new PricingException(esc_html__('Property not found.', 'amelia-stay'), 'ameliastay_property_not_found', 404);
        }
        return array('property' => $property, 'plans' => $this->plans($property_id, $for_update), 'types' => $this->rows('accommodation_types', $property_id, $for_update), 'rates' => $this->rows('nightly_rates', $property_id, $for_update, $range, 'date'), 'restrictions' => $this->rows('restrictions', $property_id, $for_update, $range, 'stay_date'));
    }
    /**
     * Plan rows with the columns core owns; a module's plan setting is no pricing source.
     *
     * @param int  $property_id Property id.
     * @param bool $for_update  Lock current rows.
     * @return array<int, array<string, mixed>>
     */
    private function plans(int $property_id, bool $for_update): array
    {
        $wpdb = $this->wpdb;
        $columns = \AmeliaStay\Infrastructure\Persistence\RatePlan\WpdbRatePlanRepository::core_columns();
        $table = $wpdb->prefix . 'amst_rate_plans';
        if ($for_update) {
            $rows = $wpdb->get_results('SELECT ' . esc_sql(implode(', ', $columns)) . $wpdb->prepare(' FROM %i WHERE property_id = %d ORDER BY id ASC FOR UPDATE', $table, $property_id), \ARRAY_A);
        } else {
            $rows = $wpdb->get_results('SELECT ' . esc_sql(implode(', ', $columns)) . $wpdb->prepare(' FROM %i WHERE property_id = %d ORDER BY id ASC', $table, $property_id), \ARRAY_A);
        }
        $this->assert_query();
        return is_array($rows) ? $rows : array();
    }
    /**
     * Read a property-owned table.
     *
     * @param string         $suffix Table suffix.
     * @param int            $property_id Property id.
     * @param bool           $for_update Lock current rows.
     * @param DateRange|null $range Date range.
     * @param string         $date_column Date column.
     * @return array<int, array<string, mixed>>
     */
    private function rows(string $suffix, int $property_id, bool $for_update, ?DateRange $range = null, string $date_column = 'date'): array
    {
        $wpdb = $this->wpdb;
        if (null === $range) {
            if ($for_update) {
                $rows = $wpdb->get_results($wpdb->prepare('SELECT * FROM %i WHERE property_id = %d ORDER BY id ASC FOR UPDATE', $wpdb->prefix . 'amst_' . $suffix, $property_id), \ARRAY_A);
            } else {
                $rows = $wpdb->get_results($wpdb->prepare('SELECT * FROM %i WHERE property_id = %d ORDER BY id ASC', $wpdb->prefix . 'amst_' . $suffix, $property_id), \ARRAY_A);
            }
        } elseif ($for_update) {
            $rows = $wpdb->get_results($wpdb->prepare('SELECT * FROM %i WHERE property_id = %d AND %i >= %s AND %i <= %s ORDER BY id ASC FOR UPDATE', $wpdb->prefix . 'amst_' . $suffix, $property_id, $date_column, $range->start()->format('Y-m-d'), $date_column, $range->end()->format('Y-m-d')), \ARRAY_A);
        } else {
            $rows = $wpdb->get_results($wpdb->prepare('SELECT * FROM %i WHERE property_id = %d AND %i >= %s AND %i <= %s ORDER BY id ASC', $wpdb->prefix . 'amst_' . $suffix, $property_id, $date_column, $range->start()->format('Y-m-d'), $date_column, $range->end()->format('Y-m-d')), \ARRAY_A);
        }
        $this->assert_query();
        return is_array($rows) ? $rows : array();
    }
    /**
     * Fail closed on database read errors.
     *
     * @throws PricingException On database error.
     */
    private function assert_query(): void
    {
        if ('' !== $this->wpdb->last_error) {
            throw new PricingException(esc_html__('Pricing data could not be loaded.', 'amelia-stay'), 'ameliastay_pricing_read_failed', 500);
        }
    }
}
