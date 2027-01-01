<?php

/**
 * Read and dismiss the admin notices a user can close permanently.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Notice;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Availability\Port\ClockProviderInterface;
use AmeliaStay\Domain\Notice\Port\DismissedNoticeStore;
/** Applies the list of registered notices to per-user notice dismissal. */
final class DismissNoticeService
{
    /**
     * @var DismissedNoticeStore
     * @readonly
     */
    private DismissedNoticeStore $store;
    /**
     * @var ClockProviderInterface
     * @readonly
     */
    private ClockProviderInterface $clock;
    /**
     * @var array
     * @readonly
     */
    private array $ids = array();
    /**
     * Constructor.
     *
     * @param DismissedNoticeStore   $store Dismissal persistence.
     * @param ClockProviderInterface $clock UTC clock.
     * @param array                  $ids   Registered notice IDs.
     * @phpstan-param list<string> $ids
     */
    public function __construct(DismissedNoticeStore $store, ClockProviderInterface $clock, array $ids = array())
    {
        $this->store = $store;
        $this->clock = $clock;
        $this->ids = $ids;
    }
    /**
     * Registered IDs this user has already dismissed.
     *
     * @param int $user_id WordPress user ID.
     * @return list<string>
     */
    public function dismissed_ids(int $user_id): array
    {
        return \array_values(\array_intersect($this->ids, \array_keys($this->store->load($user_id))));
    }
    /**
     * Dismiss a registered notice, or return false for an unknown ID.
     *
     * @param int    $user_id WordPress user ID.
     * @param string $id      Notice ID.
     */
    public function dismiss(int $user_id, string $id): bool
    {
        if (!\in_array($id, $this->ids, \true)) {
            return \false;
        }
        $this->store->record($user_id, $id, $this->clock->now()->format(\DATE_ATOM));
        return \true;
    }
}
