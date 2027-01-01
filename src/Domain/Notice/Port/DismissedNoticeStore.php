<?php

/**
 * Per-user notice dismissal persistence.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Notice\Port;

defined( 'ABSPATH' ) || exit;

interface DismissedNoticeStore
{
    /**
     * Read the user's dismissal dates.
     *
     * @param int $user_id WordPress user ID.
     * @return array<string, string>
     */
    public function load(int $user_id): array;
    /**
     * Record a dismissal, preserving the first date and any other dismissals.
     *
     * @param int    $user_id      WordPress user ID.
     * @param string $id           Notice ID.
     * @param string $dismissed_at UTC timestamp.
     */
    public function record(int $user_id, string $id, string $dismissed_at): void;
}
