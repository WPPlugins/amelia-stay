<?php

/**
 * MCP Resource and Prompt ability bindings.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Container\Binding\Mcp;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\AccommodationType\Repository\AccommodationTypeRepositoryInterface;
use AmeliaStay\Domain\Property\Repository\PropertyRepositoryInterface;
use AmeliaStay\Domain\RatePlan\Repository\RatePlanRepositoryInterface;
use AmeliaStay\Infrastructure\WP\Abilities\Contract\AbilityDefinitionInterface;
use AmeliaStay\Infrastructure\WP\Abilities\Prompt\FrontDeskBriefingPromptAbility;
use AmeliaStay\Infrastructure\WP\Abilities\Prompt\GuidedReservationPromptAbility;
use AmeliaStay\Infrastructure\WP\Abilities\Prompt\RateAvailabilityAuditPromptAbility;
use AmeliaStay\Infrastructure\WP\Abilities\Resource\ConventionsResourceAbility;
use AmeliaStay\Infrastructure\WP\Abilities\Resource\PortfolioSnapshotResourceAbility;
use AmeliaStay\Infrastructure\Container\ContainerFactory;
use AmeliaStay\Infrastructure\Module\McpFeatureProviderInterface;
use AmeliaStayVendor\League\Container\Container;
use AmeliaStayVendor\Psr\Log\LoggerInterface;
/**
 * Instantiates the 2 MCP Resources and 3 MCP Prompts.
 */
final class DiscoveryMcpBindings
{
    /**
     * Build resource and prompt ability definitions.
     *
     * @param Container            $container League container.
     * @param LoggerInterface|null $logger    Optional logger.
     *
     * @return array<int, AbilityDefinitionInterface>
     */
    public static function definitions(Container $container, ?LoggerInterface $logger): array
    {
        return array(new ConventionsResourceAbility($logger), new PortfolioSnapshotResourceAbility($container->get(PropertyRepositoryInterface::class), $container->get(AccommodationTypeRepositoryInterface::class), $container->get(RatePlanRepositoryInterface::class), static fn(): array => self::module_features($container), $logger), new FrontDeskBriefingPromptAbility($logger), new GuidedReservationPromptAbility($logger), new RateAvailabilityAuditPromptAbility($logger));
    }
    /**
     * Features the accepted modules report, read when the snapshot is requested.
     *
     * @param Container $container League container.
     * @return array<string, bool>
     */
    private static function module_features(Container $container): array
    {
        $features = array();
        foreach (ContainerFactory::get_module_registry()->all() as $module) {
            if ($module instanceof McpFeatureProviderInterface) {
                $features += $module->mcp_features($container);
            }
        }
        return $features;
    }
}
