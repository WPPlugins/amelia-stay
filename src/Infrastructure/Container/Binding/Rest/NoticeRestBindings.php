<?php

/**
 * Notice service and REST container registrations.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Container\Binding\Rest;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Notice\DismissNoticeService;
use AmeliaStay\Domain\Availability\Port\ClockProviderInterface;
use AmeliaStay\Domain\Notice\Port\DismissedNoticeStore;
use AmeliaStay\Infrastructure\WP\Lock\WPTransientLockManager;
use AmeliaStay\Infrastructure\WP\Rest\Notice\DismissNoticeController;
use AmeliaStay\Infrastructure\WP\UserOptions\WpDismissedNoticeStore;
use AmeliaStayVendor\League\Container\Container;
/** Wires the notice port, service and admin controller. */
final class NoticeRestBindings
{
    /**
     * Register notice dependencies.
     *
     * @param Container $container League container.
     */
    public static function register(Container $container): void
    {
        $container->addShared(DismissedNoticeStore::class, static fn(): DismissedNoticeStore => new WpDismissedNoticeStore(new WPTransientLockManager()));
        $container->addShared(DismissNoticeService::class, static fn(): DismissNoticeService => new DismissNoticeService($container->get(DismissedNoticeStore::class), $container->get(ClockProviderInterface::class), self::ids()));
        $container->add(DismissNoticeController::class)->addArgument(DismissNoticeService::class);
    }
    /**
     * IDs of the admin notices a user can close permanently, as plugins register them.
     *
     * @return list<string>
     */
    private static function ids(): array
    {
        /**
         * Filters the IDs of the admin notices a user can close permanently.
         *
         * An ID has only lowercase letters, digits and hyphens. The admin app receives the ones the
         * signed-in user closed as `dismissedNotices` and closes one with POST admin/notices/{id}/dismiss.
         *
         * @since 1.3.1
         *
         * @param list<string> $ids Notice IDs.
         */
        $ids = \apply_filters('ameliastay_dismissible_admin_notices', array());
        return \is_array($ids) ? \array_values(\array_filter($ids, '\is_string')) : array();
    }
}
