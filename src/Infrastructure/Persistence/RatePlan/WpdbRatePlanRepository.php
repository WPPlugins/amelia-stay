<?php

/**
 * WordPress $wpdb implementation of RatePlanRepositoryInterface.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\Persistence\RatePlan;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Pricing\Port\StayDiscountFieldsInterface;
use AmeliaStay\Application\Pricing\Service\NoStayDiscountFields;
use AmeliaStay\Domain\Exception\PricingException;
use AmeliaStay\Domain\RatePlan\Entity\RatePlan;
use AmeliaStay\Domain\RatePlan\Repository\RatePlanCollection;
use AmeliaStay\Domain\RatePlan\Repository\RatePlanQueryFilter;
use AmeliaStay\Domain\RatePlan\Repository\RatePlanRepositoryInterface;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
use AmeliaStay\Domain\Shared\ValueObject\LifecycleStatus;
/**
 * Persists rate plans to `amst_rate_plans`.
 */
final class WpdbRatePlanRepository implements RatePlanRepositoryInterface
{
    /**
     * Per-column wpdb format map for rate plan row writes.
     *
     * @var array<string, string>
     */
    private const DB_FORMAT_BY_COLUMN = array('property_id' => '%d', 'parent_rate_plan_id' => '%d', 'name' => '%s', 'slug' => '%s', 'description' => '%s', 'meal_plan' => '%s', 'is_public' => '%d', 'cancellation_policy_id' => '%d', 'derivation_type' => '%s', 'derivation_value' => '%s', 'cost_floor' => '%s', 'cascade_stop_sell' => '%d', 'min_advance_hours' => '%d', 'dow_adjustment' => '%s', 'sort_order' => '%d', 'status' => '%s', 'created_at' => '%s', 'updated_at' => '%s');
    /**
     * WordPress database abstraction (or test double).
     *
     * @var object
     */
    private $wpdb;
    /**
     * Stay discount fields stored with a plan.
     *
     * @var StayDiscountFieldsInterface
     */
    private StayDiscountFieldsInterface $discount;
    /**
     * Constructor.
     *
     * @param object                           $wpdb     Database object.
     * @param StayDiscountFieldsInterface|null $discount Provider of the stay discount fields; none when omitted.
     */
    public function __construct(object $wpdb, ?StayDiscountFieldsInterface $discount = null)
    {
        $this->wpdb = $wpdb;
        $this->discount = $discount ?? new NoStayDiscountFields();
    }
    /**
     * Columns core reads. A column of another owner is not selected.
     *
     * @return list<string>
     */
    public static function core_columns(): array
    {
        return \array_merge(array('id'), \array_keys(self::DB_FORMAT_BY_COLUMN));
    }
    /**
     * Find by primary key for a non-deleted property and non-deleted rate plan.
     *
     * @param EntityId $id Rate plan id.
     *
     * @return RatePlan|null
     *
     * @throws PricingException When the query fails.
     */
    public function find_by_id(EntityId $id): ?RatePlan
    {
        $wpdb = $this->wpdb;
        $rp = $this->rate_plans_table();
        $props = $this->properties_table();
        $columns = \array_merge(self::core_columns(), $this->discount->columns());
        $row = $wpdb->get_row('SELECT rp.' . \esc_sql(\implode(', rp.', $columns)) . $wpdb->prepare(', (rp.cancellation_policy_id IS NOT NULL OR EXISTS (SELECT 1 FROM %i cp WHERE cp.property_id = rp.property_id AND cp.is_default = 1)) AS has_booking_policy FROM %i rp INNER JOIN %i p ON p.id = rp.property_id WHERE rp.id = %d AND rp.status != %s AND p.status != %s', $this->cancellation_policies_table(), $rp, $props, $id->to_int(), LifecycleStatus::Deleted()->value, LifecycleStatus::Deleted()->value), \ARRAY_A);
        $this->throw_if_rate_plan_query_failed($wpdb);
        if (!\is_array($row)) {
            return null;
        }
        return $this->plan_from_row($row);
    }
    /**
     * List rate plans for a property (excludes deleted rows).
     *
     * @param EntityId            $property_id Property id.
     * @param RatePlanQueryFilter $filter      Query options.
     *
     * @return RatePlanCollection
     *
     * @throws PricingException When the query fails.
     */
    public function find_by_property(EntityId $property_id, RatePlanQueryFilter $filter): RatePlanCollection
    {
        $wpdb = $this->wpdb;
        $rp = $this->rate_plans_table();
        $props = $this->properties_table();
        $columns = \array_merge(self::core_columns(), $this->discount->columns());
        $limit = \max(1, $filter->limit());
        $offset = \max(0, $filter->offset());
        // A flag of 0 turns its condition off; the value next to it is not used then.
        $has_status = (int) (null !== $filter->status());
        $status_val = (string) $filter->status();
        $has_is_public = (int) (null !== $filter->is_public());
        $is_public_val = (int) $filter->is_public();
        if (RatePlanQueryFilter::ORDER_SORT_DESC === $filter->order_by()) {
            $rows = $wpdb->get_results('SELECT rp.' . \esc_sql(\implode(', rp.', $columns)) . $wpdb->prepare(', (rp.cancellation_policy_id IS NOT NULL OR EXISTS (SELECT 1 FROM %i cp WHERE cp.property_id = rp.property_id AND cp.is_default = 1)) AS has_booking_policy FROM %i rp INNER JOIN %i p ON p.id = rp.property_id WHERE rp.property_id = %d AND rp.status != %s AND p.status != %s AND (%d = 0 OR rp.status = %s) AND (%d = 0 OR rp.is_public = %d) ORDER BY rp.sort_order DESC, rp.id ASC LIMIT %d OFFSET %d', $this->cancellation_policies_table(), $rp, $props, $property_id->to_int(), LifecycleStatus::Deleted()->value, LifecycleStatus::Deleted()->value, $has_status, $status_val, $has_is_public, $is_public_val, $limit, $offset), \ARRAY_A);
        } else {
            $rows = $wpdb->get_results('SELECT rp.' . \esc_sql(\implode(', rp.', $columns)) . $wpdb->prepare(', (rp.cancellation_policy_id IS NOT NULL OR EXISTS (SELECT 1 FROM %i cp WHERE cp.property_id = rp.property_id AND cp.is_default = 1)) AS has_booking_policy FROM %i rp INNER JOIN %i p ON p.id = rp.property_id WHERE rp.property_id = %d AND rp.status != %s AND p.status != %s AND (%d = 0 OR rp.status = %s) AND (%d = 0 OR rp.is_public = %d) ORDER BY rp.sort_order ASC, rp.id ASC LIMIT %d OFFSET %d', $this->cancellation_policies_table(), $rp, $props, $property_id->to_int(), LifecycleStatus::Deleted()->value, LifecycleStatus::Deleted()->value, $has_status, $status_val, $has_is_public, $is_public_val, $limit, $offset), \ARRAY_A);
        }
        $this->throw_if_rate_plan_query_failed($wpdb);
        return $this->rows_to_rate_plan_collection($rows);
    }
    /**
     * List derived rate plans for a parent, scoped to a property.
     *
     * @param EntityId $property_id         Property id.
     * @param EntityId $parent_rate_plan_id Parent rate plan id.
     *
     * @return RatePlanCollection
     *
     * @throws PricingException When the query fails.
     */
    public function find_by_parent_for_property(EntityId $property_id, EntityId $parent_rate_plan_id): RatePlanCollection
    {
        $wpdb = $this->wpdb;
        $rp = $this->rate_plans_table();
        $props = $this->properties_table();
        $columns = \array_merge(self::core_columns(), $this->discount->columns());
        $rows = $wpdb->get_results('SELECT rp.' . \esc_sql(\implode(', rp.', $columns)) . $wpdb->prepare(', (rp.cancellation_policy_id IS NOT NULL OR EXISTS (SELECT 1 FROM %i cp WHERE cp.property_id = rp.property_id AND cp.is_default = 1)) AS has_booking_policy FROM %i rp INNER JOIN %i p ON p.id = rp.property_id WHERE rp.property_id = %d AND rp.parent_rate_plan_id = %d AND rp.status != %s AND p.status != %s ORDER BY rp.sort_order ASC, rp.id ASC', $this->cancellation_policies_table(), $rp, $props, $property_id->to_int(), $parent_rate_plan_id->to_int(), LifecycleStatus::Deleted()->value, LifecycleStatus::Deleted()->value), \ARRAY_A);
        $this->throw_if_rate_plan_query_failed($wpdb);
        return $this->rows_to_rate_plan_collection($rows);
    }
    /**
     * Insert or update.
     *
     * @param RatePlan $rate_plan Aggregate root.
     *
     * @return void
     *
     * @throws PricingException When persistence fails or slug conflicts.
     */
    public function save(RatePlan $rate_plan): void
    {
        $row = \array_merge($rate_plan->to_array(), $this->discount->to_row($rate_plan));
        $now = \current_time('mysql', \true);
        $id = $rate_plan->get_id();
        if (null === $id) {
            $this->insert_row($rate_plan, $row, $now);
            return;
        }
        $this->update_row($rate_plan, $row, $id, $now);
    }
    /**
     * Soft-delete (status = deleted).
     *
     * @param EntityId $id          Rate plan id.
     * @param EntityId $property_id Property id.
     *
     * @return void
     *
     * @throws PricingException When rate plan is not found or delete fails.
     */
    public function soft_delete(EntityId $id, EntityId $property_id): void
    {
        $wpdb = $this->wpdb;
        $table = $this->rate_plans_table();
        $found = $wpdb->get_var($wpdb->prepare('SELECT id FROM %i WHERE id = %d AND property_id = %d AND status != %s', $table, $id->to_int(), $property_id->to_int(), LifecycleStatus::Deleted()->value));
        if (null === $found || '' === $found) {
            throw new PricingException('Rate plan not found.', 'ameliastay_rate_plan_not_found', 404);
        }
        $updated = $wpdb->update($table, array('status' => LifecycleStatus::Deleted()->value, 'updated_at' => \current_time('mysql', \true)), array('id' => $id->to_int(), 'property_id' => $property_id->to_int()), array('%s', '%s'), array('%d', '%d'));
        if (\false === $updated) {
            throw new PricingException('Could not delete rate plan.', 'ameliastay_rate_plan_invalid_field', 500);
        }
    }
    /**
     * Whether slug exists for property (among non-deleted rows).
     *
     * @param EntityId      $property_id Property id.
     * @param string        $slug        Slug to check.
     * @param EntityId|null $exclude_id  Optional id to exclude (updates).
     *
     * @return bool
     */
    public function exists_by_slug(EntityId $property_id, string $slug, ?EntityId $exclude_id = null): bool
    {
        $wpdb = $this->wpdb;
        $table = $this->rate_plans_table();
        if (null === $exclude_id) {
            $found = $wpdb->get_var($wpdb->prepare('SELECT id FROM %i WHERE property_id = %d AND slug = %s AND status != %s LIMIT 1', $table, $property_id->to_int(), $slug, LifecycleStatus::Deleted()->value));
        } else {
            $found = $wpdb->get_var($wpdb->prepare('SELECT id FROM %i WHERE property_id = %d AND slug = %s AND status != %s AND id != %d LIMIT 1', $table, $property_id->to_int(), $slug, LifecycleStatus::Deleted()->value, $exclude_id->to_int()));
        }
        return null !== $found && '' !== $found;
    }
    /**
     * Insert a new rate plan row.
     *
     * @param RatePlan             $rate_plan Entity.
     * @param array<string, mixed> $row       Persistence array.
     * @param string               $now       UTC mysql datetime.
     *
     * @return void
     *
     * @throws PricingException When insert fails.
     */
    private function insert_row(RatePlan $rate_plan, array $row, string $now): void
    {
        $property_id = new EntityId((int) $row['property_id']);
        if ($this->exists_by_slug($property_id, (string) $row['slug'], null)) {
            throw new PricingException('Rate plan slug is already in use for this property.', 'ameliastay_rate_plan_slug_conflict', 422, array('field' => 'slug'));
        }
        unset($row['id']);
        $row['created_at'] = $now;
        $row['updated_at'] = $now;
        $data = $this->build_db_row($row);
        $formats = self::db_formats_for_row($data);
        $result = $this->wpdb->insert($this->rate_plans_table(), $data, $formats);
        if (\false === $result) {
            $this->throw_if_duplicate_slug();
            throw new PricingException('Could not persist rate plan.', 'ameliastay_rate_plan_invalid_field', 500);
        }
        $new_id = (int) $this->wpdb->insert_id;
        if ($new_id < 1) {
            throw new PricingException('Could not determine new rate plan id.', 'ameliastay_rate_plan_invalid_field', 500);
        }
        $rate_plan->assign_id_after_insert($new_id);
        $rate_plan->stamp_timestamps($now, $now);
    }
    /**
     * Update an existing rate plan row.
     *
     * @param RatePlan             $rate_plan Entity.
     * @param array<string, mixed> $row       Persistence array.
     * @param int                  $id        Persisted id.
     * @param string               $now       UTC mysql datetime.
     *
     * @return void
     *
     * @throws PricingException When update fails.
     */
    private function update_row(RatePlan $rate_plan, array $row, int $id, string $now): void
    {
        $entity_id = new EntityId($id);
        $property_id = new EntityId((int) $row['property_id']);
        if ($this->exists_by_slug($property_id, (string) $row['slug'], $entity_id)) {
            throw new PricingException('Rate plan slug is already in use for this property.', 'ameliastay_rate_plan_slug_conflict', 422, array('field' => 'slug'));
        }
        $before_create = (string) ($row['created_at'] ?? '');
        $row['updated_at'] = $now;
        unset($row['id']);
        $existing = $this->find_by_id($entity_id);
        if (null === $existing) {
            throw new PricingException('Rate plan not found.', 'ameliastay_rate_plan_not_found', 404);
        }
        $data = $this->build_db_row($row);
        $formats = self::db_formats_for_row($data);
        $result = $this->wpdb->update($this->rate_plans_table(), $data, array('id' => $id), $formats, array('%d'));
        if (\false === $result) {
            $this->throw_if_duplicate_slug();
            throw new PricingException('Could not persist rate plan.', 'ameliastay_rate_plan_invalid_field', 500);
        }
        $rate_plan->stamp_timestamps($before_create, $now);
    }
    /**
     * Columns of the row this repository or the stay discount provider stores.
     *
     * @param array<string, mixed> $row Raw row.
     *
     * @return array<string, mixed>
     */
    private function build_db_row(array $row): array
    {
        $data = array();
        $extra = $this->discount->columns();
        foreach ($row as $column => $value) {
            if (isset(self::DB_FORMAT_BY_COLUMN[$column]) || \in_array($column, $extra, \true)) {
                $data[$column] = $value;
            }
        }
        return $data;
    }
    /**
     * Build wpdb format array for a data row.
     *
     * @param array<string, mixed> $data DB row.
     *
     * @return string[]
     */
    private static function db_formats_for_row(array $data): array
    {
        $formats = array();
        foreach ($data as $column => $value) {
            if (null === $value) {
                $formats[] = '%s';
                continue;
            }
            $formats[] = self::DB_FORMAT_BY_COLUMN[$column] ?? '%s';
        }
        return $formats;
    }
    /**
     * Plan of a row, with the fields of the stay discount provider.
     *
     * @param array<string, mixed> $row Database row.
     */
    private function plan_from_row(array $row): RatePlan
    {
        $plan = RatePlan::reconstitute($row);
        $this->discount->hydrate($plan, $row);
        return $plan;
    }
    /**
     * Map $wpdb result rows to a rate plan collection.
     *
     * @param mixed $rows Rows from $wpdb->get_results( ..., ARRAY_A ).
     *
     * @return RatePlanCollection
     */
    private function rows_to_rate_plan_collection($rows): RatePlanCollection
    {
        if (!\is_array($rows)) {
            return new RatePlanCollection(array());
        }
        $items = array();
        foreach ($rows as $row) {
            if (\is_array($row)) {
                $items[] = $this->plan_from_row($row);
            }
        }
        return new RatePlanCollection($items);
    }
    /**
     * Rate plans table name.
     */
    private function rate_plans_table(): string
    {
        return $this->wpdb->prefix . 'amst_rate_plans';
    }
    /**
     * Properties table name.
     */
    private function properties_table(): string
    {
        return $this->wpdb->prefix . 'amst_properties';
    }
    /**
     * Cancellation (booking) policies table (resolvability of the property default).
     */
    private function cancellation_policies_table(): string
    {
        return $this->wpdb->prefix . 'amst_cancellation_policies';
    }
    /**
     * Fail fast when a read query set wpdb::last_error.
     *
     * @param object $wpdb Database.
     *
     * @return void
     *
     * @throws PricingException When the previous query failed.
     */
    private function throw_if_rate_plan_query_failed(object $wpdb): void
    {
        if ('' !== $wpdb->last_error) {
            throw new PricingException('Rate plan query failed.', 'ameliastay_rate_plan_invalid_field', 500);
        }
    }
    /**
     * Throw slug conflict when last DB error indicates duplicate key.
     *
     * @return void
     *
     * @throws PricingException When duplicate slug is detected.
     */
    private function throw_if_duplicate_slug(): void
    {
        $err = (string) $this->wpdb->last_error;
        if ('' === $err) {
            return;
        }
        if (\false !== \stripos($err, 'duplicate') && \false !== \stripos($err, 'slug')) {
            throw new PricingException('Rate plan slug is already in use for this property.', 'ameliastay_rate_plan_slug_conflict', 422, array('field' => 'slug'));
        }
    }
}
