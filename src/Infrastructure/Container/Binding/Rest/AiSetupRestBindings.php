<?php

/**
 * AI setup REST container registrations.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Container\Binding\Rest;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\AiSetup\Service\AiConfirmedPlanGuard;
use AmeliaStay\Application\AiSetup\Service\AiConfirmedPlanMessages;
use AmeliaStay\Application\AiSetup\Service\AiConfirmedPlanStore;
use AmeliaStay\Application\AiSetup\Service\AiEligibilityChecker;
use AmeliaStay\Application\AiSetup\Service\AiInstallationRegistrar;
use AmeliaStay\Application\AiSetup\Service\AiPlanApplyService;
use AmeliaStay\Application\AiSetup\Service\AiPlatformCaller;
use AmeliaStay\Application\AiSetup\Service\AiSessionContextBuilder;
use AmeliaStay\Application\AiSetup\Service\AiSessionStarter;
use AmeliaStay\Application\AiSetup\Service\AiSetupApplicationService;
use AmeliaStay\Domain\AiSetup\Port\AiApplyExecutorInterface;
use AmeliaStay\Domain\AiSetup\Port\AiApplyLockInterface;
use AmeliaStay\Domain\AiSetup\Port\AiPlatformGatewayInterface;
use AmeliaStay\Domain\AiSetup\Port\AiSetupStorageInterface;
use AmeliaStay\Domain\AiSetup\Port\AiSiteInfoInterface;
use AmeliaStay\Domain\Property\Repository\PropertyRepositoryInterface;
use AmeliaStay\Domain\Shared\Port\TransactionManagerInterface;
use AmeliaStay\Infrastructure\Logger\ChannelLoggerInterface;
use AmeliaStay\Infrastructure\WP\AiSetup\WpAiApplyLock;
use AmeliaStay\Infrastructure\WP\AiSetup\WpAiPlatformClient;
use AmeliaStay\Infrastructure\WP\AiSetup\WpAiSetupStorage;
use AmeliaStay\Infrastructure\WP\AiSetup\WpAiSiteInfo;
use AmeliaStay\Infrastructure\WP\Rest\Ai\AiApplyController;
use AmeliaStay\Infrastructure\WP\Rest\Ai\AiSessionController;
use AmeliaStay\Infrastructure\WP\Rest\Ai\AiSetupController;
use AmeliaStay\Infrastructure\WP\Rest\Ai\AiVerificationController;
use AmeliaStay\Infrastructure\WP\Rest\Middleware\RateLimiter;
use AmeliaStayVendor\League\Container\Container;
/**
 * Registers the Welcome AI setup: platform client, storage, site facts, application services and
 * the /admin/ai + /public/ai controllers. The apply executor is bound by {@see AiSetupApplyBindings}.
 */
final class AiSetupRestBindings
{
    /**
     * Register AI setup dependencies.
     *
     * @param Container $container League container.
     */
    public static function register(Container $container): void
    {
        self::register_infrastructure($container);
        self::register_services($container);
        self::register_controllers($container);
    }
    /**
     * Ports implemented over WordPress.
     *
     * @param Container $container League container.
     */
    private static function register_infrastructure(Container $container): void
    {
        $container->addShared(
            AiPlatformGatewayInterface::class,
            // Resolved when first used, so filters added after the container is built still apply.
            static fn(): AiPlatformGatewayInterface => new WpAiPlatformClient(WpAiPlatformClient::resolve_base_url(), $container->get(ChannelLoggerInterface::class))
        );
        $container->addShared(AiSetupStorageInterface::class, static fn(): AiSetupStorageInterface => new WpAiSetupStorage());
        $container->addShared(AiSiteInfoInterface::class, static fn(): AiSiteInfoInterface => new WpAiSiteInfo($container->get(PropertyRepositoryInterface::class)));
        $container->addShared(AiApplyLockInterface::class, static fn(): AiApplyLockInterface => new WpAiApplyLock());
    }
    /**
     * Application services (default clock).
     *
     * @param Container $container League container.
     */
    private static function register_services(Container $container): void
    {
        $container->addShared(AiEligibilityChecker::class)->addArgument(AiSiteInfoInterface::class);
        $container->addShared(AiSessionContextBuilder::class)->addArgument(AiSiteInfoInterface::class);
        $container->addShared(AiInstallationRegistrar::class)->addArgument(AiPlatformGatewayInterface::class)->addArgument(AiSetupStorageInterface::class)->addArgument(AiSiteInfoInterface::class);
        $container->addShared(AiPlatformCaller::class)->addArgument(AiPlatformGatewayInterface::class)->addArgument(AiSetupStorageInterface::class)->addArgument(AiInstallationRegistrar::class);
        $container->addShared(AiConfirmedPlanStore::class)->addArgument(AiSetupStorageInterface::class)->addArgument(AiInstallationRegistrar::class);
        $container->addShared(
            AiConfirmedPlanGuard::class,
            // Translated when first used (a REST request), not while the container is built.
            static fn(): AiConfirmedPlanGuard => new AiConfirmedPlanGuard($container->get(AiConfirmedPlanStore::class), $container->get(AiApplyLockInterface::class), new AiConfirmedPlanMessages(\__('Another setup is being applied right now. Please wait a moment and try again.', 'amelia-stay'), \__('This setup was already created. Change it in Amelia Stay instead.', 'amelia-stay')))
        );
        $container->addShared(AiSessionStarter::class)->addArgument(AiPlatformCaller::class)->addArgument(AiSessionContextBuilder::class)->addArgument(AiConfirmedPlanStore::class)->addArgument(AiConfirmedPlanGuard::class);
        $container->addShared(AiSetupApplicationService::class)->addArgument(AiSetupStorageInterface::class)->addArgument(AiSiteInfoInterface::class)->addArgument(AiEligibilityChecker::class)->addArgument(AiInstallationRegistrar::class)->addArgument(AiPlatformCaller::class)->addArgument(AiSessionContextBuilder::class)->addArgument(AiConfirmedPlanGuard::class)->addArgument(AiSessionStarter::class);
        $container->addShared(AiPlanApplyService::class)->addArgument(AiSetupStorageInterface::class)->addArgument(AiSiteInfoInterface::class)->addArgument(AiConfirmedPlanStore::class)->addArgument(AiPlatformCaller::class)->addArgument(AiApplyExecutorInterface::class)->addArgument(AiApplyLockInterface::class)->addArgument(TransactionManagerInterface::class);
    }
    /**
     * REST controllers.
     *
     * @param Container $container League container.
     */
    private static function register_controllers(Container $container): void
    {
        $container->add(AiSetupController::class)->addArgument(AiSetupApplicationService::class)->addArgument(ChannelLoggerInterface::class);
        $container->add(AiSessionController::class)->addArgument(AiSetupApplicationService::class)->addArgument(ChannelLoggerInterface::class);
        $container->add(AiApplyController::class)->addArgument(AiPlanApplyService::class)->addArgument(ChannelLoggerInterface::class);
        $container->add(AiVerificationController::class)->addArgument(AiSetupApplicationService::class)->addArgument(RateLimiter::class)->addArgument(ChannelLoggerInterface::class);
    }
}
