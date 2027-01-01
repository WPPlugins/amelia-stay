<?php

/**
 * Public catalog REST container registrations.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Container\Binding\Rest;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Availability\Port\ClockProviderInterface;
use AmeliaStay\Domain\Availability\Service\PublicStayScope;
use AmeliaStay\Application\Booking\Service\BookingPolicyResolver;
use AmeliaStay\Application\Catalog\Service\PublicCatalogService;
use AmeliaStay\Application\Finance\Port\BookingPolicyWordingInterface;
use AmeliaStay\Application\Finance\Service\BookingPolicySummaryService;
use AmeliaStay\Domain\AccommodationType\Repository\AccommodationTypeRepositoryInterface;
use AmeliaStay\Domain\Amenity\Repository\AmenityRepositoryInterface;
use AmeliaStay\Domain\Property\Repository\PropertyRepositoryInterface;
use AmeliaStay\Domain\RatePlan\Repository\RatePlanRepositoryInterface;
use AmeliaStay\Infrastructure\WP\Rest\AccommodationType\AccommodationTypePhotoResolver;
use AmeliaStay\Infrastructure\WP\Rest\Catalog\PublicCatalogController;
use AmeliaStay\Infrastructure\WP\Rest\Catalog\PublicCatalogPayloadBuilder;
use AmeliaStay\Infrastructure\WP\Rest\Middleware\RateLimiter;
use AmeliaStay\Infrastructure\WP\Translations\Guest\BookingPolicyWording;
use AmeliaStayVendor\League\Container\Container;
/**
 * Registers the public catalog read, its response builder and its controller.
 */
final class CatalogRestBindings
{
    /**
     * Register catalog dependencies.
     *
     * @param Container $container League container.
     */
    public static function register(Container $container): void
    {
        $container->addShared(BookingPolicyWordingInterface::class, BookingPolicyWording::class);
        $container->addShared(BookingPolicySummaryService::class)->addArgument(BookingPolicyWordingInterface::class);
        $container->addShared(AccommodationTypePhotoResolver::class);
        $container->addShared(PublicCatalogService::class)->addArgument(PropertyRepositoryInterface::class)->addArgument(AccommodationTypeRepositoryInterface::class)->addArgument(AmenityRepositoryInterface::class)->addArgument(RatePlanRepositoryInterface::class)->addArgument(BookingPolicyResolver::class)->addArgument(PublicStayScope::class)->addArgument(ClockProviderInterface::class);
        $container->addShared(PublicCatalogPayloadBuilder::class)->addArgument(AccommodationTypePhotoResolver::class)->addArgument(BookingPolicySummaryService::class);
        $container->add(PublicCatalogController::class)->addArgument(PublicCatalogService::class)->addArgument(PublicCatalogPayloadBuilder::class)->addArgument(RateLimiter::class);
    }
}
