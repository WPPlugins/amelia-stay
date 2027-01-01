<?php

/**
 * AI apply lock port.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\AiSetup\Port;

defined( 'ABSPATH' ) || exit;

/**
 * One apply at a time per site: taken before the "site already has a property" check and
 * released when the apply is over, so a double click or a second tab cannot create a second
 * property while the first apply still runs.
 */
interface AiApplyLockInterface
{
    /**
     * Take the lock. A lock older than `$stale_after_seconds` was left by a request that died
     * holding it and is taken over.
     *
     * @param int $stale_after_seconds Age after which a held lock counts as abandoned.
     *
     * @return bool False while another apply holds it.
     */
    public function acquire(int $stale_after_seconds): bool;
    /**
     * Release the lock.
     */
    public function release(): void;
}
