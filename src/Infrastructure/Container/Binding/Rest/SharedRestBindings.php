<?php

/**
 * Shared REST container registrations.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Container\Binding\Rest;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Shared\Port\EventDispatcherInterface;
use AmeliaStay\Domain\Shared\Port\HtmlEscaperInterface;
use AmeliaStay\Domain\Shared\Port\TransactionManagerInterface;
use AmeliaStay\Infrastructure\Persistence\WpdbTransactionManager;
use AmeliaStay\Infrastructure\WP\Adapter\WordPressActionEventDispatcher;
use AmeliaStay\Infrastructure\WP\Adapter\WordPressHtmlEscaper;
use AmeliaStay\Infrastructure\WP\Rest\Middleware\RateLimiter;
use AmeliaStay\Domain\Shared\Port\LockManagerInterface;
use AmeliaStay\Infrastructure\WP\Lock\WPTransientLockManager;
use AmeliaStay\Domain\Calendar\ExternalBlockCapacityConflictDetector;
use AmeliaStay\Domain\Availability\Service\NightlyInventoryLedger;
use AmeliaStay\Domain\AccommodationType\Repository\AccommodationTypeRepositoryInterface;
use AmeliaStay\Domain\Availability\Port\ClockProviderInterface;
use AmeliaStayVendor\League\Container\Container;
/**
 * Registers cross-cutting REST dependencies used by multiple verticals.
 */
final class SharedRestBindings
{
    /**
     * Register shared REST dependencies.
     *
     * @param Container $container League container.
     */
    public static function register(Container $container): void
    {
        $container->addShared(LockManagerInterface::class, static fn(): LockManagerInterface => new WPTransientLockManager());
        $container->addShared(ExternalBlockCapacityConflictDetector::class, static function () use ($container): ExternalBlockCapacityConflictDetector {
            return new ExternalBlockCapacityConflictDetector($container->get(NightlyInventoryLedger::class), $container->get(AccommodationTypeRepositoryInterface::class), $container->get(ClockProviderInterface::class));
        });
        $container->addShared(RateLimiter::class);
        $container->addShared(TransactionManagerInterface::class, static function (): TransactionManagerInterface {
            global $wpdb;
            return new WpdbTransactionManager($wpdb);
        });
        $container->addShared(EventDispatcherInterface::class, static fn(): EventDispatcherInterface => new WordPressActionEventDispatcher());
        $container->addShared(HtmlEscaperInterface::class, static fn(): HtmlEscaperInterface => new WordPressHtmlEscaper());
    }
}
