<?php

/**
 * Site-scoped user option for permanently dismissed admin notices.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\UserOptions;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Notice\Port\DismissedNoticeStore;
use AmeliaStay\Infrastructure\WP\Lock\WPTransientLockManager;
/** Persists dismissals in a site-scoped WordPress user option. */
final class WpDismissedNoticeStore implements DismissedNoticeStore
{
    /**
     * @var WPTransientLockManager
     * @readonly
     */
    private WPTransientLockManager $locks;
    public const OPTION_KEY = 'ameliastay_dismissed_notices';
    /**
     * Constructor.
     *
     * @param WPTransientLockManager $locks Serializes updates to a user's dismissal map.
     */
    public function __construct(WPTransientLockManager $locks)
    {
        $this->locks = $locks;
    }
    /**
     * Read the dismissal map, discarding malformed dates.
     *
     * @param int $user_id WordPress user ID.
     */
    public function load(int $user_id): array
    {
        $stored = \get_user_option(self::OPTION_KEY, $user_id);
        return \is_array($stored) ? \array_filter($stored, 'is_string') : array();
    }
    /**
     * Record the first dismissal date under the user lock.
     *
     * @param int    $user_id      WordPress user ID.
     * @param string $id           Notice ID.
     * @param string $dismissed_at UTC timestamp.
     * @throws \RuntimeException When the dismissal cannot be persisted.
     */
    public function record(int $user_id, string $id, string $dismissed_at): void
    {
        $key = 'dismissed_notices_' . $user_id;
        if (!$this->locks->acquire($key, 30)) {
            throw new \RuntimeException('Could not acquire the user notice dismissal lock.');
        }
        try {
            $dismissed = $this->load($user_id);
            if (isset($dismissed[$id])) {
                return;
            }
            $dismissed[$id] = $dismissed_at;
            if (\false === \update_user_option($user_id, self::OPTION_KEY, $dismissed)) {
                throw new \RuntimeException('Could not persist the user notice dismissal.');
            }
        } finally {
            $this->locks->release($key);
        }
    }
}
