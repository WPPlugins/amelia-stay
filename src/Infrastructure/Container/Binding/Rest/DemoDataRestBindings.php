<?php

/**
 * Demo data REST container registrations.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Container\Binding\Rest;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\AiSetup\Service\AiPlanApplyService;
use AmeliaStay\Application\Booking\Service\AdminBookingCreationService;
use AmeliaStay\Application\Booking\Service\BookingCancellationService;
use AmeliaStay\Application\Booking\Service\BookingStatusTransitionService;
use AmeliaStay\Application\Setup\Demo\DemoBookingSeeder;
use AmeliaStay\Application\Setup\Demo\DemoBookingSeederInterface;
use AmeliaStay\Application\Setup\Service\BookingPageService;
use AmeliaStay\Application\Setup\Service\DemoDataService;
use AmeliaStay\Domain\Accommodation\Repository\AccommodationRepositoryInterface;
use AmeliaStay\Domain\AccommodationType\Repository\AccommodationTypeRepositoryInterface;
use AmeliaStay\Domain\AiSetup\Port\AiApplyLockInterface;
use AmeliaStay\Domain\AiSetup\Port\AiSetupStorageInterface;
use AmeliaStay\Domain\Availability\Port\ClockProviderInterface;
use AmeliaStay\Domain\Property\Repository\PropertyRepositoryInterface;
use AmeliaStay\Domain\RatePlan\Repository\RatePlanRepositoryInterface;
use AmeliaStay\Domain\Setup\Port\DemoDataPurgerInterface;
use AmeliaStay\Domain\Setup\Port\DemoStateStorageInterface;
use AmeliaStay\Domain\Shared\Port\TransactionManagerInterface;
use AmeliaStay\Infrastructure\Persistence\Setup\WpdbDemoDataPurger;
use AmeliaStay\Infrastructure\WP\Rest\Setup\DemoDataController;
use AmeliaStay\Infrastructure\WP\Setup\WpDemoStateStorage;
use AmeliaStayVendor\League\Container\Container;
/**
 * Registers "Explore with demo data": its record, the purger, the booking seeder, the service and
 * the /admin/setup/demo endpoint.
 */
final class DemoDataRestBindings
{
    /**
     * Register demo data dependencies.
     *
     * @param Container $container League container.
     */
    public static function register(Container $container): void
    {
        $container->addShared(DemoStateStorageInterface::class, static fn(): DemoStateStorageInterface => new WpDemoStateStorage());
        $container->addShared(DemoDataPurgerInterface::class, static function (): DemoDataPurgerInterface {
            global $wpdb;
            return new WpdbDemoDataPurger($wpdb);
        });
        $container->addShared(DemoBookingSeederInterface::class, DemoBookingSeeder::class)->addArguments(array(AdminBookingCreationService::class, BookingCancellationService::class, BookingStatusTransitionService::class, AccommodationTypeRepositoryInterface::class, ClockProviderInterface::class, RatePlanRepositoryInterface::class, AccommodationRepositoryInterface::class));
        $container->addShared(DemoDataService::class)->addArguments(array(AiPlanApplyService::class, PropertyRepositoryInterface::class, DemoBookingSeederInterface::class, DemoStateStorageInterface::class, DemoDataPurgerInterface::class, AiSetupStorageInterface::class, TransactionManagerInterface::class, BookingPageService::class, AiApplyLockInterface::class));
        $container->add(DemoDataController::class)->addArgument(DemoDataService::class);
    }
}
