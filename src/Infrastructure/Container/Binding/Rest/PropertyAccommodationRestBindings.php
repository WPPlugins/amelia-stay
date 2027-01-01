<?php

/**
 * Property, accommodation type, and accommodation REST container registrations.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Container\Binding\Rest;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\WP\Rest\Calendar\AvailabilityBlockController;
use AmeliaStay\Application\Availability\Service\AvailabilityBlockService;
use AmeliaStay\Domain\Availability\Repository\AvailabilityBlockRepositoryInterface;
use AmeliaStay\Domain\Availability\Repository\AvailabilityRepositoryInterface;
use AmeliaStay\Infrastructure\Persistence\Availability\WpdbAvailabilityBlockRepository;
use AmeliaStay\Domain\Availability\Port\ExternalCalendarConnectionsInterface;
use AmeliaStay\Domain\Availability\Port\ExternalBlockReaderInterface;
use AmeliaStay\Domain\Availability\Service\PublicStayScope;
use AmeliaStay\Application\Finance\Service\PropertyDefaultPolicyService;
use AmeliaStay\Application\Property\Service\PropertyCreationService;
use AmeliaStay\Application\Property\Port\PropertySettingsFieldsInterface;
use AmeliaStay\Application\Accommodation\Service\AccommodationBookingImpactService;
use AmeliaStay\Application\Accommodation\Service\AccommodationDeletionService;
use AmeliaStay\Application\Accommodation\Service\AccommodationTypeDeletionService;
use AmeliaStay\Application\Accommodation\Service\AccommodationInventoryLock;
use AmeliaStay\Application\Accommodation\Service\AccommodationUpdateService;
use AmeliaStay\Application\Accommodation\Service\AccommodationServicePeriodService;
use AmeliaStay\Application\Booking\Service\BookingAssignmentExecutor;
use AmeliaStay\Domain\Booking\Repository\BookingRepositoryInterface;
use AmeliaStay\Domain\Shared\Port\TransactionManagerInterface;
use AmeliaStay\Domain\Amenity\Repository\AmenityCategoryRepositoryInterface;
use AmeliaStay\Domain\Amenity\Repository\AmenityRepositoryInterface;
use AmeliaStay\Domain\Property\Repository\PropertyRepositoryInterface;
use AmeliaStay\Domain\Accommodation\Repository\AccommodationBookingCountRepositoryInterface;
use AmeliaStay\Domain\Accommodation\Repository\AccommodationRepositoryInterface;
use AmeliaStay\Domain\Accommodation\Repository\AccommodationServicePeriodRepositoryInterface;
use AmeliaStay\Domain\Accommodation\Repository\AccommodationUnitCountRepositoryInterface;
use AmeliaStay\Domain\AccommodationType\Repository\AccommodationTypeRepositoryInterface;
use AmeliaStay\Domain\Availability\Port\ClockProviderInterface;
use AmeliaStay\Domain\Availability\Repository\CalendarAvailabilityRepositoryInterface;
use AmeliaStay\Infrastructure\Persistence\Amenity\WpdbAccommodationTypeAmenityLinks;
use AmeliaStay\Infrastructure\Persistence\Amenity\WpdbAmenityCategoryRepository;
use AmeliaStay\Infrastructure\Persistence\Amenity\WpdbAmenityRepository;
use AmeliaStay\Infrastructure\Persistence\Property\WpdbPropertyRepository;
use AmeliaStay\Infrastructure\Persistence\Accommodation\WpdbAccommodationBookingCountRepository;
use AmeliaStay\Infrastructure\Persistence\Accommodation\WpdbAccommodationRepository;
use AmeliaStay\Infrastructure\Persistence\Accommodation\WpdbAccommodationServicePeriodRepository;
use AmeliaStay\Infrastructure\Persistence\Accommodation\WpdbAccommodationUnitCountRepository;
use AmeliaStay\Infrastructure\Persistence\AccommodationType\WpdbAccommodationTypeRepository;
use AmeliaStay\Infrastructure\Persistence\Calendar\CalendarTimelineQuery;
use AmeliaStay\Infrastructure\Persistence\Calendar\CalendarTimelineStatisticsQuery;
use AmeliaStay\Infrastructure\Persistence\Availability\WpdbCalendarAvailabilityRepository;
use AmeliaStay\Infrastructure\Persistence\Guest\GuestMapper;
use AmeliaStay\Infrastructure\WP\Rest\Amenity\AmenityController;
use AmeliaStay\Infrastructure\WP\Rest\Amenity\AmenityCatalogQuery;
use AmeliaStay\Infrastructure\WP\Rest\Property\PropertyController;
use AmeliaStay\Infrastructure\WP\Rest\Property\PropertyPayloadBuilder;
use AmeliaStay\Infrastructure\WP\Rest\Accommodation\AccommodationController;
use AmeliaStay\Infrastructure\WP\Rest\Accommodation\AccommodationServicePeriodController;
use AmeliaStay\Infrastructure\WP\Rest\AccommodationType\AccommodationTypeController;
use AmeliaStay\Infrastructure\WP\Rest\AccommodationType\AccommodationTypePayloadBuilder;
use AmeliaStay\Infrastructure\WP\Rest\Calendar\CalendarPreferencesController;
use AmeliaStay\Infrastructure\WP\Rest\RatePlan\RateCalendarPreferencesController;
use AmeliaStay\Infrastructure\WP\Rest\Calendar\CalendarTimelineController;
use AmeliaStay\Infrastructure\Persistence\Property\PropertyBookingReader;
use AmeliaStayVendor\League\Container\Container;
use AmeliaStay\Infrastructure\Persistence\Calendar\CalendarICalBlockEventQuery;
use AmeliaStay\Domain\Calendar\ExternalBlockCapacityConflictDetector;
/**
 * Registers property, accommodation type, and accommodation repositories/controllers.
 */
