<?php

/**
 * WordPress $wpdb implementation of GuestRepositoryInterface.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\Persistence\Guest;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\GuestException;
use AmeliaStay\Domain\Guest\Entity\Guest;
use AmeliaStay\Domain\Guest\Entity\GuestData;
use AmeliaStay\Domain\Guest\ReadModel\GuestBookingHistoryPage;
use AmeliaStay\Domain\Guest\ReadModel\GuestStats;
use AmeliaStay\Domain\Guest\Repository\GuestCollection;
use AmeliaStay\Domain\Guest\Repository\GuestRepositoryInterface;
use AmeliaStay\Domain\Guest\Repository\GuestSearchCriteria;
use AmeliaStay\Domain\Guest\Repository\GuestSearchPage;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
use AmeliaStay\Infrastructure\Persistence\Guest\Search\GuestSearchExecutor;
use InvalidArgumentException;
use RuntimeException;
/**
 * Persists guests to `amst_guests` and reads booking aggregates from `amst_bookings`.
 */
final class WpdbGuestRepository implements GuestRepositoryInterface
{
    /**
     * Column formats for wpdb insert and update on guests.
     *
     * @var array<string, string>
     */
    private const GUEST_FORMATS = array('wp_user_id' => '%d', 'first_name' => '%s', 'last_name' => '%s', 'email' => '%s', 'email_fingerprint' => '%s', 'phone' => '%s', 'address_line1' => '%s', 'address_line2' => '%s', 'city' => '%s', 'residence_country_code' => '%s', 'nationality_code' => '%s', 'postal_code' => '%s', 'language_code' => '%s', 'date_of_birth' => '%s', 'gender' => '%s', 'notes' => '%s', 'pii_encrypted' => '%d', 'deleted_at' => '%s', 'created_at' => '%s', 'updated_at' => '%s');
    /**
     * WordPress database object.
     *
     * @var object
     */
    private $wpdb;
    /**
     * Row mapper with optional PII encryption.
     *
     * @var GuestMapper
     */
    private \AmeliaStay\Infrastructure\Persistence\Guest\GuestMapper $mapper;
    /**
     * Constructor.
     *
     * @param object      $wpdb   wpdb or test double.
     * @param GuestMapper $mapper Row mapper.
     */
    public function __construct(object $wpdb, \AmeliaStay\Infrastructure\Persistence\Guest\GuestMapper $mapper)
    {
        $this->wpdb = $wpdb;
        $this->mapper = $mapper;
    }
    /**
     * Load a guest by primary key.
     *
     * @param EntityId $id Guest id.
     */
    public function find_by_id(EntityId $id): ?Guest
    {
        $wpdb = $this->wpdb;
        $table = $this->guests_table();
        $row = $wpdb->get_row($wpdb->prepare('SELECT * FROM %i WHERE id = %d AND deleted_at IS NULL', $table, $id->to_int()), \ARRAY_A);
        if (!\is_array($row)) {
            return null;
        }
        return $this->mapper->row_to_guest($row);
    }
    /**
     * Find a guest by normalized email fingerprint.
     *
     * @param string $email Email string.
     */
    public function find_by_email(string $email): ?Guest
    {
        $fp = $this->mapper->fingerprint_for_email($email);
        $wpdb = $this->wpdb;
        $table = $this->guests_table();
        $row = $wpdb->get_row($wpdb->prepare('SELECT * FROM %i WHERE email_fingerprint = %s AND deleted_at IS NULL', $table, $fp), \ARRAY_A);
        if (!\is_array($row)) {
            return null;
        }
        return $this->mapper->row_to_guest($row);
    }
    /**
     * Find or insert by email fingerprint; merges sparse fields when existing.
     *
     * @param GuestData $data Payload.
     * @param int|null  $expected_guest_id Reviewed match; zero requires a new guest.
     *
     * @throws GuestException          When email is invalid.
     */
    public function find_or_create_by_email(GuestData $data, ?int $expected_guest_id = null): Guest
    {
        return (new \AmeliaStay\Infrastructure\Persistence\Guest\GuestFindOrCreateService($this, fn(array $row): Guest => $this->mapper->row_to_guest($row)))->execute($data, $expected_guest_id);
    }
    /**
     * Load guest row by email fingerprint.
     *
     * @param string $email_plain Normalized email.
     * @return array<string, mixed>|null
     */
    public function guest_row_by_email_fingerprint(string $email_plain): ?array
    {
        $fp = $this->mapper->fingerprint_for_email($email_plain);
        $wpdb = $this->wpdb;
        $table = $this->guests_table();
        $row = $wpdb->get_row($wpdb->prepare('SELECT * FROM %i WHERE email_fingerprint = %s AND deleted_at IS NULL', $table, $fp), \ARRAY_A);
        return \is_array($row) ? $row : null;
    }
    /**
     * Insert or update a guest row.
     *
     * @param Guest $guest Entity.
     *
     * @throws GuestException When persistence fails.
     */
    public function save(Guest $guest): Guest
    {
        $email_plain = $guest->get_email()->get_value();
        $fp = '' !== $email_plain ? $this->mapper->fingerprint_for_email($email_plain) : null;
        $wpdb = $this->wpdb;
        $table = $this->guests_table();
        if (null === $guest->get_id()) {
            $row = $this->mapper->guest_to_insert_row($guest, $fp);
            unset($row['id']);
            $row = $this->drop_null_columns($row, array());
            $formats = $this->formats_for_keys(\array_keys($row));
            $ok = $wpdb->insert($table, $row, $formats);
            if (\false === $ok) {
                $this->throw_save_error('Could not save guest.');
            }
            $id = (int) $wpdb->insert_id;
            return $guest->with_id($id);
        }
        $stored = $wpdb->get_row($wpdb->prepare('SELECT * FROM %i WHERE id = %d', $table, $guest->get_id()), \ARRAY_A);
        if (!\is_array($stored)) {
            throw new GuestException(\esc_html__('Could not update guest.', 'amelia-stay'), 'ameliastay_guest_validation_failed', 500);
        }
        $row = $this->mapper->guest_to_update_row($guest, $fp, $stored);
        unset($row['created_at']);
        $row = $this->drop_null_columns($row, array('email_fingerprint', 'residence_country_code', 'nationality_code', 'date_of_birth', 'gender'));
        $formats = $this->formats_for_keys(\array_keys($row));
        $updated = $wpdb->update($table, $row, array('id' => $guest->get_id()), $formats, array('%d'));
        if (\false === $updated) {
            $this->throw_save_error('Could not update guest.');
        }
        return $guest;
    }
    /**
     * Map unique email fingerprint collisions to 422 and preserve 500 for other DB failures.
     *
     * @param string $fallback_message Default persistence failure message.
     *
     * @throws GuestException Always thrown.
     * @return never
     */
    private function throw_save_error(string $fallback_message)
    {
        $error = \is_string($this->wpdb->last_error ?? null) ? $this->wpdb->last_error : '';
        if (strpos($error, 'Duplicate entry') !== \false && 1 === \preg_match("/for key '(?:[^']+\\.)?uq_guest_fingerprint'/", $error)) {
            throw GuestException::email_exists();
        }
        throw new GuestException(\esc_html($fallback_message), 'ameliastay_guest_validation_failed', 500);
    }
    /**
     * Soft-delete a guest by id.
     *
     * @param EntityId $id Guest id.
     */
    public function soft_delete(EntityId $id): void
    {
        $wpdb = $this->wpdb;
        $table = $this->guests_table();
        $now = \gmdate('Y-m-d H:i:s');
        $wpdb->update($table, array('deleted_at' => $now, 'updated_at' => $now), array('id' => $id->to_int()), array('%s', '%s'), array('%d'));
    }
    /**
     * Search portfolio guests with optional property-scoped booking filters.
     *
     * @param GuestSearchCriteria $criteria Filters and paging.
     * @throws RuntimeException When the count or page query fails.
     */
    public function search(GuestSearchCriteria $criteria): GuestSearchPage
    {
        $page = \max(1, $criteria->page);
        $per_page = \min(100, \max(1, $criteria->per_page));
        $offset = ($page - 1) * $per_page;
        $wpdb = $this->wpdb;
        $table = $this->guests_table();
        $total = GuestSearchExecutor::run_count($wpdb, $criteria, $this->mapper, $table, $this->bookings_table());
        $this->assert_search_query_succeeded();
        $rows = GuestSearchExecutor::run_select($wpdb, $criteria, $this->mapper, $table, $this->bookings_table(), $per_page, $offset);
        $this->assert_search_query_succeeded();
        if (!\is_array($rows)) {
            throw new RuntimeException('Guest search rows failed.');
        }
        $list = array();
        foreach ($rows as $row) {
            if (\is_array($row)) {
                $list[] = $this->mapper->row_to_guest($row);
            }
        }
        return new GuestSearchPage(new GuestCollection($list), $total, $page, $per_page);
    }
    /**
     * Check immediately after each query, before another read clears last_error.
     *
     * @throws RuntimeException When the database read fails.
     */
    private function assert_search_query_succeeded(): void
    {
        if ('' !== (string) ($this->wpdb->last_error ?? '')) {
            throw new RuntimeException('Guest search query failed.');
        }
    }
    /**
     * Aggregate booking stats for a guest.
     *
     * @param EntityId $guest_id    Guest id.
     * @param int|null $property_id Optional property scope.
     */
    public function get_stats(EntityId $guest_id, ?int $property_id = null): GuestStats
    {
        $id = $guest_id->to_int();
        return $this->get_stats_for_guest_ids(array($id), $property_id)[$id];
    }
    /**
     * Aggregate booking stats for multiple guests.
     *
     * @param array<int, int> $guest_ids    Guest ids.
     * @param int|null        $property_id Optional property scope.
     *
     * @return array<int, GuestStats>
     */
    public function get_stats_for_guest_ids(array $guest_ids, ?int $property_id = null): array
    {
        return \AmeliaStay\Infrastructure\Persistence\Guest\GuestStatsBatchQuery::run($this->wpdb, $this->bookings_table(), $guest_ids, $property_id);
    }
    /**
     * Distinct nationality ISO2 codes for active guests.
     *
     * @param int|null $property_id Optional property scope.
     *
     * @return list<string>
     */
    public function get_distinct_nationality_codes(?int $property_id = null): array
    {
        $wpdb = $this->wpdb;
        $guests_table = $this->guests_table();
        $bookings_table = $this->bookings_table();
        $has_property = null !== $property_id && $property_id > 0 ? 1 : 0;
        $property = $has_property ? (int) $property_id : 0;
        $rows = $wpdb->get_col($wpdb->prepare('SELECT DISTINCT UPPER(TRIM(g.nationality_code)) AS nationality_code
				FROM %i g
				WHERE g.deleted_at IS NULL
					AND g.nationality_code IS NOT NULL
					AND TRIM(g.nationality_code) <> \'\'
					AND (
						%d = 0
						OR EXISTS (
							SELECT 1
							FROM %i b
							WHERE b.guest_id = g.id
								AND b.deleted_at IS NULL
								AND b.property_id = %d
						)
					)
				ORDER BY nationality_code ASC', $guests_table, $has_property, $bookings_table, $property));
        if (!\is_array($rows)) {
            return array();
        }
        $codes = array();
        foreach ($rows as $row) {
            if (!\is_string($row)) {
                continue;
            }
            $code = \strtoupper(\trim($row));
            if ('' !== $code) {
                $codes[] = $code;
            }
        }
        $codes = \array_values(\array_unique($codes));
        \sort($codes, \SORT_STRING);
        return $codes;
    }
    /**
     * Paginated booking rows for a guest.
     *
     * @param EntityId $guest_id Guest id.
     * @param int      $page     Page (1-based).
     * @param int      $per_page Page size.
     */
    public function get_booking_history(EntityId $guest_id, int $page, int $per_page): GuestBookingHistoryPage
    {
        return \AmeliaStay\Infrastructure\Persistence\Guest\GuestBookingHistoryQuery::run($this->wpdb, $this->bookings_table(), $this->payments_table(), $this->properties_table(), $this->accommodation_types_table(), $guest_id->to_int(), $page, $per_page, $this->wpdb->prefix . 'amst_booking_obligations');
    }
    /**
     * Build wpdb format specifiers for a list of column keys.
     *
     * @param string[] $keys Row keys.
     *
     * @return string[]
     */
    private function formats_for_keys(array $keys): array
    {
        $out = array();
        foreach ($keys as $key) {
            $out[] = self::GUEST_FORMATS[$key] ?? '%s';
        }
        return $out;
    }
    /**
     * Remove nulls except keys that should explicitly write SQL NULL.
     *
     * @param array<string, mixed> $row             Row.
     * @param string[]             $preserve_nulls Keys that should remain null.
     *
     * @return array<string, mixed>
     */
    private function drop_null_columns(array $row, array $preserve_nulls): array
    {
        foreach ($row as $key => $value) {
            if (null === $value && !\in_array($key, $preserve_nulls, \true)) {
                unset($row[$key]);
            }
        }
        return $row;
    }
    /**
     * Guests table name including prefix.
     */
    private function guests_table(): string
    {
        return $this->wpdb->prefix . 'amst_guests';
    }
    /**
     * Bookings table name including prefix.
     */
    private function bookings_table(): string
    {
        return $this->wpdb->prefix . 'amst_bookings';
    }
    /**
     * Payments table.
     */
    private function payments_table(): string
    {
        return $this->wpdb->prefix . 'amst_payments';
    }
    /**
     * Properties table name including prefix.
     */
    private function properties_table(): string
    {
        return $this->wpdb->prefix . 'amst_properties';
    }
    /**
     * Accommodation types table name including prefix.
     */
    private function accommodation_types_table(): string
    {
        return $this->wpdb->prefix . 'amst_accommodation_types';
    }
}
