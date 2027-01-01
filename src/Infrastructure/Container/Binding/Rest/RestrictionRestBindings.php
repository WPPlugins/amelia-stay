<?php

/**
 * Restriction REST container registrations.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Container\Binding\Rest;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\RatePlan\Service\PricingMutationService;
use AmeliaStay\Application\Restriction\Service\RestrictionBulkService;
use AmeliaStay\Domain\AccommodationType\Repository\AccommodationTypeRepositoryInterface;
use AmeliaStay\Domain\Property\Repository\PropertyRepositoryInterface;
use AmeliaStay\Domain\RatePlan\Repository\RatePlanRepositoryInterface;
use AmeliaStay\Domain\Restriction\Repository\RestrictionRepositoryInterface;
use AmeliaStay\Infrastructure\Persistence\Restriction\RestrictionMapper;
use AmeliaStay\Infrastructure\Persistence\Restriction\WpdbRestrictionRepository;
use AmeliaStay\Infrastructure\WP\Rest\Restriction\PutRestrictionsAction;
use AmeliaStay\Infrastructure\WP\Rest\Restriction\RestrictionController;
use AmeliaStayVendor\League\Container\Container;
/**
 * Registers restriction mapper, repository, action, and controller.
 */
final class RestrictionRestBindings
{
    /**
     * Register restriction dependencies.
     *
     * @param Container $container League container.
     */
    public static function register(Container $container): void
    {
        $container->addShared(RestrictionMapper::class, static fn(): RestrictionMapper => new RestrictionMapper());
        $container->addShared(RestrictionRepositoryInterface::class, function () use ($container): RestrictionRepositoryInterface {
            global $wpdb;
            return new WpdbRestrictionRepository($wpdb, $container->get(RestrictionMapper::class));
        });
        $container->addShared(RestrictionBulkService::class)->addArgument(RestrictionRepositoryInterface::class)->addArgument(AccommodationTypeRepositoryInterface::class)->addArgument(RatePlanRepositoryInterface::class)->addArgument(PricingMutationService::class);
        $container->add(PutRestrictionsAction::class)->addArgument(RestrictionRepositoryInterface::class)->addArgument(AccommodationTypeRepositoryInterface::class)->addArgument(RatePlanRepositoryInterface::class)->addArgument(PricingMutationService::class);
        $container->add(RestrictionController::class)->addArgument(RestrictionRepositoryInterface::class)->addArgument(PropertyRepositoryInterface::class)->addArgument(AccommodationTypeRepositoryInterface::class)->addArgument(RatePlanRepositoryInterface::class)->addArgument(PutRestrictionsAction::class)->addArgument(null)->addArgument(null)->addArgument(PricingMutationService::class);
    }
}
