<?php

/**
 * A repository's own transaction, or the caller's when one is open.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Persistence;

defined( 'ABSPATH' ) || exit;

/**
 * START TRANSACTION / COMMIT / ROLLBACK for a repository that saves several rows at once.
 *
 * While a transaction opened through {@see WpdbTransactionManager} is active on the connection
 * (an AI setup run applies every entity in one), the statements are not sent and the rows join
 * the caller's unit of work, which the caller commits or rolls back as a whole. A nested
 * START TRANSACTION would implicitly commit the caller's work and break its rollback.
 */
final class WpdbLocalTransaction
{
    /**
     * @var object
     * @readonly
     */
    private object $wpdb;
    /**
     * Whether this instance starts and ends the transaction.
     *
     * @var bool
     */
    private bool $owns;
    /**
     * Constructor.
     *
     * @param object $wpdb wpdb or compatible (must implement query(string): mixed).
     */
    public function __construct(object $wpdb)
    {
        $this->wpdb = $wpdb;
        $this->owns = !\AmeliaStay\Infrastructure\Persistence\WpdbTransactionManager::has_active_transaction($wpdb);
    }
    /**
     * Start the transaction, unless joining the caller's.
     *
     * @return bool False when START TRANSACTION failed.
     */
    public function begin(): bool
    {
        return !$this->owns || \false !== $this->wpdb->query('START TRANSACTION');
    }
    /**
     * Commit the transaction, unless the caller's transaction ends it.
     *
     * @return bool False when COMMIT failed.
     */
    public function commit(): bool
    {
        return !$this->owns || \false !== $this->wpdb->query('COMMIT');
    }
    /**
     * Roll back the transaction this instance started; the caller's is the caller's to end.
     */
    public function rollback(): void
    {
        if ($this->owns) {
            $this->wpdb->query('ROLLBACK');
        }
    }
}
