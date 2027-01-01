<?php

/**
 * Availability, rates, and restrictions MCP ability bindings.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Container\Binding\Mcp;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Availability\Service\AvailabilityCalendarService;
use AmeliaStay\Application\Availability\Service\StaySearchService;
use AmeliaStay\Application\Pricing\Port\StayDiscountFieldsInterface;
use AmeliaStay\Application\Mcp\Service\DefaultPropertyResolver;
use AmeliaStay\Application\Restriction\Service\RestrictionBulkService;
use AmeliaStay\Domain\Availability\Port\ClockProviderInterface;
use AmeliaStay\Domain\RatePlan\Repository\RatePlanRepositoryInterface;
use AmeliaStay\Infrastructure\Persistence\Calendar\CalendarTimelineQuery;
use AmeliaStay\Infrastructure\WP\Abilities\Availability\GetAvailabilityCalendarAbility;
use AmeliaStay\Infrastructure\WP\Abilities\Availability\ListRatePlansAbility;
use AmeliaStay\Infrastructure\WP\Abilities\Availability\SearchStaysAbility;
use AmeliaStay\Infrastructure\WP\Abilities\Availability\UpdateRestrictionsAbility;
use AmeliaStay\Infrastructure\WP\Abilities\Contract\AbilityDefinitionInterface;
use AmeliaStayVendor\League\Container\Container;
use AmeliaStayVendor\Psr\Log\LoggerInterface;
/**
 * Instantiates the 4 core Availability, Rate Plans, and Restrictions abilities.
 */
final class AvailabilityMcpBindings
{
    /**
     * Build availability and pricing ability definitions.
     *
     * @param Container            $container League container.
     * @param LoggerInterface|null $logger    Optional logger.
     *
     * @return array<int, AbilityDefinitionInterface>
     */
    public static function definitions(Container $container, ?LoggerInterface $logger): array
    {
        $resolver = $container->get(DefaultPropertyResolver::class);
        return array(new SearchStaysAbility($resolver, $container->get(StaySearchService::class), $logger), new GetAvailabilityCalendarAbility($resolver, $container->get(AvailabilityCalendarService::class), $container->get(CalendarTimelineQuery::class), $container->get(ClockProviderInterface::class), $logger), new ListRatePlansAbility($resolver, $container->get(RatePlanRepositoryInterface::class), $logger, $container->get(StayDiscountFieldsInterface::class)), new UpdateRestrictionsAbility($resolver, $container->get(RestrictionBulkService::class), $logger));
    }
}
