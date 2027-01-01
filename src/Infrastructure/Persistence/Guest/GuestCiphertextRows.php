<?php

/**
 * Reads guest rows that hold PII ciphertext.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Persistence\Guest;

defined( 'ABSPATH' ) || exit;

/**
 * Keyset-paged access to encrypted guest rows; every read reports a failed query as null, never as "no rows".
 */
final class GuestCiphertextRows
{
    /**
     * SQL pattern for one complete encrypted payload: an even-length hex value of 58 or more characters
     * (see {@see GuestPiiColumns::looks_encrypted()}).
     */
    private const CIPHERTEXT_PATTERN = '^([0-9A-Fa-f]{2}){29,}$';
    /**
     * WordPress database object.
     *
     * @var object
     */
    private $wpdb;
    /**
     * Constructor.
     *
     * @param object $wpdb wpdb or test double.
     */
    public function __construct(object $wpdb)
    {
        $this->wpdb = $wpdb;
    }
    /**
     * Encrypted rows with an id below the cursor, newest first (soft-deleted rows included: their PII still needs the key).
     *
     * Flagged rows that only hold legacy plaintext are skipped. A row can mix plaintext and ciphertext columns when a
     * value was typed over a placeholder while encryption was off, so every column of {@see GuestPiiColumns::NAMES} is
     * matched on its own.
     *
     * @param int $before_id Exclusive upper id bound.
     * @param int $limit     Batch size.
     *
     * @return list<array<string, mixed>>|null Null when the query failed.
     */
    public function batch(int $before_id, int $limit): ?array
    {
        $wpdb = $this->wpdb;
        $pattern = self::CIPHERTEXT_PATTERN;
        $rows = $wpdb->get_results($wpdb->prepare('SELECT id, first_name, last_name, email, phone, address_line1, address_line2, city, postal_code, language_code, date_of_birth, gender
				FROM %i WHERE pii_encrypted = 1 AND id < %d AND (
					first_name REGEXP %s OR last_name REGEXP %s OR email REGEXP %s OR phone REGEXP %s
					OR address_line1 REGEXP %s OR address_line2 REGEXP %s OR city REGEXP %s OR postal_code REGEXP %s
					OR language_code REGEXP %s OR date_of_birth REGEXP %s OR gender REGEXP %s
				) ORDER BY id DESC LIMIT %d', $wpdb->prefix . 'amst_guests', $before_id, $pattern, $pattern, $pattern, $pattern, $pattern, $pattern, $pattern, $pattern, $pattern, $pattern, $pattern, $limit), \ARRAY_A);
        if ($this->failed() || !\is_array($rows)) {
            return null;
        }
        return \array_values(\array_filter($rows, 'is_array'));
    }
    /**
     * Fingerprint of the flagged rows: totals over all of them plus a content hash of the newest page.
     *
     * It changes when encrypted rows are added or removed, when the table is restored from a backup and when any of
     * the given newest rows is rewritten. A rewrite in place of older rows only, which keeps the row count, the value
     * lengths and the newest update time, is not detected. The query uses only aggregates that MySQL and SQLite
     * (WordPress Playground) both provide, so no CRC32 or CONCAT.
     *
     * @param list<array<string, mixed>> $newest_rows Newest page from {@see self::batch()}.
     *
     * @return string|null Null when the query failed.
     */
    public function fingerprint(array $newest_rows): ?string
    {
        $wpdb = $this->wpdb;
        $totals = $wpdb->get_row($wpdb->prepare("SELECT COUNT(*) AS row_count, COALESCE(MAX(id), 0) AS max_id, COALESCE(MAX(updated_at), '') AS last_update,\n\t\t\t\t\tCOALESCE(SUM(COALESCE(LENGTH(first_name), 0) + COALESCE(LENGTH(last_name), 0) + COALESCE(LENGTH(email), 0)\n\t\t\t\t\t\t+ COALESCE(LENGTH(phone), 0) + COALESCE(LENGTH(address_line1), 0) + COALESCE(LENGTH(address_line2), 0)\n\t\t\t\t\t\t+ COALESCE(LENGTH(city), 0) + COALESCE(LENGTH(postal_code), 0) + COALESCE(LENGTH(language_code), 0)\n\t\t\t\t\t\t+ COALESCE(LENGTH(date_of_birth), 0) + COALESCE(LENGTH(gender), 0)), 0) AS pii_length\n\t\t\t\tFROM %i WHERE pii_encrypted = 1", $wpdb->prefix . 'amst_guests'), \ARRAY_A);
        if ($this->failed() || !\is_array($totals)) {
            return null;
        }
        return \implode(':', array((string) ($totals['row_count'] ?? '0'), (string) ($totals['max_id'] ?? '0'), (string) ($totals['last_update'] ?? ''), (string) ($totals['pii_length'] ?? '0'), self::content_hash($newest_rows)));
    }
    /**
     * SHA-256 of the id and PII values of the rows, in the given order.
     *
     * @param list<array<string, mixed>> $rows Guest rows.
     */
    private static function content_hash(array $rows): string
    {
        $hash = \hash_init('sha256');
        foreach ($rows as $row) {
            $values = array((string) ($row['id'] ?? ''));
            foreach (\AmeliaStay\Infrastructure\Persistence\Guest\GuestPiiColumns::NAMES as $column) {
                $value = $row[$column] ?? null;
                $values[] = null === $value ? "\x00" : (string) $value;
            }
            \hash_update($hash, \implode('|', $values) . "\n");
        }
        return \hash_final($hash);
    }
    /**
     * Whether the last query reported a database error.
     */
    private function failed(): bool
    {
        return '' !== (string) ($this->wpdb->last_error ?? '');
    }
}
