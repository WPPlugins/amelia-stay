<?php

/**
 * REST service provider.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Container\Provider;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Guest\Repository\GuestIdDocumentRepositoryInterface;
use AmeliaStay\Application\Guest\Service\GuestIdDocumentService;
use AmeliaStay\Infrastructure\WP\Rest\Calendar\AvailabilityBlockController;
use AmeliaStay\Application\Availability\Service\AvailabilityBlockService;
use AmeliaStay\Domain\Availability\Repository\AvailabilityBlockRepositoryInterface;
use AmeliaStay\Infrastructure\WP\Rest\Booking\Preview\PricePreviewBuilder;
use AmeliaStay\Application\Booking\Service\AccommodationPricingService;
use AmeliaStay\Application\AiSetup\Service\AiConfirmedPlanStore;
use AmeliaStay\Application\AiSetup\Service\AiEligibilityChecker;
use AmeliaStay\Application\AiSetup\Service\AiInstallationRegistrar;
use AmeliaStay\Application\AiSetup\Service\AiPlanApplyService;
use AmeliaStay\Application\AiSetup\Service\AiPlatformCaller;
use AmeliaStay\Application\AiSetup\Service\AiSessionContextBuilder;
use AmeliaStay\Application\AiSetup\Service\AiSetupApplicationService;
use AmeliaStay\Application\AiSetup\Service\ManualSetupPlanBuilder;
use AmeliaStay\Application\Booking\Service\AdminBookingCreationService;
use AmeliaStay\Application\Accommodation\Service\AccommodationBookingImpactService;
use AmeliaStay\Application\Accommodation\Service\AccommodationDeletionService;
use AmeliaStay\Application\Accommodation\Service\AccommodationServicePeriodService;
use AmeliaStay\Application\Booking\Service\BookingCancellationService;
use AmeliaStay\Application\Booking\Service\BookingCalendarTargetValidator;
use AmeliaStay\Application\Booking\Service\BookingAssignmentService;
use AmeliaStay\Application\Booking\Service\BookingAssignmentQueueSummaryService;
use AmeliaStay\Application\Booking\Service\BookingAssignmentExecutor;
use AmeliaStay\Application\Booking\Service\BookingAutoAssignmentCandidateEvaluator;
use AmeliaStay\Application\Booking\Service\BookingAutoAssignmentPlanner;
use AmeliaStay\Application\Booking\Service\BookingAutoAssignmentService;
use AmeliaStay\Application\Booking\Service\BookingCreationService;
use AmeliaStay\Application\Booking\Service\BookingCurrencyResolver;
use AmeliaStay\Application\Booking\Service\BookingEditAuditService;
use AmeliaStay\Application\Booking\Service\BookingEditPlanner;
use AmeliaStay\Application\Booking\Service\BookingEditPricingService;
use AmeliaStay\Application\Booking\Service\BookingEditService;
use AmeliaStay\Application\Booking\Service\BookingInitiationService;
use AmeliaStay\Application\Booking\Service\StayQuoteService;
use AmeliaStay\Application\Booking\Service\BookingModificationService;
use AmeliaStay\Application\Booking\Service\BookingNoShowService;
use AmeliaStay\Application\Booking\Service\BookingPolicySnapshotService;
use AmeliaStay\Application\Booking\Service\BookingRoomAssignmentAuditService;
use AmeliaStay\Application\Booking\Service\BookingStatusTransitionService;
use AmeliaStay\Application\Booking\Service\BookingTransitionCapabilitiesService;
use AmeliaStay\Application\Booking\Service\BookingChargeLockPorts;
use AmeliaStay\Application\Booking\Service\BookingWorkflowPorts;
use AmeliaStay\Application\RatePlan\Service\DerivedRatesOrchestrator;
use AmeliaStay\Application\RatePlan\Service\RatePlanAdminService;
use AmeliaStay\Domain\AiSetup\Port\AiApplyExecutorInterface;
use AmeliaStay\Domain\AiSetup\Port\AiApplyLockInterface;
use AmeliaStay\Domain\AiSetup\Port\AiPlatformGatewayInterface;
use AmeliaStay\Domain\AiSetup\Port\AiSetupStorageInterface;
use AmeliaStay\Domain\AiSetup\Port\AiSiteInfoInterface;
use AmeliaStay\Domain\Amenity\Repository\AmenityCategoryRepositoryInterface;
use AmeliaStay\Domain\Amenity\Repository\AmenityRepositoryInterface;
use AmeliaStay\Domain\Availability\Port\ClockProviderInterface;
use AmeliaStay\Domain\Availability\Repository\AvailabilityRepositoryInterface;
use AmeliaStay\Domain\Availability\Service\AvailabilityEngineInterface;
use AmeliaStay\Domain\Availability\Service\NightlyInventoryLedger;
use AmeliaStay\Domain\Booking\Repository\BookingAuditLogRepositoryInterface;
use AmeliaStay\Domain\Booking\Repository\BookingAutoAssignmentReadRepositoryInterface;
use AmeliaStay\Domain\Booking\Repository\BookingLockRepositoryInterface;
use AmeliaStay\Domain\Booking\Repository\BookingRepositoryInterface;
use AmeliaStay\Domain\Booking\Service\BookingAssignmentPolicy;
use AmeliaStay\Domain\Booking\Service\BookingNumberGenerator;
use AmeliaStay\Domain\Booking\Service\RoomAssignmentRanker;
use AmeliaStay\Domain\Booking\Service\BookingEditPolicy;
use AmeliaStay\Domain\Finance\Port\CancellationPolicySnapshotSerializerInterface;
use AmeliaStay\Domain\Finance\Port\ChargeCalculationResultSerializerInterface;
use AmeliaStay\Domain\Finance\Repository\CancellationPolicyRepositoryInterface;
use AmeliaStay\Domain\Finance\Repository\ChargeRuleRepositoryInterface;
use AmeliaStay\Domain\Finance\Service\ChargeCalculator;
use AmeliaStay\Domain\Guest\Repository\GuestRepositoryInterface;
use AmeliaStay\Domain\Property\Repository\PropertyRepositoryInterface;
use AmeliaStay\Domain\RatePlan\Repository\NightlyRateRepositoryInterface;
use AmeliaStay\Domain\RatePlan\Repository\RatePlanRepositoryInterface;
use AmeliaStay\Domain\Restriction\Repository\RestrictionRepositoryInterface;
use AmeliaStay\Domain\Restriction\Service\RestrictionEvaluator;
use AmeliaStay\Domain\Accommodation\Repository\AccommodationBookingCountRepositoryInterface;
use AmeliaStay\Domain\Accommodation\Repository\AccommodationRepositoryInterface;
use AmeliaStay\Domain\Accommodation\Repository\AccommodationServicePeriodRepositoryInterface;
use AmeliaStay\Domain\Accommodation\Repository\AccommodationUnitCountRepositoryInterface;
use AmeliaStay\Domain\AccommodationType\Repository\AccommodationTypeRepositoryInterface;
use AmeliaStay\Domain\Shared\Port\EventDispatcherInterface;
use AmeliaStay\Domain\Shared\Port\HtmlEscaperInterface;
use AmeliaStay\Domain\Shared\Port\TransactionManagerInterface;
use AmeliaStay\Infrastructure\Container\Binding\Rest\AiSetupApplyBindings;
use AmeliaStay\Infrastructure\Container\Binding\Rest\AiSetupRestBindings;
use AmeliaStay\Infrastructure\Container\Binding\Rest\AvailabilityCalendarBindings;
use AmeliaStay\Infrastructure\Container\Binding\Rest\AvailabilityRestBindings;
use AmeliaStay\Infrastructure\Container\Binding\Rest\BookingRestBindings;
use AmeliaStay\Infrastructure\Container\Binding\Rest\FinanceRestBindings;
use AmeliaStay\Infrastructure\Container\Binding\Rest\GuestRestBindings;
use AmeliaStay\Infrastructure\Container\Binding\Rest\DemoDataRestBindings;
use AmeliaStay\Infrastructure\Container\Binding\Rest\ManualSetupRestBindings;
use AmeliaStay\Infrastructure\Container\Binding\Rest\SetupPagesRestBindings;
use AmeliaStay\Infrastructure\Container\Binding\Rest\NoticeRestBindings;
use AmeliaStay\Infrastructure\Container\Binding\Rest\PropertyAccommodationRestBindings;
use AmeliaStay\Infrastructure\Container\Binding\Rest\RatePlanRestBindings;
use AmeliaStay\Infrastructure\Container\Binding\Rest\RestrictionRestBindings;
use AmeliaStay\Infrastructure\Container\Binding\Rest\SettingsRestBindings;
use AmeliaStay\Infrastructure\Container\Binding\Rest\SharedRestBindings;
use AmeliaStay\Infrastructure\Persistence\Guest\GuestMapper;
use AmeliaStay\Infrastructure\Persistence\Booking\BookingAssignmentReadQuery;
use AmeliaStay\Infrastructure\Persistence\Restriction\RestrictionMapper;
use AmeliaStay\Infrastructure\WP\Rest\Ai\AiApplyController;
use AmeliaStay\Infrastructure\WP\Rest\Ai\AiSessionController;
use AmeliaStay\Infrastructure\WP\Rest\Ai\AiSetupController;
use AmeliaStay\Infrastructure\WP\Rest\Ai\AiVerificationController;
use AmeliaStay\Infrastructure\WP\Rest\Ai\ManualSetupController;
use AmeliaStay\Infrastructure\WP\Rest\Amenity\AmenityController;
use AmeliaStay\Infrastructure\WP\Rest\Availability\AvailabilityController;
use AmeliaStay\Infrastructure\WP\Rest\Booking\Admin\BookingAdminController;
use AmeliaStay\Infrastructure\WP\Rest\Booking\BookingAssignmentReadController;
use AmeliaStay\Infrastructure\WP\Rest\Booking\BookingAutoAssignmentController;
use AmeliaStay\Infrastructure\WP\Rest\Booking\BookingController;
use AmeliaStay\Infrastructure\WP\Rest\Booking\BookingLifecycleController;
use AmeliaStay\Infrastructure\WP\Rest\Calendar\CalendarPreferencesController;
use AmeliaStay\Infrastructure\WP\Rest\RatePlan\RateCalendarPreferencesController;
use AmeliaStay\Infrastructure\WP\Rest\Calendar\CalendarTimelineController;
use AmeliaStay\Infrastructure\Persistence\Calendar\CalendarTimelineQuery;
use AmeliaStay\Infrastructure\WP\Rest\Finance\BookingPolicy\BookingPolicyController;
use AmeliaStay\Infrastructure\WP\Rest\Finance\ChargeRule\ChargeRuleController;
use AmeliaStay\Infrastructure\WP\Rest\Finance\ChargeRule\ChargeRuleResponseMapper;
use AmeliaStay\Infrastructure\WP\Rest\Guest\GuestController;
use AmeliaStay\Infrastructure\WP\Rest\Middleware\RateLimiter;
use AmeliaStay\Infrastructure\WP\Rest\Property\PropertyController;
use AmeliaStay\Infrastructure\WP\Rest\RatePlan\NightlyRateController;
use AmeliaStay\Infrastructure\WP\Rest\RatePlan\RatePlanController;
use AmeliaStay\Infrastructure\WP\Rest\RatePlan\RatePlanSetupController;
use AmeliaStay\Infrastructure\WP\Rest\RatePlan\PricingEditorController;
use AmeliaStay\Infrastructure\WP\Rest\Restriction\PutRestrictionsAction;
use AmeliaStay\Infrastructure\WP\Rest\Restriction\RestrictionController;
use AmeliaStay\Infrastructure\WP\Rest\Settings\PluginSettingsController;
use AmeliaStay\Infrastructure\WP\Rest\Settings\PluginSettingsPayloadBuilder;
use AmeliaStay\Infrastructure\WP\Rest\Settings\PluginSettingsSectionValidator;
use AmeliaStay\Infrastructure\WP\Options\PluginSettingsStore;
use AmeliaStay\Infrastructure\WP\Options\UsageTrackingSettings;
use AmeliaStay\Infrastructure\Scheduler\ScheduledTaskSettings;
use AmeliaStay\Infrastructure\WP\Rest\Accommodation\AccommodationController;
use AmeliaStay\Infrastructure\WP\Rest\Accommodation\AccommodationServicePeriodController;
use AmeliaStay\Infrastructure\WP\Rest\AccommodationType\AccommodationTypeController;
use AmeliaStay\Domain\Shared\Port\LockManagerInterface;
use AmeliaStay\Domain\Calendar\ExternalBlockCapacityConflictDetector;
use AmeliaStayVendor\League\Container\Container;
use AmeliaStay\Infrastructure\Persistence\Calendar\CalendarICalBlockEventQuery;
/**
 * Registers REST controllers and the services they need directly.
 */
