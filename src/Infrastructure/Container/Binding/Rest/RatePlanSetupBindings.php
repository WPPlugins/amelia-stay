<?php

/**
 * Rate plan setup dependencies.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Container\Binding\Rest;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Pricing\Port\StayDiscountFieldsInterface;
use AmeliaStay\Application\RatePlan\Service\PricingMutationService;
use AmeliaStay\Application\RatePlan\Service\PricingProjectionWriter;
use AmeliaStay\Application\RatePlan\Service\RatePlanAdminService;
use AmeliaStay\Application\RatePlan\Service\RatePlanDraftPreview;
use AmeliaStay\Application\RatePlan\Service\RatePlanSetupPricing;
use AmeliaStay\Application\RatePlan\Service\RatePlanSetupService;
use AmeliaStay\Domain\Availability\Port\ClockProviderInterface;
use AmeliaStay\Domain\RatePlan\Repository\PricingSnapshotRepositoryInterface;
use AmeliaStay\Domain\RatePlan\Repository\RatePlanRepositoryInterface;
use AmeliaStay\Domain\RatePlan\Repository\RatePlanSetupRepositoryInterface;
use AmeliaStay\Infrastructure\Persistence\RatePlan\WpdbRatePlanSetupRepository;
use AmeliaStay\Infrastructure\WP\Rest\RatePlan\RatePlanSetupController;
use AmeliaStay\Infrastructure\WP\Rest\RatePlan\Support\RatePlanPayloadBuilder;
use AmeliaStayVendor\League\Container\Container;
/** Reuses the property's existing pricing lock, planner and audit boundary. */
final class RatePlanSetupBindings
{
    /**
     * Register the setup workflow.
     *
     * @param Container $container Container.
     */
    public static function register(Container $container): void
    {
        $container->addShared(RatePlanSetupRepositoryInterface::class, static function (): RatePlanSetupRepositoryInterface {
            global $wpdb;
            return new WpdbRatePlanSetupRepository($wpdb);
        });
        $container->addShared(RatePlanDraftPreview::class)->addArgument(PricingSnapshotRepositoryInterface::class);
        $container->addShared(RatePlanSetupPricing::class)->addArgument(PricingSnapshotRepositoryInterface::class)->addArgument(PricingProjectionWriter::class)->addArgument(ClockProviderInterface::class);
        $container->addShared(RatePlanSetupService::class)->addArgument(RatePlanSetupRepositoryInterface::class)->addArgument(RatePlanRepositoryInterface::class)->addArgument(RatePlanAdminService::class)->addArgument(RatePlanSetupPricing::class)->addArgument(PricingMutationService::class)->addArgument(StayDiscountFieldsInterface::class);
        $container->add(RatePlanSetupController::class)->addArgument(RatePlanSetupService::class)->addArgument(RatePlanSetupRepositoryInterface::class)->addArgument(RatePlanDraftPreview::class)->addArgument(RatePlanPayloadBuilder::class);
    }
}
