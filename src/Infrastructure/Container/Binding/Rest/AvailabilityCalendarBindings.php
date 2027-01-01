<?php

/**
 * Public availability calendar container registrations.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Container\Binding\Rest;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Availability\Service\AvailabilityCalendarService;
use AmeliaStay\Domain\AccommodationType\Repository\AccommodationTypeRepositoryInterface;
use AmeliaStay\Domain\Availability\Port\ClockProviderInterface;
use AmeliaStay\Domain\Availability\Repository\CalendarAvailabilityRepositoryInterface;
use AmeliaStay\Domain\Availability\Service\AvailabilityCalendarBuilder;
use AmeliaStay\Domain\Availability\Service\PropertyInventoryLedger;
use AmeliaStay\Domain\Availability\Service\StayDateClosureResolver;
use AmeliaStay\Domain\Property\Repository\PropertyRepositoryInterface;
use AmeliaStay\Domain\RatePlan\Repository\NightlyRateRepositoryInterface;
use AmeliaStay\Domain\RatePlan\Repository\RatePlanRepositoryInterface;
use AmeliaStay\Domain\Restriction\Repository\RestrictionRepositoryInterface;
use AmeliaStay\Domain\Restriction\Service\EffectiveRestrictionResolver;
use AmeliaStay\Domain\Restriction\Service\RestrictionEvaluator;
use AmeliaStay\Infrastructure\WP\Rest\Availability\AvailabilityCalendarController;
use AmeliaStay\Infrastructure\WP\Rest\Middleware\RateLimiter;
use AmeliaStayVendor\League\Container\Container;
/**
 * Registers the property-wide inventory ledger, the closure resolver, the calendar use case and its controller.
 */
final class AvailabilityCalendarBindings
{
    /**
     * Register availability calendar dependencies.
     *
     * @param Container $container League container.
     */
    public static function register(Container $container): void
    {
        $container->addShared(PropertyInventoryLedger::class, static fn(): PropertyInventoryLedger => new PropertyInventoryLedger($container->get(CalendarAvailabilityRepositoryInterface::class), $container->get(ClockProviderInterface::class)));
        $container->addShared(StayDateClosureResolver::class, static fn(): StayDateClosureResolver => new StayDateClosureResolver(new EffectiveRestrictionResolver(), $container->get(RestrictionEvaluator::class)));
        $container->addShared(AvailabilityCalendarBuilder::class, static fn(): AvailabilityCalendarBuilder => new AvailabilityCalendarBuilder());
        $container->addShared(AvailabilityCalendarService::class)->addArgument(PropertyRepositoryInterface::class)->addArgument(AccommodationTypeRepositoryInterface::class)->addArgument(RatePlanRepositoryInterface::class)->addArgument(RestrictionRepositoryInterface::class)->addArgument(NightlyRateRepositoryInterface::class)->addArgument(PropertyInventoryLedger::class)->addArgument(StayDateClosureResolver::class)->addArgument(AvailabilityCalendarBuilder::class)->addArgument(ClockProviderInterface::class);
        $container->add(AvailabilityCalendarController::class)->addArgument(AvailabilityCalendarService::class)->addArgument(RateLimiter::class);
    }
}
