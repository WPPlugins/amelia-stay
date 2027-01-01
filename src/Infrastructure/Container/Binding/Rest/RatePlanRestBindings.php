<?php

/**
 * Rate plan REST container registrations.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Container\Binding\Rest;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\RatePlan\Service\DerivedRatesOrchestrator;
use AmeliaStay\Application\RatePlan\Service\RatePlanAdminService;
use AmeliaStay\Domain\Finance\Repository\CancellationPolicyRepositoryInterface;
use AmeliaStay\Domain\Property\Repository\PropertyRepositoryInterface;
use AmeliaStay\Domain\RatePlan\Repository\NightlyRateRepositoryInterface;
use AmeliaStay\Domain\RatePlan\Repository\RatePlanRepositoryInterface;
use AmeliaStay\Domain\AccommodationType\Repository\AccommodationTypeRepositoryInterface;
use AmeliaStay\Domain\Shared\Port\TransactionManagerInterface;
use AmeliaStay\Infrastructure\Persistence\RatePlan\WpdbNightlyRateRepository;
use AmeliaStay\Infrastructure\Persistence\RatePlan\WpdbRatePlanRepository;
use AmeliaStay\Infrastructure\WP\Rest\RatePlan\NightlyRateController;
use AmeliaStay\Infrastructure\WP\Rest\RatePlan\RatePlanController;
use AmeliaStay\Application\Pricing\Port\StayDiscountFieldsInterface;
use AmeliaStay\Infrastructure\WP\Rest\RatePlan\Support\RatePlanPayloadBuilder;
use AmeliaStayVendor\League\Container\Container;
use AmeliaStay\Infrastructure\WP\Rest\RatePlan\Support\RatePlanApiEnricher;
use AmeliaStay\Application\RatePlan\Service\PricingMutationService;
use AmeliaStay\Domain\Availability\Port\ClockProviderInterface;
use AmeliaStay\Domain\RatePlan\Repository\PricingSnapshotRepositoryInterface;
use AmeliaStay\Infrastructure\Persistence\RatePlan\WpdbPricingSnapshotRepository;
use AmeliaStay\Infrastructure\Persistence\RatePlan\RateCalendarQuery;
use AmeliaStay\Infrastructure\Persistence\Calendar\CalendarTimelineStatisticsQuery;
/**
 * Registers rate plan repositories, application services, and controllers.
 */
final class RatePlanRestBindings
{
    /**
     * Register rate plan dependencies.
     *
     * @param Container $container League container.
     */
    public static function register(Container $container): void
    {
        $container->addShared(PricingSnapshotRepositoryInterface::class, static function (): PricingSnapshotRepositoryInterface {
            global $wpdb;
            return new WpdbPricingSnapshotRepository($wpdb);
        });
        $container->addShared(RateCalendarQuery::class)->addArgument(PricingSnapshotRepositoryInterface::class)->addArgument(CalendarTimelineStatisticsQuery::class)->addArgument(ClockProviderInterface::class);
        self::register_repositories($container);
        $container->add(RatePlanPayloadBuilder::class)->addArgument(StayDiscountFieldsInterface::class);
        \AmeliaStay\Infrastructure\Container\Binding\Rest\PricingRestBindings::register($container);
        self::register_services($container);
        self::register_controllers($container);
        \AmeliaStay\Infrastructure\Container\Binding\Rest\RatePlanSetupBindings::register($container);
    }
    /**
     * Register repositories.
     *
     * @param Container $container League container.
     */
    private static function register_repositories(Container $container): void
    {
        $container->addShared(RatePlanRepositoryInterface::class, static function () use ($container): RatePlanRepositoryInterface {
            global $wpdb;
            return new WpdbRatePlanRepository($wpdb, $container->get(StayDiscountFieldsInterface::class));
        });
        $container->addShared(NightlyRateRepositoryInterface::class, static function (): NightlyRateRepositoryInterface {
            global $wpdb;
            return new WpdbNightlyRateRepository($wpdb);
        });
    }
    /**
     * Register application services.
     *
     * @param Container $container League container.
     */
    private static function register_services(Container $container): void
    {
        $container->addShared(DerivedRatesOrchestrator::class, function () use ($container): DerivedRatesOrchestrator {
            return new DerivedRatesOrchestrator($container->get(NightlyRateRepositoryInterface::class), $container->get(RatePlanRepositoryInterface::class));
        });
        $container->addShared(RatePlanAdminService::class, function () use ($container): RatePlanAdminService {
            return new RatePlanAdminService($container->get(RatePlanRepositoryInterface::class), $container->get(CancellationPolicyRepositoryInterface::class), $container->get(DerivedRatesOrchestrator::class), $container->get(TransactionManagerInterface::class), $container->get(PricingMutationService::class), $container->get(StayDiscountFieldsInterface::class));
        });
    }
    /**
     * Register controllers.
     *
     * @param Container $container League container.
     */
    private static function register_controllers(Container $container): void
    {
        $container->addShared(RatePlanApiEnricher::class, static function () use ($container): RatePlanApiEnricher {
            return new RatePlanApiEnricher($container->get(RatePlanRepositoryInterface::class), $container->get(StayDiscountFieldsInterface::class));
        });
        $container->add(RatePlanController::class, function () use ($container): RatePlanController {
            return new RatePlanController($container->get(RatePlanRepositoryInterface::class), $container->get(PropertyRepositoryInterface::class), $container->get(RatePlanAdminService::class), $container->get(RatePlanPayloadBuilder::class), $container->get(RatePlanApiEnricher::class));
        });
        $container->add(NightlyRateController::class, function () use ($container): NightlyRateController {
            return new NightlyRateController($container->get(NightlyRateRepositoryInterface::class), $container->get(PropertyRepositoryInterface::class), null, null, null, $container->get(RateCalendarQuery::class));
        });
    }
}