final class RestServiceProvider extends \AmeliaStay\Infrastructure\Container\Provider\ListedServiceProvider
{
    /**
     * Services provided by this provider.
     *
     * @var array<int, string>
     */
    protected $provides = array(ExternalBlockCapacityConflictDetector::class, LockManagerInterface::class, \AmeliaStay\Application\Booking\Service\GuestPaymentStatusResolver::class, \AmeliaStay\Domain\Booking\Service\ConfirmationTokenLifetime::class, \AmeliaStay\Application\Booking\Service\BookingConfirmationAssembler::class, \AmeliaStay\Application\Booking\Service\BookingConfirmationReader::class, \AmeliaStay\Application\Payment\Port\PendingPaymentCheckInterface::class, AdminBookingCreationService::class, AiApplyController::class, AiApplyExecutorInterface::class, AiApplyLockInterface::class, AiConfirmedPlanStore::class, AiEligibilityChecker::class, AiInstallationRegistrar::class, AiPlanApplyService::class, AiPlatformCaller::class, AiPlatformGatewayInterface::class, AiSessionContextBuilder::class, AiSessionController::class, AiSetupApplicationService::class, AiSetupController::class, AiSetupStorageInterface::class, AiSiteInfoInterface::class, AiVerificationController::class, ManualSetupController::class, ManualSetupPlanBuilder::class, \AmeliaStay\Application\Setup\Service\BookingPageService::class, \AmeliaStay\Domain\Setup\Port\BookingPageRepositoryInterface::class, \AmeliaStay\Infrastructure\WP\Rest\Setup\BookingPageController::class, \AmeliaStay\Infrastructure\WP\Rest\Notice\DismissNoticeController::class, \AmeliaStay\Application\Notice\DismissNoticeService::class, \AmeliaStay\Domain\Notice\Port\DismissedNoticeStore::class, \AmeliaStay\Application\Setup\Demo\DemoBookingSeederInterface::class, \AmeliaStay\Application\Setup\Service\DemoDataService::class, \AmeliaStay\Domain\Setup\Port\DemoDataPurgerInterface::class, \AmeliaStay\Domain\Setup\Port\DemoStateStorageInterface::class, \AmeliaStay\Infrastructure\WP\Rest\Setup\DemoDataController::class, AccommodationBookingCountRepositoryInterface::class, AccommodationBookingImpactService::class, AccommodationDeletionService::class, AccommodationServicePeriodController::class, AccommodationServicePeriodRepositoryInterface::class, AccommodationServicePeriodService::class, AmenityController::class, AmenityCategoryRepositoryInterface::class, AmenityRepositoryInterface::class, \AmeliaStay\Application\Availability\Service\AvailabilityCalendarService::class, \AmeliaStay\Domain\Availability\Repository\CalendarAvailabilityRepositoryInterface::class, \AmeliaStay\Domain\Availability\Service\AvailabilityCalendarBuilder::class, \AmeliaStay\Domain\Availability\Service\PropertyInventoryLedger::class, \AmeliaStay\Domain\Availability\Service\StayDateClosureResolver::class, \AmeliaStay\Infrastructure\WP\Rest\Availability\AvailabilityCalendarController::class, AvailabilityController::class, AvailabilityEngineInterface::class, AvailabilityRepositoryInterface::class, NightlyInventoryLedger::class, BookingAdminController::class, BookingAuditLogRepositoryInterface::class, BookingAssignmentPolicy::class, BookingAssignmentExecutor::class, \AmeliaStay\Application\Booking\Service\ConfirmationRoomAutoAssigner::class, BookingAssignmentReadController::class, BookingAssignmentReadQuery::class, BookingAssignmentService::class, BookingAssignmentQueueSummaryService::class, BookingAutoAssignmentCandidateEvaluator::class, BookingAutoAssignmentController::class, BookingAutoAssignmentPlanner::class, BookingAutoAssignmentReadRepositoryInterface::class, BookingAutoAssignmentService::class, BookingCancellationService::class, \AmeliaStay\Application\Booking\Service\BookingFeeRecorder::class, BookingCalendarTargetValidator::class, BookingController::class, BookingCreationService::class, BookingCurrencyResolver::class, BookingEditAuditService::class, BookingEditPlanner::class, \AmeliaStay\Application\Booking\Service\TentativeBookingExpiryService::class, BookingEditPolicy::class, BookingEditPricingService::class, BookingEditService::class, BookingInitiationService::class, StayQuoteService::class, AccommodationPricingService::class, PricePreviewBuilder::class, \AmeliaStay\Application\Availability\Service\StaySearchService::class, \AmeliaStay\Domain\Availability\Service\PublicStayScope::class, \AmeliaStay\Infrastructure\WP\Rest\Search\SearchResultsController::class, BookingLifecycleController::class, \AmeliaStay\Infrastructure\WP\Rest\Booking\BookingSettlementPreviewController::class, \AmeliaStay\Application\Booking\Service\BookingSettlementPreviewService::class, BookingLockRepositoryInterface::class, \AmeliaStay\Domain\Booking\Repository\ConfirmKeyRepositoryInterface::class, \AmeliaStay\Domain\Booking\Repository\BookingConfirmationTokenRepositoryInterface::class, BookingModificationService::class, BookingNoShowService::class, BookingNumberGenerator::class, BookingPolicySnapshotService::class, \AmeliaStay\Application\Booking\Service\BookingPolicyResolver::class, \AmeliaStay\Application\Booking\Service\BookingSettlementCalculator::class, \AmeliaStay\Application\Finance\Service\PropertyDefaultPolicyService::class, \AmeliaStay\Application\Finance\Service\BookingPolicyAdminService::class, \AmeliaStay\Application\Finance\Service\DefaultBookingPolicyBackfill::class, \AmeliaStay\Application\Property\Service\PropertyCreationService::class, \AmeliaStay\Domain\Extras\Repository\BookingExtraRepositoryInterface::class, BookingRepositoryInterface::class, BookingRoomAssignmentAuditService::class, RoomAssignmentRanker::class, BookingStatusTransitionService::class, BookingTransitionCapabilitiesService::class, BookingChargeLockPorts::class, \AmeliaStay\Application\Booking\Service\BookingPaymentHold::class, \AmeliaStay\Application\Booking\Service\CheckoutSessionHold::class, \AmeliaStay\Application\Booking\Service\PublicBookingConfirmation::class, BookingWorkflowPorts::class, CalendarPreferencesController::class, RateCalendarPreferencesController::class, CalendarTimelineController::class, AvailabilityBlockController::class, AvailabilityBlockService::class, AvailabilityBlockRepositoryInterface::class, CalendarTimelineQuery::class, CalendarICalBlockEventQuery::class, BookingPolicyController::class, CancellationPolicyRepositoryInterface::class, CancellationPolicySnapshotSerializerInterface::class, ClockProviderInterface::class, DerivedRatesOrchestrator::class, EventDispatcherInterface::class, GuestController::class, GuestMapper::class, GuestIdDocumentRepositoryInterface::class, GuestIdDocumentService::class, GuestRepositoryInterface::class, HtmlEscaperInterface::class, NightlyRateController::class, NightlyRateRepositoryInterface::class, PropertyController::class, \AmeliaStay\Infrastructure\WP\Rest\Property\PropertyPayloadBuilder::class, PropertyRepositoryInterface::class, PutRestrictionsAction::class, RateLimiter::class, RatePlanAdminService::class, RatePlanController::class, RatePlanSetupController::class, PricingEditorController::class, RatePlanRepositoryInterface::class, RestrictionController::class, PluginSettingsController::class, PluginSettingsPayloadBuilder::class, PluginSettingsSectionValidator::class, PluginSettingsStore::class, UsageTrackingSettings::class, ScheduledTaskSettings::class, RestrictionEvaluator::class, RestrictionMapper::class, RestrictionRepositoryInterface::class, AccommodationController::class, AccommodationRepositoryInterface::class, AccommodationUnitCountRepositoryInterface::class, AccommodationTypeController::class, AccommodationTypeRepositoryInterface::class, ChargeCalculationResultSerializerInterface::class, ChargeCalculator::class, ChargeRuleController::class, ChargeRuleResponseMapper::class, ChargeRuleRepositoryInterface::class, TransactionManagerInterface::class, \AmeliaStay\Application\Catalog\Service\PublicCatalogService::class, \AmeliaStay\Application\Finance\Port\BookingPolicyWordingInterface::class, \AmeliaStay\Application\Finance\Service\BookingPolicySummaryService::class, \AmeliaStay\Infrastructure\WP\Rest\AccommodationType\AccommodationTypePhotoResolver::class, \AmeliaStay\Infrastructure\WP\Rest\Catalog\PublicCatalogController::class, \AmeliaStay\Infrastructure\WP\Rest\Catalog\PublicCatalogPayloadBuilder::class, \AmeliaStay\Infrastructure\Persistence\Booking\BookingListReader::class, \AmeliaStay\Application\Booking\Service\CalendarBookingDetailsService::class, \AmeliaStay\Application\Booking\Service\CalendarBookingPaymentSummaryService::class, \AmeliaStay\Application\Booking\Service\BookingChargePricingService::class, \AmeliaStay\Application\RatePlan\Service\PricingMutationService::class, \AmeliaStay\Domain\RatePlan\Repository\PricingSnapshotRepositoryInterface::class, \AmeliaStay\Application\RatePlan\Service\PricingEditorService::class, \AmeliaStay\Application\Restriction\Service\RestrictionBulkService::class);
    /**
     * Register REST services.
     */
    public function register(): void
    {
        $container = $this->resolve_container();
        AiSetupRestBindings::register($container);
        AiSetupApplyBindings::register($container);
        ManualSetupRestBindings::register($container);
        DemoDataRestBindings::register($container);
        SetupPagesRestBindings::register($container);
        NoticeRestBindings::register($container);
        AvailabilityRestBindings::register($container);
        AvailabilityCalendarBindings::register($container);
        BookingRestBindings::register($container);
        \AmeliaStay\Infrastructure\Container\Binding\Rest\CatalogRestBindings::register($container);
        FinanceRestBindings::register($container);
        GuestRestBindings::register($container);
        PropertyAccommodationRestBindings::register($container);
        RatePlanRestBindings::register($container);
        RestrictionRestBindings::register($container);
        SettingsRestBindings::register($container);
        SharedRestBindings::register($container);
    }
    /**
     * Resolve League container implementation.
     *
     * @throws \RuntimeException When container is not League implementation.
     */
    private function resolve_container(): Container
    {
        $container = $this->getContainer();
        if (!$container instanceof Container) {
            throw new \RuntimeException('Expected League container instance.');
        }
        return $container;
    }
}
