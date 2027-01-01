<?php

/**
 * WordPress $wpdb implementation of RestrictionRepositoryInterface.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\Persistence\Restriction;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\Persistence\DatabaseEngine;
use AmeliaStay\Infrastructure\Persistence\WpdbTransactionManager;
use AmeliaStay\Domain\Exception\RestrictionException;
use AmeliaStay\Domain\Restriction\Entity\Restriction;
use AmeliaStay\Domain\Restriction\Repository\RestrictionRepositoryInterface;
use DateTimeImmutable;
use DateTimeZone;
/**
 * Persists restrictions to `amst_restrictions`.
 */
final class WpdbRestrictionRepository implements RestrictionRepositoryInterface
{
    /**
     * WordPress database abstraction.
     *
     * @var object
     */
    private object $wpdb;
    /**
     * Row mapper.
     *
     * @var RestrictionMapper
     */
    private \AmeliaStay\Infrastructure\Persistence\Restriction\RestrictionMapper $mapper;
    /**
     * Constructor.
     *
     * @param object            $wpdb   wpdb or test double.
     * @param RestrictionMapper $mapper Mapper.
     */
    public function __construct(object $wpdb, \AmeliaStay\Infrastructure\Persistence\Restriction\RestrictionMapper $mapper)
    {
        $this->wpdb = $wpdb;
        $this->mapper = $mapper;
    }
    /**
     * Rows for evaluation: same accommodation type, stay_date in range, plan matches or is global.
     *
     * @param int               $property_id  Property id.
     * @param int               $accommodation_type_id Accommodation type id.
     * @param int               $rate_plan_id Rate plan id.
     * @param DateTimeImmutable $check_in     Inclusive start (date used).
     * @param DateTimeImmutable $check_out    Inclusive end through departure calendar day.
     *
     * @return Restriction[]
     */
    public function find_for_stay(int $property_id, int $accommodation_type_id, int $rate_plan_id, DateTimeImmutable $check_in, DateTimeImmutable $check_out): array
    {
        return (new \AmeliaStay\Infrastructure\Persistence\Restriction\WpdbEffectiveRestrictionQuery($this->wpdb))->read($property_id, $accommodation_type_id, $rate_plan_id, $check_in, $check_out);
    }
    /**
     * Effective restrictions of one accommodation type for several rate plans.
     *
     * @param int               $property_id           Property id.
     * @param int               $accommodation_type_id Accommodation type id.
     * @param array<int, int>   $rate_plan_ids         Rate plan ids.
     * @param DateTimeImmutable $check_in              Arrival.
     * @param DateTimeImmutable $check_out             Departure (included so CTD on the departure day applies).
     *
     * @return array<int, Restriction[]> Rows keyed by rate plan id.
     */
    public function find_for_stay_by_plan(int $property_id, int $accommodation_type_id, array $rate_plan_ids, DateTimeImmutable $check_in, DateTimeImmutable $check_out): array
    {
        return (new \AmeliaStay\Infrastructure\Persistence\Restriction\WpdbEffectiveRestrictionQuery($this->wpdb))->read_plans($property_id, $accommodation_type_id, $rate_plan_ids, $check_in, $check_out);
    }
    /**
     * Admin listing slice for property + accommodation type + optional plan filter.
     *
     * @param int               $property_id   Property id.
     * @param int               $accommodation_type_id  Accommodation type id.
     * @param DateTimeImmutable $from          Range start (inclusive).
     * @param DateTimeImmutable $to            Range end (inclusive).
     * @param int|null          $rate_plan_id  Optional plan filter.
     *
     * @return Restriction[]
     */
    public function find_by_property_accommodation_type_and_date_range(int $property_id, int $accommodation_type_id, DateTimeImmutable $from, DateTimeImmutable $to, ?int $rate_plan_id = null): array
    {
        $wpdb = $this->wpdb;
        $table = $this->restrictions_table();
        $from_s = $this->date_only_utc($from)->format('Y-m-d');
        $to_s = $this->date_only_utc($to)->format('Y-m-d');
        if (null !== $rate_plan_id) {
            $rows = $wpdb->get_results($wpdb->prepare('SELECT * FROM %i WHERE property_id = %d AND accommodation_type_id = %d AND stay_date >= %s AND stay_date <= %s AND ( rate_plan_id IS NULL OR rate_plan_id = %d ) ORDER BY stay_date ASC', $table, $property_id, $accommodation_type_id, $from_s, $to_s, $rate_plan_id), \ARRAY_A);
        } else {
            $rows = $wpdb->get_results($wpdb->prepare('SELECT * FROM %i WHERE property_id = %d AND accommodation_type_id = %d AND stay_date >= %s AND stay_date <= %s ORDER BY stay_date ASC', $table, $property_id, $accommodation_type_id, $from_s, $to_s), \ARRAY_A);
        }
        $this->throw_if_query_failed($wpdb);
        return $this->map_rows(\is_array($rows) ? $rows : array());
    }
    /**
     * Every row of the property in the inclusive range, read once.
     *
     * @param int               $property_id Property id.
     * @param DateTimeImmutable $from        Range start (inclusive).
     * @param DateTimeImmutable $to          Range end (inclusive).
     *
     * @return Restriction[]
     *
     * @throws RestrictionException When the read fails; never read as "no restrictions".
     */
    public function find_by_property_and_date_range(int $property_id, DateTimeImmutable $from, DateTimeImmutable $to): array
    {
        $wpdb = $this->wpdb;
        $rows = $wpdb->get_results($wpdb->prepare('SELECT * FROM %i WHERE property_id = %d AND stay_date >= %s AND stay_date <= %s ORDER BY stay_date ASC, id ASC', $this->restrictions_table(), $property_id, $this->date_only_utc($from)->format('Y-m-d'), $this->date_only_utc($to)->format('Y-m-d')), \ARRAY_A);
        if ('' !== (string) $wpdb->last_error) {
            throw new RestrictionException(\esc_html__('Restrictions could not be loaded.', 'amelia-stay'), 'ameliastay_restriction_read_failed', 500);
        }
        return $this->map_rows(\is_array($rows) ? $rows : array());
    }
    /**
     * Upsert one restriction row.
     *
     * @param Restriction $restriction Entity to persist.
     *
     * @return Restriction Persisted row (reloaded).
     *
     * @throws \Throwable On incompatible LOS limits, DB failure, or rollback.
     */
    public function save(Restriction $restriction): Restriction
    {
        $this->save_bulk(array($restriction));
        return $this->find_one_by_natural_key($restriction->get_property_id(), $restriction->get_accommodation_type_id(), $restriction->get_stay_date()->format('Y-m-d'), $restriction->get_rate_plan_id());
    }
    /**
     * Upsert many rows in one transaction.
     *
     * @param Restriction[] $restrictions Rows to write.
     *
     * @throws \Throwable On failure; rolls back and rethrows.
     */
    public function save_bulk(array $restrictions): void
    {
        if (array() === $restrictions) {
            return;
        }
        $wpdb = $this->wpdb;
        (new WpdbTransactionManager($wpdb))->begin();
        try {
            $seen_lock = array();
            foreach ($restrictions as $restriction) {
                if (!$restriction instanceof Restriction) {
                    continue;
                }
                $key = $restriction->get_property_id() . '|' . $restriction->get_accommodation_type_id() . '|' . $restriction->get_stay_date()->format('Y-m-d');
                if (isset($seen_lock[$key])) {
                    continue;
                }
                $seen_lock[$key] = $restriction;
                $this->lock_accommodation_type_stay_date_for_update($restriction->get_property_id(), $restriction->get_accommodation_type_id(), $this->date_only_utc($restriction->get_stay_date())->format('Y-m-d'));
            }
            foreach ($restrictions as $restriction) {
                if (!$restriction instanceof Restriction) {
                    continue;
                }
                $this->upsert_entity($restriction);
            }
            $check = new \AmeliaStay\Infrastructure\Persistence\Restriction\WpdbRestrictionLosCheck($wpdb, $this->restrictions_table());
            $plans = array();
            foreach ($seen_lock as $restriction) {
                $property_id = $restriction->get_property_id();
                $plans[$property_id] ??= $check->property_plans($property_id);
                $this->assert_valid_los($restriction, $plans[$property_id], $check);
            }
            $this->commit_transaction_or_fail($wpdb);
        } catch (\Throwable $e) {
            $this->rollback_or_throw($wpdb, $e);
        }
    }
    /**
     * Delete rows in an inclusive date range for the slice.
     *
     * @param int               $property_id   Property id.
     * @param int               $accommodation_type_id  Accommodation type id.
     * @param int|null          $rate_plan_id  Null = all rows for accommodation type in range; else plan-specific.
     * @param DateTimeImmutable $from          Inclusive from date.
     * @param DateTimeImmutable $to            Inclusive to date.
     *
     * @return int Rows deleted.
     */
    public function delete_for_range(int $property_id, int $accommodation_type_id, ?int $rate_plan_id, DateTimeImmutable $from, DateTimeImmutable $to): int
    {
        $wpdb = $this->wpdb;
        $table = $this->restrictions_table();
        $from_s = $this->date_only_utc($from)->format('Y-m-d');
        $to_s = $this->date_only_utc($to)->format('Y-m-d');
        if (null === $rate_plan_id) {
            $deleted = $wpdb->query($wpdb->prepare('DELETE FROM %i WHERE property_id = %d AND accommodation_type_id = %d AND stay_date >= %s AND stay_date <= %s', $table, $property_id, $accommodation_type_id, $from_s, $to_s));
            $this->throw_if_query_failed($wpdb);
            return (int) $deleted;
        }
        (new WpdbTransactionManager($wpdb))->begin();
        try {
            (new \AmeliaStay\Infrastructure\Persistence\Restriction\WpdbRestrictionLosCheck($wpdb, $table))->validate_removal($property_id, $accommodation_type_id, $rate_plan_id, $from_s, $to_s);
            $deleted = $wpdb->query($wpdb->prepare('DELETE FROM %i WHERE property_id = %d AND accommodation_type_id = %d AND stay_date >= %s AND stay_date <= %s AND rate_plan_id = %d', $table, $property_id, $accommodation_type_id, $from_s, $to_s, $rate_plan_id));
            $this->throw_if_query_failed($wpdb);
            $this->commit_transaction_or_fail($wpdb);
            return (int) $deleted;
        } catch (\Throwable $error) {
            $this->rollback_or_throw($wpdb, $error);
        }
    }
    /**
     * Upsert without transaction wrapper (caller may wrap).
     *
     * @param Restriction $restriction Row to write.
     */
    private function upsert_entity(Restriction $restriction): void
    {
        $wpdb = $this->wpdb;
        $table = $this->restrictions_table();
        $row = $this->mapper->entity_to_insert_row($restriction);
        $rp_sql = null === $row['rate_plan_id'] ? 'NULL' : $wpdb->prepare('%d', (int) $row['rate_plan_id']);
        $min_sql = null === $row['min_los'] ? 'NULL' : $wpdb->prepare('%d', (int) $row['min_los']);
        $max_sql = null === $row['max_los'] ? 'NULL' : $wpdb->prepare('%d', (int) $row['max_los']);
        $tuple = \sprintf('(%s,%s,%s,%s,%s,%s,%d,%d,%d,UTC_TIMESTAMP(),UTC_TIMESTAMP())', $wpdb->prepare('%d', (int) $row['property_id']), $wpdb->prepare('%d', (int) $row['accommodation_type_id']), $rp_sql, $wpdb->prepare('%s', (string) $row['stay_date']), $min_sql, $max_sql, (int) $row['cta'], (int) $row['ctd'], (int) $row['stop_sell']);
        if (DatabaseEngine::is_sqlite($wpdb)) {
            $this->delete_same_key($row);
        }
        $result = $wpdb->query($wpdb->prepare('INSERT INTO %i (property_id, accommodation_type_id, rate_plan_id, stay_date, min_los, max_los, cta, ctd, stop_sell, created_at, updated_at) VALUES ', $table) . $tuple . ' ON DUPLICATE KEY UPDATE property_id = VALUES(property_id), min_los = VALUES(min_los), max_los = VALUES(max_los), cta = VALUES(cta), ctd = VALUES(ctd), stop_sell = VALUES(stop_sell), updated_at = UTC_TIMESTAMP()');
        if (\false === $result) {
            $this->throw_write_failed();
        }
    }
    /**
     * Remove the row the insert replaces, where the unique key on a generated column has no effect.
     *
     * @param array<string, mixed> $row Row about to be inserted.
     */
    private function delete_same_key(array $row): void
    {
        $wpdb = $this->wpdb;
        $wpdb->query($wpdb->prepare('DELETE FROM %i WHERE accommodation_type_id = %d AND stay_date = %s AND COALESCE(rate_plan_id, 0) = %d', $this->restrictions_table(), (int) $row['accommodation_type_id'], (string) $row['stay_date'], (int) $row['rate_plan_id']));
        $this->throw_if_query_failed($wpdb);
    }
    /**
     * Serialize concurrent writers on the same property + accommodation type + stay date.
     *
     * @param int    $property_id  Property id.
     * @param int    $accommodation_type_id Accommodation type id.
     * @param string $stay_date    Stay date Y-m-d (UTC calendar day).
     *
     * @return void
     */
    private function lock_accommodation_type_stay_date_for_update(int $property_id, int $accommodation_type_id, string $stay_date): void
    {
        $wpdb = $this->wpdb;
        $table = $this->restrictions_table();
        $wpdb->query($wpdb->prepare('SELECT id FROM %i WHERE property_id = %d AND accommodation_type_id = %d AND stay_date = %s FOR UPDATE', $table, $property_id, $accommodation_type_id, $stay_date));
        $this->throw_if_query_failed($wpdb);
    }
    /**
     * Validate the final combined limits while the type/date write lock is held.
     *
     * @param Restriction                      $restriction Identifies the affected property/type/date.
     * @param array<int, array<string, mixed>> $plans Property plan hierarchy.
     * @param WpdbRestrictionLosCheck          $check The check every write path shares.
     */
    private function assert_valid_los(Restriction $restriction, array $plans, \AmeliaStay\Infrastructure\Persistence\Restriction\WpdbRestrictionLosCheck $check): void
    {
        $wpdb = $this->wpdb;
        $rows = $wpdb->get_results($wpdb->prepare('SELECT rate_plan_id, min_los, max_los FROM %i WHERE property_id = %d AND accommodation_type_id = %d AND stay_date = %s FOR UPDATE', $this->restrictions_table(), $restriction->get_property_id(), $restriction->get_accommodation_type_id(), $this->date_only_utc($restriction->get_stay_date())->format('Y-m-d')), \ARRAY_A);
        $this->throw_if_query_failed($wpdb);
        $check->validate_scopes($rows ?? array(), $plans);
    }
    /**
     * Load row after upsert by natural key.
     *
     * @param int      $property_id  Property id.
     * @param int      $accommodation_type_id Accommodation type id.
     * @param string   $stay_date    Y-m-d.
     * @param int|null $rate_plan_id Null = global row.
     *
     * @return Restriction Loaded entity.
     */
    private function find_one_by_natural_key(int $property_id, int $accommodation_type_id, string $stay_date, ?int $rate_plan_id): Restriction
    {
        $wpdb = $this->wpdb;
        $table = $this->restrictions_table();
        if (null === $rate_plan_id) {
            $row = $wpdb->get_row($wpdb->prepare('SELECT * FROM %i WHERE property_id = %d AND accommodation_type_id = %d AND stay_date = %s AND rate_plan_id IS NULL', $table, $property_id, $accommodation_type_id, $stay_date), \ARRAY_A);
        } else {
            $row = $wpdb->get_row($wpdb->prepare('SELECT * FROM %i WHERE property_id = %d AND accommodation_type_id = %d AND stay_date = %s AND rate_plan_id = %d', $table, $property_id, $accommodation_type_id, $stay_date, $rate_plan_id), \ARRAY_A);
        }
        $this->throw_if_query_failed($wpdb);
        if (!\is_array($row)) {
            $this->throw_write_failed();
        }
        return $this->mapper->row_to_entity($row);
    }
    /**
     * Map raw rows to entities.
     *
     * @param array<int, array<string, mixed>> $rows Raw rows.
     *
     * @return Restriction[]
     */
    private function map_rows(array $rows): array
    {
        $out = array();
        foreach ($rows as $row) {
            if (\is_array($row)) {
                $out[] = $this->mapper->row_to_entity($row);
            }
        }
        return $out;
    }
    /**
     * Normalize to UTC midnight for date-only SQL.
     *
     * @param DateTimeImmutable $d Input instant.
     *
     * @return DateTimeImmutable UTC date at 00:00:00.
     */
    private function date_only_utc(DateTimeImmutable $d): DateTimeImmutable
    {
        return $d->setTimezone(new DateTimeZone('UTC'))->setTime(0, 0, 0);
    }
    /**
     * Full restrictions table name including prefix.
     *
     * @return string Table name.
     */
    private function restrictions_table(): string
    {
        return $this->wpdb->prefix . 'amst_restrictions';
    }
    /**
     * Ensure COMMIT succeeded (wpdb->query returned non-false).
     *
     * @param object $wpdb Database handle.
     *
     * @throws RestrictionException When COMMIT fails.
     */
    private function commit_transaction_or_fail(object $wpdb): void
    {
        (new WpdbTransactionManager($wpdb))->commit();
    }
    /**
     * Roll back and rethrow, or throw if rollback itself fails.
     *
     * @param object     $wpdb Database handle.
     * @param \Throwable $e    Original failure.
     *
     * @throws RestrictionException When ROLLBACK fails.
     * @return never
     */
    private function rollback_or_throw(object $wpdb, \Throwable $e)
    {
        (new WpdbTransactionManager($wpdb))->rollback();
        throw $e;
    }
    /**
     * Throw when the last wpdb operation set last_error.
     *
     * @param object $wpdb Database handle.
     *
     * @throws RestrictionException On database error.
     */
    private function throw_if_query_failed(object $wpdb): void
    {
        if ('' !== (string) $wpdb->last_error) {
            throw new RestrictionException('Restriction query failed.', 'ameliastay_restriction_validation_failed', 500);
        }
    }
    /**
     * Throw after a failed write.
     *
     * @throws RestrictionException Always.
     */
    private function throw_write_failed(): void
    {
        throw new RestrictionException('Restriction write failed.', 'ameliastay_restriction_validation_failed', 500);
    }
}
