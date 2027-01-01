<?php

/**
 * WordPress $wpdb implementation of NightlyRateRepositoryInterface.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\Persistence\RatePlan;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\Persistence\WpdbTransactionManager;
use AmeliaStay\Domain\Exception\PricingException;
use AmeliaStay\Domain\RatePlan\Entity\NightlyRate;
use AmeliaStay\Domain\RatePlan\Repository\NightlyRateCollection;
use AmeliaStay\Domain\RatePlan\Repository\NightlyRateRepositoryInterface;
use AmeliaStay\Domain\Shared\ValueObject\DateRange;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
/**
 * Persists nightly rates to `amst_nightly_rates`.
 */
final class WpdbNightlyRateRepository implements NightlyRateRepositoryInterface
{
    /**
     * Accommodation types with a stored rate on an eligible plan from the given night.
     *
     * @param EntityId           $property_id Property.
     * @param int[]              $accommodation_type_ids Active types.
     * @param int[]              $rate_plan_ids Eligible plans.
     * @param \DateTimeImmutable $from First eligible night in property time.
     * @return list<int>
     * @throws PricingException When the query fails.
     */
    public function accommodation_type_ids_with_rates(EntityId $property_id, array $accommodation_type_ids, array $rate_plan_ids, \DateTimeImmutable $from): array
    {
        if (array() === $accommodation_type_ids || array() === $rate_plan_ids) {
            return array();
        }
        $wpdb = $this->wpdb;
        $ids = $wpdb->get_col($wpdb->prepare('SELECT DISTINCT accommodation_type_id FROM %i WHERE property_id = %d AND date >= %s AND accommodation_type_id IN (', $this->nightly_rates_table(), $property_id->to_int(), $from->format('Y-m-d')) . \implode(',', \array_map('intval', $accommodation_type_ids)) . ') AND rate_plan_id IN (' . \implode(',', \array_map('intval', $rate_plan_ids)) . ') ORDER BY accommodation_type_id ASC');
        if ('' !== $wpdb->last_error) {
            throw new PricingException('Nightly rate query failed.', 'ameliastay_rate_plan_invalid_field', 500);
        }
        return \array_values(\array_map('intval', $ids));
    }
    /**
     * Replace an explicitly selected override or restore target.
     *
     * @param NightlyRate $rate Validated nightly row.
     */
    public function save_override(NightlyRate $rate): void
    {
        (new \AmeliaStay\Infrastructure\Persistence\RatePlan\WpdbNightlyOverrideWriter($this->wpdb))->save_override($rate);
    }
    /**
     * Maximum rows per batch in bulk upsert.
     *
     * @var int
     */
    private const BATCH_SIZE = 100;
    /**
     * WordPress database abstraction (or test double).
     *
     * @var object
     */
    private $wpdb;
    /**
     * Constructor.
     *
     * @param object $wpdb Database object.
     */
    public function __construct(object $wpdb)
    {
        $this->wpdb = $wpdb;
    }
    /**
     * Get the rate grid for a property and date range.
     *
     * Returns structured data: [accommodation_type_id => [date => [rate_plan_id => {amount, amount_adjusted}]]].
     *
     * @param EntityId   $property_id   Property id.
     * @param DateRange  $range         Date range (max 90 days).
     * @param int[]|null $accommodation_type_ids Optional accommodation type id filter.
     * @param int[]|null $rate_plan_ids Optional rate plan id filter.
     *
     * @return array<int, array<string, array<int, array{amount: string, amount_adjusted: string}>>>
     */
    public function find_grid(EntityId $property_id, DateRange $range, ?array $accommodation_type_ids = null, ?array $rate_plan_ids = null): array
    {
        $rows = $this->query_grid_rows($property_id, $range, $accommodation_type_ids, $rate_plan_ids);
        return \is_array($rows) ? $this->assemble_grid($rows) : array();
    }
    /**
     * Bulk upsert nightly rates.
     *
     * Uses INSERT ... ON DUPLICATE KEY UPDATE on the unique (rate_plan_id, accommodation_type_id, date) key.
     *
     * @param NightlyRate[] $nightly_rates Array of nightly rate entities.
     *
     * @return int Number of affected rows.
     *
     * @throws PricingException When bulk upsert fails.
     */
    public function bulk_upsert(array $nightly_rates): int
    {
        if (array() === $nightly_rates) {
            return 0;
        }
        $wpdb = $this->wpdb;
        $table = $this->nightly_rates_table();
        $transactions = new WpdbTransactionManager($wpdb);
        $transactions->begin();
        try {
            $total_affected = 0;
            $batches = \array_chunk($nightly_rates, self::BATCH_SIZE);
            foreach ($batches as $batch) {
                $total_affected += $this->upsert_batch($batch, $table);
            }
            $transactions->commit();
            return $total_affected;
        } catch (PricingException $e) {
            $transactions->rollback();
            throw $e;
        } catch (\Throwable $e) {
            $transactions->rollback();
            throw new PricingException('Bulk rate upsert failed.', 'ameliastay_rate_plan_invalid_field', 500);
        }
    }
    /**
     * {@inheritDoc}
     *
     * @param EntityId  $property_id    Property id.
     * @param EntityId  $rate_plan_id   Rate plan id (usually parent).
     * @param DateRange $range          Inclusive date range.
     * @param int[]     $accommodation_type_ids  Accommodation type filter; empty = all.
     *
     * @return NightlyRateCollection
     *
     * @throws PricingException When the query fails.
     */
    public function find_for_plan_in_range(EntityId $property_id, EntityId $rate_plan_id, DateRange $range, array $accommodation_type_ids = array()): NightlyRateCollection
    {
        $rows = $this->query_nightly_rows_for_plan_range($property_id, $rate_plan_id, $range, $accommodation_type_ids);
        return $this->hydrate_nightly_rate_collection($rows);
    }
    /**
     * Raw rows for one plan and date span (optional accommodation type filter).
     *
     * @param EntityId  $property_id   Property id.
     * @param EntityId  $rate_plan_id  Rate plan id.
     * @param DateRange $range         Inclusive date range.
     * @param int[]     $accommodation_type_ids Accommodation type ids or empty for all.
     *
     * @return array<int, array<string, mixed>>
     *
     * @throws PricingException When the query fails.
     */
    private function query_nightly_rows_for_plan_range(EntityId $property_id, EntityId $rate_plan_id, DateRange $range, array $accommodation_type_ids): array
    {
        $wpdb = $this->wpdb;
        $table = $this->nightly_rates_table();
        $start = $range->start()->format('Y-m-d');
        $end = $range->end()->format('Y-m-d');
        if (array() !== $accommodation_type_ids) {
            $rows = $wpdb->get_results($wpdb->prepare('SELECT * FROM %i WHERE property_id = %d AND rate_plan_id = %d AND date >= %s AND date <= %s AND accommodation_type_id IN (', $table, $property_id->to_int(), $rate_plan_id->to_int(), $start, $end) . \implode(',', \array_map('intval', $accommodation_type_ids)) . ') ORDER BY accommodation_type_id ASC, date ASC', \ARRAY_A);
        } else {
            $rows = $wpdb->get_results($wpdb->prepare('SELECT * FROM %i WHERE property_id = %d AND rate_plan_id = %d AND date >= %s AND date <= %s ORDER BY accommodation_type_id ASC, date ASC', $table, $property_id->to_int(), $rate_plan_id->to_int(), $start, $end), \ARRAY_A);
        }
        if ('' !== $wpdb->last_error) {
            throw new PricingException('Nightly rate query failed.', 'ameliastay_rate_plan_invalid_field', 500);
        }
        return \is_array($rows) ? $rows : array();
    }
    /**
     * Map raw rows to nightly rate entities.
     *
     * @param array<int, array<string, mixed>> $rows Raw database rows.
     */
    private function hydrate_nightly_rate_collection(array $rows): NightlyRateCollection
    {
        $items = array();
        foreach ($rows as $row) {
            if (\is_array($row)) {
                $items[] = NightlyRate::reconstitute($row);
            }
        }
        return new NightlyRateCollection($items);
    }
    /**
     * {@inheritDoc}
     *
     * @param EntityId  $property_id    Property id.
     * @param EntityId  $rate_plan_id   Rate plan id.
     * @param DateRange $range          Inclusive date range.
     * @param int[]     $accommodation_type_ids  Accommodation type filter; empty = all.
     *
     * @throws PricingException When the delete query fails.
     */
    public function delete_non_override_for_plan_in_range(EntityId $property_id, EntityId $rate_plan_id, DateRange $range, array $accommodation_type_ids = array()): int
    {
        $wpdb = $this->wpdb;
        $table = $this->nightly_rates_table();
        $start = $range->start()->format('Y-m-d');
        $end = $range->end()->format('Y-m-d');
        if (array() !== $accommodation_type_ids) {
            $result = $wpdb->query($wpdb->prepare('DELETE FROM %i WHERE property_id = %d AND rate_plan_id = %d AND date >= %s AND date <= %s AND is_override = 0 AND accommodation_type_id IN (', $table, $property_id->to_int(), $rate_plan_id->to_int(), $start, $end) . \implode(',', \array_map('intval', $accommodation_type_ids)) . ')');
        } else {
            $result = $wpdb->query($wpdb->prepare('DELETE FROM %i WHERE property_id = %d AND rate_plan_id = %d AND date >= %s AND date <= %s AND is_override = 0', $table, $property_id->to_int(), $rate_plan_id->to_int(), $start, $end));
        }
        if (\false === $result) {
            throw new PricingException('Nightly rate write query failed.', 'ameliastay_rate_plan_invalid_field', 500);
        }
        return (int) $result;
    }
    /**
     * Execute the grid query with optional filters.
     *
     * @param EntityId   $property_id   Property id.
     * @param DateRange  $range         Date range.
     * @param int[]|null $accommodation_type_ids Optional accommodation type filter.
     * @param int[]|null $rate_plan_ids Optional rate plan filter.
     *
     * @return array<int, array<string, mixed>>|null
     */
    private function query_grid_rows(EntityId $property_id, DateRange $range, ?array $accommodation_type_ids, ?array $rate_plan_ids)
    {
        $wpdb = $this->wpdb;
        $table = $this->nightly_rates_table();
        $start_date = $range->start()->format('Y-m-d');
        $end_date = $range->end()->format('Y-m-d');
        $has_rt = null !== $accommodation_type_ids && array() !== $accommodation_type_ids;
        $has_rp = null !== $rate_plan_ids && array() !== $rate_plan_ids;
        if ($has_rt && $has_rp) {
            return $this->query_grid_both_filters($wpdb, $table, $property_id, $start_date, $end_date, $accommodation_type_ids, $rate_plan_ids);
        }
        if ($has_rt) {
            return $this->query_grid_rt_filter($wpdb, $table, $property_id, $start_date, $end_date, $accommodation_type_ids);
        }
        if ($has_rp) {
            return $this->query_grid_rp_filter($wpdb, $table, $property_id, $start_date, $end_date, $rate_plan_ids);
        }
        return $wpdb->get_results($wpdb->prepare('SELECT nr.accommodation_type_id, nr.date, nr.rate_plan_id, nr.amount_cents, nr.amount_adjusted_cents FROM %i nr WHERE nr.property_id = %d AND nr.date >= %s AND nr.date <= %s ORDER BY nr.accommodation_type_id ASC, nr.date ASC, nr.rate_plan_id ASC', $table, $property_id->to_int(), $start_date, $end_date), \ARRAY_A);
    }
    /**
     * Grid query filtered by both accommodation type and rate plan.
     *
     * @param object   $wpdb          Database.
     * @param string   $table         Table name.
     * @param EntityId $property_id   Property.
     * @param string   $start_date    Start date.
     * @param string   $end_date      End date.
     * @param int[]    $accommodation_type_ids Accommodation type ids.
     * @param int[]    $rate_plan_ids Rate plan ids.
     *
     * @return array<int, array<string, mixed>>|null
     */
    private function query_grid_both_filters(object $wpdb, string $table, EntityId $property_id, string $start_date, string $end_date, array $accommodation_type_ids, array $rate_plan_ids)
    {
        return $wpdb->get_results($wpdb->prepare('SELECT nr.accommodation_type_id, nr.date, nr.rate_plan_id, nr.amount_cents, nr.amount_adjusted_cents FROM %i nr WHERE nr.property_id = %d AND nr.date >= %s AND nr.date <= %s AND nr.accommodation_type_id IN (', $table, $property_id->to_int(), $start_date, $end_date) . \implode(',', \array_map('intval', $accommodation_type_ids)) . ') AND nr.rate_plan_id IN (' . \implode(',', \array_map('intval', $rate_plan_ids)) . ') ORDER BY nr.accommodation_type_id ASC, nr.date ASC, nr.rate_plan_id ASC', \ARRAY_A);
    }
    /**
     * Grid query filtered by accommodation type only.
     *
     * @param object   $wpdb          Database.
     * @param string   $table         Table name.
     * @param EntityId $property_id   Property.
     * @param string   $start_date    Start date.
     * @param string   $end_date      End date.
     * @param int[]    $accommodation_type_ids Accommodation type ids.
     *
     * @return array<int, array<string, mixed>>|null
     */
    private function query_grid_rt_filter(object $wpdb, string $table, EntityId $property_id, string $start_date, string $end_date, array $accommodation_type_ids)
    {
        return $wpdb->get_results($wpdb->prepare('SELECT nr.accommodation_type_id, nr.date, nr.rate_plan_id, nr.amount_cents, nr.amount_adjusted_cents FROM %i nr WHERE nr.property_id = %d AND nr.date >= %s AND nr.date <= %s AND nr.accommodation_type_id IN (', $table, $property_id->to_int(), $start_date, $end_date) . \implode(',', \array_map('intval', $accommodation_type_ids)) . ') ORDER BY nr.accommodation_type_id ASC, nr.date ASC, nr.rate_plan_id ASC', \ARRAY_A);
    }
    /**
     * Grid query filtered by rate plan only.
     *
     * @param object   $wpdb          Database.
     * @param string   $table         Table name.
     * @param EntityId $property_id   Property.
     * @param string   $start_date    Start date.
     * @param string   $end_date      End date.
     * @param int[]    $rate_plan_ids Rate plan ids.
     *
     * @return array<int, array<string, mixed>>|null
     */
    private function query_grid_rp_filter(object $wpdb, string $table, EntityId $property_id, string $start_date, string $end_date, array $rate_plan_ids)
    {
        return $wpdb->get_results($wpdb->prepare('SELECT nr.accommodation_type_id, nr.date, nr.rate_plan_id, nr.amount_cents, nr.amount_adjusted_cents FROM %i nr WHERE nr.property_id = %d AND nr.date >= %s AND nr.date <= %s AND nr.rate_plan_id IN (', $table, $property_id->to_int(), $start_date, $end_date) . \implode(',', \array_map('intval', $rate_plan_ids)) . ') ORDER BY nr.accommodation_type_id ASC, nr.date ASC, nr.rate_plan_id ASC', \ARRAY_A);
    }
    /**
     * Assemble flat rows into a nested grid structure.
     *
     * @param array<int, array<string, mixed>> $rows DB rows.
     *
     * @return array<int, array<string, array<int, array{amount: string, amount_adjusted: string}>>>
     */
    private function assemble_grid(array $rows): array
    {
        $grid = array();
        foreach ($rows as $row) {
            if (!\is_array($row)) {
                continue;
            }
            $rt_id = (int) $row['accommodation_type_id'];
            $date = (string) $row['date'];
            $rp_id = (int) $row['rate_plan_id'];
            if (!isset($grid[$rt_id])) {
                $grid[$rt_id] = array();
            }
            if (!isset($grid[$rt_id][$date])) {
                $grid[$rt_id][$date] = array();
            }
            $grid[$rt_id][$date][$rp_id] = array('amount' => self::minor_units_to_decimal_string((int) $row['amount_cents']), 'amount_adjusted' => self::minor_units_to_decimal_string((int) $row['amount_adjusted_cents']));
        }
        return $grid;
    }
    /**
     * Upsert a batch of nightly rates.
     *
     * @param NightlyRate[] $batch Nightly rates.
     * @param string        $table Table name.
     *
     * @return int Affected rows.
     *
     * @throws PricingException When the upsert query fails.
     */
    private function upsert_batch(array $batch, string $table): int
    {
        $wpdb = $this->wpdb;
        $prepared_rows = array();
        foreach ($batch as $rate) {
            $row = $rate->to_array();
            $is_override = isset($row['is_override']) ? (int) $row['is_override'] : 0;
            $prepared_rows[] = $wpdb->prepare('(%d, %d, %d, %s, %d, %d, %s, %d, %s, %s)', (int) $row['property_id'], (int) $row['rate_plan_id'], (int) $row['accommodation_type_id'], (string) $row['date'], (int) $row['amount_cents'], (int) $row['amount_adjusted_cents'], (string) $row['currency'], $is_override, (string) $row['created_at'], (string) $row['updated_at']);
        }
        $result = $wpdb->query($wpdb->prepare('INSERT INTO %i (property_id, rate_plan_id, accommodation_type_id, date, amount_cents, amount_adjusted_cents, currency, is_override, created_at, updated_at) VALUES ', $table) . \implode(', ', $prepared_rows) . ' ON DUPLICATE KEY UPDATE amount_cents = IF(is_override = 1, amount_cents, VALUES(amount_cents)), amount_adjusted_cents = IF(is_override = 1, amount_adjusted_cents, VALUES(amount_adjusted_cents)), currency = IF(is_override = 1, currency, VALUES(currency)), is_override = IF(is_override = 1, 1, VALUES(is_override)), updated_at = VALUES(updated_at)');
        if (\false === $result) {
            throw new PricingException('Nightly rate write query failed.', 'ameliastay_rate_plan_invalid_field', 500);
        }
        return $result;
    }
    /**
     * Nightly rates table name.
     */
    private function nightly_rates_table(): string
    {
        return $this->wpdb->prefix . 'amst_nightly_rates';
    }
    /**
     * Convert minor units to a decimal amount string.
     *
     * @param int $amount_cents Amount in minor units.
     *
     * @return string
     */
    private static function minor_units_to_decimal_string(int $amount_cents): string
    {
        return \number_format($amount_cents / 100, 2, '.', '');
    }
}
