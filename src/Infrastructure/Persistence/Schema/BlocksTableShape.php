<?php

/**
 * Required structure of the blocks table.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Persistence\Schema;

defined( 'ABSPATH' ) || exit;

/**
 * Compares the stored table with what block writes and calendar imports rely on; it changes nothing.
 *
 * Column definitions come from SHOW COLUMNS, whose defaults look the same on MySQL and MariaDB.
 * MySQL 8 leaves out the display width of integers. Constraints are compared by their columns,
 * because their names depend on the site prefix and on the release that created them.
 */
final class BlocksTableShape
{
    /**
     * @var object
     */
    private object $wpdb;
    /**
     * @var string
     */
    private string $prefix;
    /**
     * Required definition per column: type pattern, `Null` and default, then the pattern of other
     * types that hold the same kind of value, so changing the column to the required type is safe.
     *
     * @var array<string,array{string,string,string|null,string}>
     */
    private const COLUMNS = array('feed_id' => array('/^bigint(\(\d+\))? unsigned$/', 'YES', null, '/^(tiny|small|medium|big)?int\b/'), 'uid' => array('/^varchar\(255\)$/', 'YES', null, '/^varchar\((\d{1,2}|1\d\d|2[0-4]\d|25[0-5])\)$/'), 'last_seen_at' => array('/^datetime$/', 'YES', null, '/^(datetime|timestamp)$/'), 'source' => array("/^enum\\((?=.*'manual')(?=.*'ical')/", 'NO', 'ical', '/^(enum|varchar|char)\(/'), 'notes' => array('/^(medium|long)?text$/', 'YES', null, '/^(varchar\(\d+\)|(tiny|medium|long)?text)$/'), 'created_by' => array('/^bigint(\(\d+\))? unsigned$/', 'NO', '0', '/^(tiny|small|medium|big)?int\b/'), 'updated_at' => array('/^datetime$/', 'YES', null, '/^(datetime|timestamp)$/'));
    /**
     * Required foreign keys: columns, parent table, parent columns and delete rule. `feed` only on a
     * site with the table of the connections, which the calendar module creates together with the key.
     */
    private const FOREIGN_KEYS = array('accommodation' => 'property_id,accommodation_id>accommodations(property_id,id) RESTRICT', 'accommodation_type' => 'property_id,accommodation_type_id>accommodation_types(property_id,id) CASCADE', 'feed' => 'feed_id>ical_feeds(id) CASCADE', 'property' => 'property_id>properties(id) CASCADE');
    /**
     * Constructor.
     *
     * @param object $wpdb WordPress database connection.
     * @param string $prefix Plugin table prefix of the site.
     */
    public function __construct(object $wpdb, string $prefix)
    {
        $this->wpdb = $wpdb;
        $this->prefix = $prefix;
    }
    /**
     * Columns that are missing or defined differently.
     *
     * @return array<string,string> `missing`, `repairable` or `unexpected` by column name.
     * @throws \RuntimeException On inspection failure.
     */
    public function wrong_columns(): array
    {
        $wpdb = $this->wpdb;
        $stored = array();
        foreach ($this->checked($wpdb->get_results($wpdb->prepare('SHOW COLUMNS FROM %i', $this->prefix . 'ical_blocks'), \ARRAY_A)) as $row) {
            $stored[(string) $row['Field']] = $row;
        }
        $wrong = array();
        foreach (self::COLUMNS as $name => $required) {
            if (!isset($stored[$name])) {
                $wrong[$name] = 'missing';
                continue;
            }
            $type = \strtolower((string) $stored[$name]['Type']);
            if (1 !== \preg_match($required[0], $type) || $required[1] !== $stored[$name]['Null'] || $required[2] !== $stored[$name]['Default']) {
                $wrong[$name] = 1 === \preg_match($required[3], $type) && !$this->has_other_values($name) ? 'repairable' : 'unexpected';
            }
        }
        return $wrong;
    }
    /**
     * Whether one unique index covers exactly the connection and the event id. Without it an import
     * inserts its events again on every run.
     *
     * @throws \RuntimeException On inspection failure.
     */
    public function has_event_key(): bool
    {
        $indexes = array();
        foreach ($this->indexes() as $row) {
            if (0 === (int) $row['Non_unique']) {
                $indexes[(string) $row['Key_name']][(int) $row['Seq_in_index']] = $row['Column_name'] . (null === $row['Sub_part'] ? '' : '(prefix)');
            }
        }
        return \in_array(array(1 => 'feed_id', 2 => 'uid'), $indexes, \true);
    }
    /**
     * Whether an index already has the name of the event key.
     *
     * @throws \RuntimeException On inspection failure.
     */
    public function event_key_name_is_taken(): bool
    {
        return \in_array('uq_ical_blocks_feed_uid', \array_column($this->indexes(), 'Key_name'), \true);
    }
    /**
     * Required foreign keys the table does not have.
     *
     * @return list<string> Keys of {@see self::FOREIGN_KEYS}.
     * @throws \RuntimeException On inspection failure.
     */
    public function missing_foreign_keys(): array
    {
        $wpdb = $this->wpdb;
        $rows = $wpdb->get_results($wpdb->prepare('SELECT k.CONSTRAINT_NAME AS name, k.COLUMN_NAME AS child, k.REFERENCED_TABLE_NAME AS parent_table, k.REFERENCED_COLUMN_NAME AS parent, r.DELETE_RULE AS delete_rule
				FROM information_schema.KEY_COLUMN_USAGE k
				JOIN information_schema.REFERENTIAL_CONSTRAINTS r ON r.CONSTRAINT_SCHEMA = k.CONSTRAINT_SCHEMA AND r.TABLE_NAME = k.TABLE_NAME AND r.CONSTRAINT_NAME = k.CONSTRAINT_NAME
				WHERE k.CONSTRAINT_SCHEMA = DATABASE() AND k.TABLE_NAME = %s AND k.REFERENCED_TABLE_NAME IS NOT NULL
				ORDER BY k.CONSTRAINT_NAME, k.ORDINAL_POSITION', $this->prefix . 'ical_blocks'), \ARRAY_A);
        $stored = array();
        foreach ($this->checked($rows) as $row) {
            $key = (string) $row['name'];
            $stored[$key]['child'][] = $row['child'];
            $stored[$key]['parent'][] = $row['parent'];
            // InnoDB treats NO ACTION as RESTRICT; servers on Windows and macOS lower the case of table names.
            $stored[$key]['table'] = \strtolower((string) $row['parent_table']);
            $stored[$key]['rule'] = 'NO ACTION' === $row['delete_rule'] ? 'RESTRICT' : $row['delete_rule'];
        }
        $found = \array_map(static fn(array $key): string => \implode(',', $key['child']) . '>' . $key['table'] . '(' . \implode(',', $key['parent']) . ') ' . $key['rule'], $stored);
        $prefix = \strtolower($this->prefix);
        $needed = self::FOREIGN_KEYS;
        if (!\AmeliaStay\Infrastructure\Persistence\Schema\ModuleTables::exists($wpdb, 'ical_feeds')) {
            unset($needed['feed']);
        }
        return \array_keys(\array_filter($needed, static fn(string $key): bool => !\in_array(\str_replace('>', '>' . $prefix, $key), $found, \true)));
    }
    /**
     * Whether the source column holds values the required type cannot store.
     *
     * @param string $column Column name.
     * @throws \RuntimeException On inspection failure.
     */
    private function has_other_values(string $column): bool
    {
        if ('source' !== $column) {
            return \false;
        }
        $wpdb = $this->wpdb;
        return array() !== $this->checked($wpdb->get_results($wpdb->prepare("SELECT id FROM %i WHERE source IS NULL OR source NOT IN ('manual', 'ical') LIMIT 1", $this->prefix . 'ical_blocks'), \ARRAY_A));
    }
    /**
     * Index columns of the table.
     *
     * @return array<int,array<string,mixed>>
     * @throws \RuntimeException On inspection failure.
     */
    private function indexes(): array
    {
        $wpdb = $this->wpdb;
        return $this->checked($wpdb->get_results($wpdb->prepare('SHOW INDEX FROM %i', $this->prefix . 'ical_blocks'), \ARRAY_A));
    }
    /**
     * Rows of an inspection query.
     *
     * @param mixed $rows Query result.
     * @return array<int,array<string,mixed>>
     * @throws \RuntimeException When the query failed.
     */
    private function checked($rows): array
    {
        if ('' !== (string) $this->wpdb->last_error || !\is_array($rows)) {
            throw new \RuntimeException('Cannot inspect the blocks table.');
        }
        return $rows;
    }
}