final class PropertyAccommodationRestBindings
{
    /**
     * Register property, accommodation type, and accommodation dependencies.
     *
     * @param Container $container League container.
     */
    public static function register(Container $container): void
    {
        self::register_repositories($container);
        self::register_controllers($container);
        self::register_accommodation_controller($container);
        $container->add(PropertyPayloadBuilder::class)->addArgument(PropertySettingsFieldsInterface::class);
    }
    /**
     * Register repositories.
     *
     * @param Container $container League container.
     */
    private static function register_repositories(Container $container): void
    {
        $container->addShared(PropertyRepositoryInterface::class, static function (): PropertyRepositoryInterface {
            global $wpdb;
            return new WpdbPropertyRepository($wpdb);
        });
        $container->addShared(AmenityRepositoryInterface::class, static function (): AmenityRepositoryInterface {
            global $wpdb;
            return new WpdbAmenityRepository($wpdb);
        });
        $container->addShared(AmenityCategoryRepositoryInterface::class, static function (): AmenityCategoryRepositoryInterface {
            global $wpdb;
            return new WpdbAmenityCategoryRepository($wpdb);
        });
        $container->addShared(WpdbAccommodationTypeAmenityLinks::class, static function (): WpdbAccommodationTypeAmenityLinks {
            global $wpdb;
            return new WpdbAccommodationTypeAmenityLinks($wpdb);
        });
        $container->addShared(AccommodationTypeRepositoryInterface::class, static function (): AccommodationTypeRepositoryInterface {
            global $wpdb;
            return new WpdbAccommodationTypeRepository($wpdb);
        });
        $container->addShared(AccommodationRepositoryInterface::class, static function (): AccommodationRepositoryInterface {
            global $wpdb;
            return new WpdbAccommodationRepository($wpdb);
        });
        $container->addShared(AccommodationServicePeriodRepositoryInterface::class, static function () use ($container): AccommodationServicePeriodRepositoryInterface {
            global $wpdb;
            return new WpdbAccommodationServicePeriodRepository($wpdb, $container->get(GuestMapper::class));
        });
        $container->addShared(AccommodationUnitCountRepositoryInterface::class, static function (): AccommodationUnitCountRepositoryInterface {
            global $wpdb;
            return new WpdbAccommodationUnitCountRepository($wpdb);
        });
        $container->addShared(CalendarAvailabilityRepositoryInterface::class, static function (): CalendarAvailabilityRepositoryInterface {
            global $wpdb;
            return new WpdbCalendarAvailabilityRepository($wpdb);
        });
    }
    /**
     * Register the accommodation controller and its booking-aware workflows.
     *
     * @param Container $container League container.
     */
    private static function register_accommodation_controller(Container $container): void
    {
        $container->add(AccommodationBookingCountRepositoryInterface::class, static function (): AccommodationBookingCountRepositoryInterface {
            global $wpdb;
            return new WpdbAccommodationBookingCountRepository($wpdb);
        });
        $container->addShared(AccommodationBookingImpactService::class)->addArgument(BookingRepositoryInterface::class)->addArgument(AccommodationBookingCountRepositoryInterface::class)->addArgument(PropertyRepositoryInterface::class)->addArgument(ClockProviderInterface::class);
        $container->addShared(AccommodationInventoryLock::class)->addArgument(TransactionManagerInterface::class)->addArgument(AccommodationRepositoryInterface::class)->addArgument(AvailabilityRepositoryInterface::class);
        $container->addShared(AccommodationDeletionService::class)->addArgument(TransactionManagerInterface::class)->addArgument(AccommodationRepositoryInterface::class)->addArgument(AccommodationBookingImpactService::class)->addArgument(BookingAssignmentExecutor::class)->addArgument(ExternalCalendarConnectionsInterface::class)->addArgument(AvailabilityBlockRepositoryInterface::class)->addArgument(AccommodationInventoryLock::class);
        $container->addShared(AccommodationUpdateService::class)->addArgument(TransactionManagerInterface::class)->addArgument(AccommodationRepositoryInterface::class)->addArgument(ExternalCalendarConnectionsInterface::class)->addArgument(AvailabilityBlockRepositoryInterface::class)->addArgument(AccommodationInventoryLock::class);
        $container->add(AccommodationController::class, static function () use ($container): AccommodationController {
            return new AccommodationController($container->get(AccommodationRepositoryInterface::class), $container->get(PropertyRepositoryInterface::class), $container->get(AccommodationTypeRepositoryInterface::class), $container->get(AccommodationUpdateService::class), null, null, null, $container->get(AccommodationBookingImpactService::class), $container->get(AccommodationDeletionService::class));
        });
    }
    /**
     * Register controllers.
     *
     * @param Container $container League container.
     */
    private static function register_controllers(Container $container): void
    {
        $container->addShared(AmenityCatalogQuery::class)->addArgument(AmenityRepositoryInterface::class)->addArgument(AmenityCategoryRepositoryInterface::class);
        $container->addShared(AccommodationTypePayloadBuilder::class)->addArgument(AmenityRepositoryInterface::class);
        $container->addShared(PropertyCreationService::class)->addArgument(PropertyRepositoryInterface::class)->addArgument(PropertyDefaultPolicyService::class)->addArgument(TransactionManagerInterface::class);
        $container->addShared(PropertyBookingReader::class, static function (): PropertyBookingReader {
            global $wpdb;
            return new PropertyBookingReader($wpdb);
        });
        $container->add(PropertyController::class)->addArgument(PropertyRepositoryInterface::class)->addArgument(PropertyCreationService::class)->addArgument(PropertyBookingReader::class)->addArgument(PropertyPayloadBuilder::class);
        $container->addShared(AccommodationTypeDeletionService::class)->addArgument(TransactionManagerInterface::class)->addArgument(AccommodationTypeRepositoryInterface::class)->addArgument(ExternalCalendarConnectionsInterface::class);
        $container->add(AccommodationTypeController::class)->addArgument(AccommodationTypeRepositoryInterface::class)->addArgument(PropertyRepositoryInterface::class)->addArgument(AccommodationUnitCountRepositoryInterface::class)->addArgument(AccommodationTypePayloadBuilder::class)->addArgument(null)->addArgument(null)->addArgument(AccommodationTypeDeletionService::class)->addArgument(PublicStayScope::class);
        $container->add(AmenityController::class)->addArgument(AmenityRepositoryInterface::class)->addArgument(AmenityCategoryRepositoryInterface::class)->addArgument(AccommodationTypeRepositoryInterface::class)->addArgument(WpdbAccommodationTypeAmenityLinks::class)->addArgument(AmenityCatalogQuery::class);
        $container->addShared(AccommodationServicePeriodService::class)->addArgument(AccommodationServicePeriodRepositoryInterface::class)->addArgument(AccommodationRepositoryInterface::class)->addArgument(\AmeliaStay\Domain\Shared\Port\TransactionManagerInterface::class);
        $container->add(AccommodationServicePeriodController::class)->addArgument(AccommodationServicePeriodService::class)->addArgument(AccommodationServicePeriodRepositoryInterface::class);
        $container->add(CalendarPreferencesController::class);
        $container->add(RateCalendarPreferencesController::class);
        $container->addShared(CalendarTimelineStatisticsQuery::class, static function () use ($container): CalendarTimelineStatisticsQuery {
            global $wpdb;
            return new CalendarTimelineStatisticsQuery($wpdb, $container->get(CalendarAvailabilityRepositoryInterface::class), $container->get(ClockProviderInterface::class));
        });
        $container->addShared(CalendarICalBlockEventQuery::class, static function () use ($container): CalendarICalBlockEventQuery {
            global $wpdb;
            return new CalendarICalBlockEventQuery($wpdb, $container->get(ExternalBlockReaderInterface::class));
        });
        $container->addShared(CalendarTimelineQuery::class, static function () use ($container): CalendarTimelineQuery {
            global $wpdb;
            return new CalendarTimelineQuery($wpdb, $container->get(AccommodationServicePeriodRepositoryInterface::class), $container->get(CalendarTimelineStatisticsQuery::class), $container->get(CalendarICalBlockEventQuery::class), $container->get(ExternalBlockCapacityConflictDetector::class));
        });
        self::register_blocks($container);
        $container->add(CalendarTimelineController::class)->addArgument(CalendarTimelineQuery::class);
    }
    /**
     * Register blocked dates: repository, service and REST controller.
     *
     * @param Container $container League container.
     */
    private static function register_blocks(Container $container): void
    {
        $container->addShared(AvailabilityBlockRepositoryInterface::class, static fn(): AvailabilityBlockRepositoryInterface => new WpdbAvailabilityBlockRepository($GLOBALS['wpdb']));
        $container->addShared(AvailabilityBlockService::class, static fn(): AvailabilityBlockService => new AvailabilityBlockService($container->get(AvailabilityBlockRepositoryInterface::class), $container->get(\AmeliaStay\Domain\AccommodationType\Repository\AccommodationTypeRepositoryInterface::class), $container->get(\AmeliaStay\Domain\Accommodation\Repository\AccommodationRepositoryInterface::class), $container->get(\AmeliaStay\Domain\Availability\Repository\AvailabilityRepositoryInterface::class), $container->get(\AmeliaStay\Domain\Shared\Port\TransactionManagerInterface::class), $container->get(\AmeliaStay\Domain\Shared\Port\LockManagerInterface::class), $container->get(ExternalBlockCapacityConflictDetector::class), $container->get(ClockProviderInterface::class)));
        $container->add(AvailabilityBlockController::class)->addArgument(AvailabilityBlockService::class);
    }
}
