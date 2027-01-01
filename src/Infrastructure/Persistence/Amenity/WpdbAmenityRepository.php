<?php

/**
 * Wpdb amenity repository.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\Persistence\Amenity;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Amenity\Entity\Amenity;
use AmeliaStay\Domain\Amenity\Repository\AmenityCollection;
use AmeliaStay\Domain\Amenity\Repository\AmenityRepositoryInterface;
use AmeliaStay\Domain\Exception\AmenityException;
/**
 * Persists the portfolio-wide amenity catalog.
 */
final class WpdbAmenityRepository implements AmenityRepositoryInterface
{
    /**
     * @var object
     * @readonly
     */
    private object $wpdb;
    /**
     * Constructor.
     *
     * @param object $wpdb WordPress database adapter.
     */
    public function __construct(object $wpdb)
    {
        $this->wpdb = $wpdb;
    }
    /**
     * Find by id.
     *
     * @param int $id Amenity id.
     */
    public function find_by_id(int $id): ?Amenity
    {
        $wpdb = $this->wpdb;
        $row = $wpdb->get_row($wpdb->prepare('SELECT * FROM %i WHERE id = %d', $this->table(), $id), \ARRAY_A);
        return is_array($row) ? Amenity::from_row($row) : null;
    }
    /**
     * Find by slug.
     *
     * @param string $slug Stable slug.
     */
    public function find_by_slug(string $slug): ?Amenity
    {
        $wpdb = $this->wpdb;
        $row = $wpdb->get_row($wpdb->prepare('SELECT * FROM %i WHERE slug = %s', $this->table(), $slug), \ARRAY_A);
        return is_array($row) ? Amenity::from_row($row) : null;
    }
    /**
     * Find by slugs.
     *
     * @param string[] $slugs Stable slugs.
     * @return array<string, Amenity>
     */
    public function find_by_slugs(array $slugs): array
    {
        $by_slug = array();
        foreach (array_values(array_unique(array_map('strval', $slugs))) as $slug) {
            $amenity = $this->find_by_slug($slug);
            if (null !== $amenity) {
                $by_slug[$slug] = $amenity;
            }
        }
        return $by_slug;
    }
    /**
     * Find the portfolio-wide catalog.
     *
     * @throws AmenityException When the catalog query fails.
     */
    public function find_catalog(): AmenityCollection
    {
        $wpdb = $this->wpdb;
        $table = $this->table();
        $rows = $wpdb->get_results($wpdb->prepare('SELECT * FROM %i', $table), \ARRAY_A);
        if ('' !== trim((string) $wpdb->last_error)) {
            throw new AmenityException(\esc_html__('Could not load amenities.', 'amelia-stay'), 'ameliastay_amenity_persistence_failed', 500);
        }
        return new AmenityCollection(array_map(static fn(array $row): Amenity => Amenity::from_row($row), is_array($rows) ? $rows : array()));
    }
    /**
     * Insert or update an amenity.
     *
     * @param Amenity $amenity Amenity entity.
     * @throws AmenityException When persistence or validation fails.
     */
    public function save(Amenity $amenity): void
    {
        $data = $amenity->to_array();
        $now = \gmdate('Y-m-d H:i:s');
        if ($this->exists_by_name_or_slug($amenity->name(), $amenity->slug(), $amenity->id())) {
            $this->throw_conflict();
        }
        if (null === $amenity->id()) {
            unset($data['id']);
            $data['created_at'] = $now;
            $data['updated_at'] = $now;
            $result = $this->wpdb->insert($this->table(), $data, array('%d', '%s', '%s', '%s', '%d', '%d', '%s', '%s', '%s'));
            if (\false === $result || (int) $this->wpdb->insert_id < 1) {
                $this->throw_write_failure(\esc_html__('Could not create amenity.', 'amelia-stay'));
            }
            $amenity->assign_id((int) $this->wpdb->insert_id);
            return;
        }
        unset($data['id'], $data['slug'], $data['is_system'], $data['applicability']);
        $data['updated_at'] = $now;
        $result = $this->wpdb->update($this->table(), $data, array('id' => $amenity->id()), array('%d', '%s', '%s', '%d', '%s'), array('%d'));
        if (\false === $result) {
            $this->throw_write_failure(\esc_html__('Could not update amenity.', 'amelia-stay'));
        }
    }
    /**
     * Delete an unused custom amenity.
     *
     * @param Amenity $amenity Amenity entity.
     * @throws AmenityException When deletion is forbidden or fails.
     * @throws \Throwable       When the transaction fails.
     */
    public function delete(Amenity $amenity): void
    {
        $amenity->assert_deletable();
        $id = (int) $amenity->id();
        if (\false === $this->wpdb->query('START TRANSACTION')) {
            throw new AmenityException(\esc_html__('Could not start the amenity deletion transaction.', 'amelia-stay'), 'ameliastay_amenity_persistence_failed', 500);
        }
        try {
            $this->lock_amenity($id);
            $usage_count = $this->usage_count($id);
            $this->assert_read_succeeded();
            if ($usage_count > 0) {
                throw new AmenityException(\esc_html__('Amenity is assigned to an accommodation type.', 'amelia-stay'), 'ameliastay_amenity_in_use', 409);
            }
            $deleted = $this->wpdb->delete($this->table(), array('id' => $id), array('%d'));
            if (\false === $deleted) {
                if ($this->is_foreign_key_error()) {
                    throw new AmenityException(\esc_html__('Amenity is assigned to an accommodation type.', 'amelia-stay'), 'ameliastay_amenity_in_use', 409);
                }
                throw new AmenityException(\esc_html__('Could not delete amenity.', 'amelia-stay'), 'ameliastay_amenity_persistence_failed', 500);
            }
            if (0 === $deleted) {
                $this->throw_not_found();
            }
            if (\false === $this->wpdb->query('COMMIT')) {
                throw new AmenityException(\esc_html__('Could not commit the amenity deletion transaction.', 'amelia-stay'), 'ameliastay_amenity_persistence_failed', 500);
            }
        } catch (\Throwable $exception) {
            $this->wpdb->query('ROLLBACK');
            throw $exception;
        }
    }
    /**
     * Lock the amenity row shared with assignment replacement transactions.
     *
     * @param int $id Amenity id.
     */
    private function lock_amenity(int $id): void
    {
        $wpdb = $this->wpdb;
        $table = $this->table();
        $found = $wpdb->get_var($wpdb->prepare('SELECT id FROM %i WHERE id = %d FOR UPDATE', $table, $id));
        $this->assert_read_succeeded();
        if (null === $found || '' === $found) {
            $this->throw_not_found();
        }
    }
    /**
     * Reject database read failures before interpreting their result.
     *
     * @throws AmenityException When the last database read failed.
     */
    private function assert_read_succeeded(): void
    {
        if ('' === trim((string) $this->wpdb->last_error)) {
            return;
        }
        throw new AmenityException(\esc_html__('Could not read amenity data.', 'amelia-stay'), 'ameliastay_amenity_persistence_failed', 500);
    }
    /**
     * Throw the stable missing-amenity response.
     *
     * @throws AmenityException Always.
     */
    private function throw_not_found(): void
    {
        throw new AmenityException(\esc_html__('Amenity not found.', 'amelia-stay'), 'ameliastay_amenity_not_found', 404);
    }
    /**
     * Throw a portfolio-wide uniqueness conflict.
     *
     * @throws AmenityException Always.
     */
    private function throw_conflict(): void
    {
        throw new AmenityException(\esc_html__('Amenity name or slug already exists.', 'amelia-stay'), 'ameliastay_amenity_conflict', 409);
    }
    /**
     * Convert unique constraint failures to the public conflict response.
     *
     * @param string $message Persistence failure message.
     * @throws AmenityException Always.
     */
    private function throw_write_failure(string $message): void
    {
        if (\false !== stripos((string) $this->wpdb->last_error, 'duplicate')) {
            $this->throw_conflict();
        }
        throw new AmenityException(\esc_html($message), 'ameliastay_amenity_persistence_failed', 500);
    }
    /** Whether the last database error reports a foreign-key violation. */
    private function is_foreign_key_error(): bool
    {
        $error = strtolower((string) $this->wpdb->last_error);
        return \false !== strpos($error, 'foreign key constraint') || \false !== strpos($error, 'constraint fails');
    }
    /**
     * Check portfolio-wide conflicts.
     *
     * @param string   $name       Display name.
     * @param string   $slug       Stable slug.
     * @param int|null $exclude_id Optional id to exclude.
     */
    public function exists_by_name_or_slug(string $name, string $slug, ?int $exclude_id = null): bool
    {
        $wpdb = $this->wpdb;
        if (null === $exclude_id) {
            return (int) $wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM %i WHERE LOWER(name) = LOWER(%s) OR slug = %s', $this->table(), trim($name), $slug)) > 0;
        }
        return (int) $wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM %i WHERE (LOWER(name) = LOWER(%s) OR slug = %s) AND id != %d', $this->table(), trim($name), $slug, $exclude_id)) > 0;
    }
    /**
     * Count assignments.
     *
     * @param int      $amenity_id Amenity id.
     * @param int|null $property_id Optional property scope.
     */
    public function usage_count(int $amenity_id, ?int $property_id = null): int
    {
        $wpdb = $this->wpdb;
        if (null === $property_id) {
            return (int) $wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM %i WHERE amenity_id = %d', $this->links_table(), $amenity_id));
        }
        return (int) $wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM %i WHERE amenity_id = %d AND property_id = %d', $this->links_table(), $amenity_id, $property_id));
    }
    /**
     * Count property-scoped assignments for multiple amenities in one query.
     *
     * @param int[] $amenity_ids Amenity ids.
     * @param int   $property_id Property id.
     * @return array<int, int>
     */
    public function usage_counts(array $amenity_ids, int $property_id): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $amenity_ids))));
        if (array() === $ids) {
            return array();
        }
        $wpdb = $this->wpdb;
        $counts = array_fill_keys($ids, 0);
        $prepare_args = array_merge(array($this->links_table(), $property_id), $ids);
        $rows = $wpdb->get_results($wpdb->prepare('SELECT amenity_id, COUNT(*) AS usage_count FROM %i WHERE property_id = %d AND amenity_id IN (' . implode(', ', array_fill(0, count($ids), '%d')) . ') GROUP BY amenity_id', $prepare_args), \ARRAY_A);
        foreach (is_array($rows) ? $rows : array() as $row) {
            $id = (int) ($row['amenity_id'] ?? 0);
            if (array_key_exists($id, $counts)) {
                $counts[$id] = (int) ($row['usage_count'] ?? 0);
            }
        }
        return $counts;
    }
    /**
     * Amenities table name.
     */
    private function table(): string
    {
        return $this->wpdb->prefix . 'amst_amenities';
    }
    /**
     * Assignment table name.
     */
    private function links_table(): string
    {
        return $this->wpdb->prefix . 'amst_accommodation_type_amenities';
    }
}
