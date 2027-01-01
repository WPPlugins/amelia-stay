<?php

/**
 * Availability REST container registrations.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Container\Binding\Rest;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Availability\Service\StaySearchService;
use AmeliaStay\Application\Booking\Service\StayQuoteService;
use AmeliaStay\Domain\Availability\Service\AccommodationTypeBookability;
use AmeliaStay\Domain\Availability\Service\PublicStayScope;
use AmeliaStay\Infrastructure\WP\Rest\Search\SearchResultsController;
use AmeliaStayVendor\Psr\Log\LoggerInterface;
use AmeliaStay\Domain\Availability\Port\ClockProviderInterface;
use AmeliaStay\Domain\Availability\Repository\AvailabilityRepositoryInterface;
use AmeliaStay\Domain\Availability\Service\AvailabilityEngine;
use AmeliaStay\Domain\Availability\Service\AvailabilityEngineInterface;
use AmeliaStay\Domain\Availability\Service\NightlyInventoryLedger;
use AmeliaStay\Domain\Property\Repository\PropertyRepositoryInterface;
use AmeliaStay\Domain\RatePlan\Repository\NightlyRateRepositoryInterface;
use AmeliaStay\Domain\RatePlan\Repository\RatePlanRepositoryInterface;
use AmeliaStay\Domain\Restriction\Repository\RestrictionRepositoryInterface;
use AmeliaStay\Domain\Restriction\Service\RestrictionEvaluator;
use AmeliaStay\Domain\AccommodationType\Repository\AccommodationTypeRepositoryInterface;
use AmeliaStay\Infrastructure\Clock\UtcClock;
use AmeliaStay\Infrastructure\Persistence\Availability\WpdbAvailabilityRepository;
use AmeliaStay\Infrastructure\WP\Rest\Availability\AvailabilityController;
use AmeliaStay\Infrastructure\WP\Rest\Middleware\RateLimiter;
use AmeliaStayVendor\League\Container\Container;
/**
 * Registers availability engine, repository, and controller.
 */
final class AvailabilityRestBindings
{
    /**
     * Register availability dependencies.
     *
     * @param Container $container League container.
     */
    public static function register(Container $container): void
    {
        $container->addShared(RestrictionEvaluator::class, static fn(): RestrictionEvaluator => new RestrictionEvaluator());
        $container->addShared(AvailabilityRepositoryInterface::class, static function (): AvailabilityRepositoryInterface {
            global $wpdb;
            return new WpdbAvailabilityRepository($wpdb);
        });
        $container->addShared(ClockProviderInterface::class, static fn(): ClockProviderInterface => new UtcClock());
        $container->addShared(NightlyInventoryLedger::class, static fn(): NightlyInventoryLedger => new NightlyInventoryLedger($container->get(AvailabilityRepositoryInterface::class), $container->get(ClockProviderInterface::class)));
        $container->addShared(AvailabilityEngineInterface::class, function () use ($container): AvailabilityEngineInterface {
            return new AvailabilityEngine($container->get(AvailabilityRepositoryInterface::class), $container->get(RestrictionRepositoryInterface::class), $container->get(RestrictionEvaluator::class), $container->get(NightlyRateRepositoryInterface::class), $container->get(RatePlanRepositoryInterface::class), $container->get(AccommodationTypeRepositoryInterface::class), $container->get(ClockProviderInterface::class));
        });
        $container->addShared(PublicStayScope::class, static fn(): PublicStayScope => new PublicStayScope($container->get(RatePlanRepositoryInterface::class), $container->get(AccommodationTypeRepositoryInterface::class), $container->get(NightlyRateRepositoryInterface::class)));
        $container->addShared(StaySearchService::class, static fn(): StaySearchService => new StaySearchService($container->get(AvailabilityEngineInterface::class), $container->get(PublicStayScope::class), new AccommodationTypeBookability(), $container->get(StayQuoteService::class), $container->get(LoggerInterface::class)));
        $container->add(SearchResultsController::class)->addArgument(StaySearchService::class)->addArgument(RateLimiter::class);
        $container->add(AvailabilityController::class)->addArgument(AvailabilityEngineInterface::class)->addArgument(PropertyRepositoryInterface::class)->addArgument(AccommodationTypeRepositoryInterface::class)->addArgument(RatePlanRepositoryInterface::class)->addArgument(RateLimiter::class);
    }
}
