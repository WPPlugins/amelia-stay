<?php

/**
 * League container registrations for booking REST stack.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Container\Binding\Rest;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Extras\Port\StayExtrasInterface;
use AmeliaStay\Domain\Extras\Repository\BookingExtraRepositoryInterface;
use AmeliaStay\Infrastructure\WP\Rest\Booking\Support\PublicGuestIdDocumentInput;
use AmeliaStay\Application\Guest\Service\GuestIdDocumentService;
use AmeliaStay\Infrastructure\WP\Rest\Booking\Preview\PricePreviewBuilder;
use AmeliaStay\Application\Booking\Service\AccommodationPricingService;
use AmeliaStay\Application\Booking\Service\AdminBookingCreationService;
use AmeliaStay\Application\Booking\Service\BookingCancellationService;
use AmeliaStay\Application\Booking\Service\BookingFeeRecorder;
use AmeliaStay\Application\Booking\Service\BookingCalendarTargetValidator;
use AmeliaStay\Application\Booking\Service\BookingAssignmentService;
use AmeliaStay\Application\Booking\Service\BookingAssignmentQueueSummaryService;
use AmeliaStay\Application\Booking\Service\BookingAssignmentExecutor;
use AmeliaStay\Application\Booking\Service\ConfirmationRoomAutoAssigner;
use AmeliaStay\Domain\Booking\Service\ConfirmationRoomSelector;
use AmeliaStay\Application\Booking\Service\BookingAutoAssignmentCandidateEvaluator;
use AmeliaStay\Application\Booking\Service\BookingAutoAssignmentPlanner;
use AmeliaStay\Application\Booking\Service\BookingAutoAssignmentService;
use AmeliaStay\Application\Booking\Port\CouponQuoteInterface;
use AmeliaStay\Application\Booking\Service\BookingCreationService;
use AmeliaStay\Application\Booking\Service\PublicBookingConfirmation;
use AmeliaStay\Domain\Booking\Repository\ConfirmKeyRepositoryInterface;
use AmeliaStay\Application\Booking\Service\BookingCurrencyResolver;
use AmeliaStay\Application\Booking\Service\BookingEditAuditService;
use AmeliaStay\Application\Booking\Service\BookingEditPlanner;
use AmeliaStay\Application\Booking\Service\BookingEditPricingService;
use AmeliaStay\Application\Booking\Service\BookingEditService;
use AmeliaStay\Application\Booking\Service\BookingInitiationService;
use AmeliaStay\Application\Booking\Service\PublicRatePlanPicker;
use AmeliaStay\Domain\Availability\Service\PublicStayScope;
use AmeliaStay\Application\Booking\Service\BookingModificationService;
use AmeliaStay\Application\Booking\Service\BookingNoShowService;
use AmeliaStay\Application\Booking\Service\BookingPolicyResolver;
use AmeliaStay\Application\Booking\Service\BookingSettlementCalculator;
use AmeliaStay\Application\Booking\Service\BookingSettlementPreviewService;
use AmeliaStay\Application\Booking\Service\PropertyDayCounter;
use AmeliaStay\Application\Booking\Service\BookingPolicySnapshotService;
use AmeliaStay\Application\Booking\Service\BookingRoomAssignmentAuditService;
use AmeliaStay\Application\Booking\Service\BookingPricingPorts;
use AmeliaStay\Application\Booking\Service\BookingStatusTransitionService;
use AmeliaStay\Application\Booking\Service\BookingTransitionCapabilitiesService;
use AmeliaStay\Application\Booking\Service\CalendarBookingConflictService;
use AmeliaStay\Application\Booking\Service\CalendarBookingDetailsService;
use AmeliaStay\Application\Booking\Service\CalendarBookingPaymentSummaryService;
use AmeliaStay\Application\Booking\Service\BookingChargeLockPorts;
use AmeliaStay\Application\Booking\Service\BookingPaymentHold;
use AmeliaStay\Application\Booking\Service\CheckoutSessionHold;
use AmeliaStay\Application\Booking\Service\BookingChargePricingService;
use AmeliaStay\Application\Booking\Service\BookingPolicySummaryBuilder;
use AmeliaStay\Application\Booking\Service\StayQuoteService;
use AmeliaStay\Application\Booking\Service\BookingWorkflowPorts;
use AmeliaStay\Application\Payment\Service\BankTransferService;
use AmeliaStay\Application\Payment\Service\PaymentService;
use AmeliaStay\Application\Pricing\Port\StayDiscountInterface;
use AmeliaStay\Domain\Availability\Port\ClockProviderInterface;
use AmeliaStay\Domain\Availability\Service\AvailabilityEngineInterface;
use AmeliaStay\Domain\Availability\Service\StayUnitAvailabilityInterface;
use AmeliaStay\Domain\Accommodation\Repository\AccommodationRepositoryInterface;
use AmeliaStay\Domain\Accommodation\Repository\AccommodationServicePeriodRepositoryInterface;
use AmeliaStay\Domain\AccommodationType\Repository\AccommodationTypeRepositoryInterface;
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
use AmeliaStay\Domain\Availability\Port\ExternalBlockReaderInterface;
use AmeliaStay\Domain\Property\Repository\PropertyRepositoryInterface;
use AmeliaStay\Infrastructure\WP\Options\PluginSettingsPriceFormatProvider;
use AmeliaStay\Infrastructure\WP\Translations\Guest\BookingPolicySummaryText;
use AmeliaStay\Domain\RatePlan\Repository\RatePlanRepositoryInterface;
use AmeliaStay\Domain\Payment\Repository\BookingObligationRepositoryInterface;
use AmeliaStay\Domain\Payment\Repository\PaymentRepositoryInterface;
use AmeliaStay\Domain\Shared\Port\EventDispatcherInterface;
use AmeliaStay\Domain\Shared\Port\HtmlEscaperInterface;
use AmeliaStay\Domain\Shared\Port\TransactionManagerInterface;
use AmeliaStay\Infrastructure\Persistence\Booking\BookingAssignmentReadQuery;
use AmeliaStay\Infrastructure\Persistence\Booking\WpdbBookingAutoAssignmentReadRepository;
use AmeliaStay\Infrastructure\Persistence\Booking\WpdbBookingAuditLogRepository;
use AmeliaStay\Infrastructure\Persistence\Booking\WpdbBookingLockRepository;
use AmeliaStay\Infrastructure\Persistence\Booking\WpdbBookingNumberGenerator;
use AmeliaStay\Infrastructure\Persistence\Booking\WpdbBookingRepository;
use AmeliaStay\Infrastructure\Persistence\Guest\GuestMapper;
use AmeliaStay\Infrastructure\WP\Rest\Booking\Admin\BookingAdminController;
use AmeliaStay\Infrastructure\WP\Rest\Booking\BookingAssignmentReadController;
use AmeliaStay\Infrastructure\WP\Rest\Booking\BookingAutoAssignmentController;
use AmeliaStay\Infrastructure\WP\Rest\Booking\BookingAutoAssignmentRequestHydrator;
use AmeliaStay\Infrastructure\WP\Rest\Booking\BookingController;
use AmeliaStay\Infrastructure\WP\Rest\Booking\BookingLifecycleController;
use AmeliaStay\Infrastructure\WP\Rest\Booking\BookingSettlementPreviewController;
use AmeliaStay\Infrastructure\WP\Rest\Middleware\RateLimiter;
use AmeliaStayVendor\League\Container\Container;
use AmeliaStayVendor\Psr\Log\LoggerInterface;
/**
 * Registers booking repositories, services, and REST controllers.
 */
final class BookingRestBindings
{
    /**
     * Register booking repositories, application services, and REST controllers.
     *
     * @param Container $container League container.
     */
    public static function register(Container $container): void
    {
        self::register_booking_repositories($container);
        $container->addShared(\AmeliaStay\Application\Booking\Service\TentativeBookingExpiryService::class, static function () use ($container) {
            return new \AmeliaStay\Application\Booking\Service\TentativeBookingExpiryService($container->get(BookingRepositoryInterface::class), $container->get(BookingAuditLogRepositoryInterface::class), $container->get(TransactionManagerInterface::class), $container->get(ClockProviderInterface::class));
        });
        self::register_booking_application_services($container);
        self::register_booking_controllers($container);
        $container->addShared(\AmeliaStay\Infrastructure\Persistence\Booking\BookingListReader::class, static function () use ($container) {
            global $wpdb;
            return new \AmeliaStay\Infrastructure\Persistence\Booking\BookingListReader($wpdb, $container->get(GuestMapper::class), $container->get(CalendarBookingPaymentSummaryService::class), $container->get(BookingTransitionCapabilitiesService::class), $container->get(\AmeliaStay\Infrastructure\Persistence\Calendar\CalendarTimelineQuery::class));
        });
        $container->add(\AmeliaStay\Infrastructure\WP\Rest\Booking\Admin\BookingListController::class, static function () use ($container) {
            return new \AmeliaStay\Infrastructure\WP\Rest\Booking\Admin\BookingListController($container->get(\AmeliaStay\Infrastructure\Persistence\Booking\BookingListReader::class));
        });
    }
    /**
     * Booking repository and low-level shared dependencies.
     *
     * @param Container $container League container.
     */
    private static function register_booking_repositories(Container $container): void
    {
        $container->addShared(\AmeliaStay\Domain\Extras\Repository\BookingExtraRepositoryInterface::class, static fn() => new \AmeliaStay\Infrastructure\Persistence\Extras\WpdbBookingExtraRepository(null, $container->get(LoggerInterface::class)));
        $container->addShared(BookingRepositoryInterface::class, static fn(): BookingRepositoryInterface => new WpdbBookingRepository($container->get(\AmeliaStay\Infrastructure\Persistence\Booking\BookingListReader::class)));
        $container->addShared(BookingNumberGenerator::class, static fn(): BookingNumberGenerator => new WpdbBookingNumberGenerator());
        $container->addShared(BookingLockRepositoryInterface::class, static fn(): BookingLockRepositoryInterface => new WpdbBookingLockRepository());
        $container->addShared(BookingAuditLogRepositoryInterface::class, static fn(): BookingAuditLogRepositoryInterface => new WpdbBookingAuditLogRepository());
        $container->addShared(BookingAssignmentReadQuery::class, function () use ($container): BookingAssignmentReadQuery {
            global $wpdb;
            return new BookingAssignmentReadQuery($wpdb, $container->get(GuestMapper::class), $container->get(BookingAssignmentPolicy::class), $container->get(RoomAssignmentRanker::class), $container->get(BookingAssignmentQueueSummaryService::class));
        });
        $container->addShared(BookingAutoAssignmentReadRepositoryInterface::class, static function (): BookingAutoAssignmentReadRepositoryInterface {
            global $wpdb;
            return new WpdbBookingAutoAssignmentReadRepository($wpdb);
        });
    }
    /**
     * Booking use-case services.
     *
     * @param Container $container League container.
     */
    private static function register_booking_application_services(Container $container): void
    {
        $container->addShared(BookingAssignmentPolicy::class, static fn(): BookingAssignmentPolicy => new BookingAssignmentPolicy());
        $container->addShared(RoomAssignmentRanker::class, static fn(): RoomAssignmentRanker => new RoomAssignmentRanker());
        $container->addShared(BookingAutoAssignmentCandidateEvaluator::class, function () use ($container): BookingAutoAssignmentCandidateEvaluator {
            return new BookingAutoAssignmentCandidateEvaluator($container->get(BookingAssignmentPolicy::class), $container->get(RoomAssignmentRanker::class));
        });
        $container->addShared(BookingAssignmentQueueSummaryService::class, function () use ($container): BookingAssignmentQueueSummaryService {
            return new BookingAssignmentQueueSummaryService($container->get(BookingAutoAssignmentReadRepositoryInterface::class), $container->get(BookingAutoAssignmentCandidateEvaluator::class), $container->get(PropertyRepositoryInterface::class), $container->get(ClockProviderInterface::class));
        });
        self::register_booking_workflow_dependencies($container);
        self::register_booking_application_use_cases($container);
    }
    /**
     * Bundled workflow ports.
     *
     * @param Container $container League container.
     */
    private static function register_booking_workflow_dependencies(Container $container): void
    {
        $container->addShared(BookingWorkflowPorts::class, function () use ($container): BookingWorkflowPorts {
            return new BookingWorkflowPorts($container->get(TransactionManagerInterface::class), $container->get(EventDispatcherInterface::class), $container->get(HtmlEscaperInterface::class), $container->get(LoggerInterface::class), $container->get(ConfirmationRoomAutoAssigner::class), $container->get(GuestIdDocumentService::class));
        });
        \AmeliaStay\Infrastructure\Container\Binding\Rest\PaymentHoldBindings::register_hold($container);
        $container->addShared(BookingChargeLockPorts::class, function () use ($container): BookingChargeLockPorts {
            return new BookingChargeLockPorts($container->get(ChargeRuleRepositoryInterface::class), $container->get(ChargeCalculator::class), $container->get(BookingLockRepositoryInterface::class), $container->get(BookingPaymentHold::class), $container->get(CheckoutSessionHold::class));
        });
    }
    /**
     * Booking policy resolution and snapshot services.
     *
     * @param Container $container League container.
     */
    private static function register_booking_policy_services(Container $container): void
    {
        $container->addShared(BookingSettlementCalculator::class, function () use ($container): BookingSettlementCalculator {
            return new BookingSettlementCalculator($container->get(PaymentRepositoryInterface::class), $container->get(CancellationPolicySnapshotSerializerInterface::class), new PropertyDayCounter($container->get(PropertyRepositoryInterface::class)), $container->get(\AmeliaStay\Application\Payment\Service\PaymentGatewayRegistry::class));
        });
        $container->addShared(BookingSettlementPreviewService::class, function () use ($container): BookingSettlementPreviewService {
            return new BookingSettlementPreviewService($container->get(BookingRepositoryInterface::class), $container->get(BookingSettlementCalculator::class));
        });
        $container->addShared(BookingPolicyResolver::class, function () use ($container): BookingPolicyResolver {
            return new BookingPolicyResolver($container->get(CancellationPolicyRepositoryInterface::class), $container->get(RatePlanRepositoryInterface::class));
        });
        $container->addShared(BookingPolicySnapshotService::class, function () use ($container): BookingPolicySnapshotService {
            return new BookingPolicySnapshotService($container->get(BookingPolicyResolver::class), $container->get(CancellationPolicySnapshotSerializerInterface::class), $container->get(StayDiscountInterface::class));
        });
    }
    /**
     * Register booking application use cases.
     *
     * @param Container $container League container.
     */
    private static function register_booking_application_use_cases(Container $container): void
    {
        self::register_booking_pricing_services($container);
        self::register_booking_policy_services($container);
        $container->addShared(BookingCurrencyResolver::class, function () use ($container): BookingCurrencyResolver {
            return new BookingCurrencyResolver($container->get(PropertyRepositoryInterface::class));
        });
        self::register_booking_initiation_service($container);
        $container->addShared(BookingCreationService::class, function () use ($container): BookingCreationService {
            $svc = new BookingCreationService($container->get(AvailabilityEngineInterface::class), $container->get(BookingRepositoryInterface::class), $container->get(BookingNumberGenerator::class), $container->get(GuestRepositoryInterface::class), $container->get(BookingChargeLockPorts::class), $container->get(BookingPricingPorts::class), $container->get(BookingPolicySnapshotService::class), $container->get(BookingAuditLogRepositoryInterface::class), $container->get(BookingWorkflowPorts::class));
            $svc->set_payment_service($container->get(PaymentService::class));
            $svc->set_bank_transfer_service($container->get(BankTransferService::class));
            $svc->set_booking_payment_service($container->get(\AmeliaStay\Application\Payment\Service\BookingPaymentService::class));
            return $svc;
        });
        $container->addShared(AdminBookingCreationService::class, function () use ($container): AdminBookingCreationService {
            return new AdminBookingCreationService($container->get(BookingCreationService::class), $container->get(ExternalBlockReaderInterface::class), $container->get(AccommodationRepositoryInterface::class), $container->get(AccommodationServicePeriodRepositoryInterface::class), $container->get(BookingRepositoryInterface::class), $container->get(PropertyRepositoryInterface::class));
        });
        self::register_booking_assignment_service($container);
        self::register_booking_calendar_target_validator($container);
        self::register_booking_edit_services($container);
        $container->addShared(BookingModificationService::class, function () use ($container): BookingModificationService {
            return new BookingModificationService($container->get(AvailabilityEngineInterface::class), $container->get(BookingRepositoryInterface::class), $container->get(BookingPricingPorts::class), $container->get(BookingAuditLogRepositoryInterface::class), $container->get(PropertyRepositoryInterface::class), $container->get(BookingPolicySnapshotService::class), $container->get(BookingWorkflowPorts::class), $container->get(BookingCalendarTargetValidator::class), $container->get(BookingRoomAssignmentAuditService::class));
        });
        $container->addShared(BookingCancellationService::class, function () use ($container): BookingCancellationService {
            return new BookingCancellationService($container->get(BookingRepositoryInterface::class), $container->get(BookingAuditLogRepositoryInterface::class), $container->get(TransactionManagerInterface::class), $container->get(EventDispatcherInterface::class), $container->get(BookingSettlementCalculator::class), $container->get(BookingFeeRecorder::class));
        });
        $container->addShared(BookingFeeRecorder::class, function () use ($container): BookingFeeRecorder {
            return new BookingFeeRecorder($container->get(BookingObligationRepositoryInterface::class), $container->get(BookingAuditLogRepositoryInterface::class));
        });
        self::register_booking_status_services($container);
    }
    /**
     * Register public quote and checkout lock creation.
     *
     * @param Container $container League container.
     */
    private static function register_booking_initiation_service(Container $container): void
    {
        $container->addShared(StayQuoteService::class, function () use ($container): StayQuoteService {
            return new StayQuoteService($container->get(BookingChargePricingService::class), $container->get(AccommodationPricingService::class), $container->get(BookingCurrencyResolver::class), $container->get(BookingPolicySnapshotService::class), $container->get(ChargeRuleRepositoryInterface::class), new BookingPolicySummaryBuilder(new BookingPolicySummaryText()), new PropertyDayCounter($container->get(PropertyRepositoryInterface::class)), $container->get(PluginSettingsPriceFormatProvider::class), $container->get(StayExtrasInterface::class));
        });
        $container->addShared(PublicRatePlanPicker::class)->addArguments(array(PublicStayScope::class, AvailabilityEngineInterface::class));
        $container->addShared(BookingInitiationService::class, function () use ($container): BookingInitiationService {
            return new BookingInitiationService($container->get(AvailabilityEngineInterface::class), $container->get(BookingLockRepositoryInterface::class), $container->get(StayQuoteService::class), $container->get(TransactionManagerInterface::class), $container->get(CheckoutSessionHold::class), $container->get(PublicRatePlanPicker::class));
        });
    }
    /**
     * Register calendar target locking and validation.
     *
     * @param Container $container League container.
     */
    private static function register_booking_calendar_target_validator(Container $container): void
    {
        $container->addShared(BookingCalendarTargetValidator::class, function () use ($container): BookingCalendarTargetValidator {
            return new BookingCalendarTargetValidator($container->get(BookingRepositoryInterface::class), $container->get(AccommodationRepositoryInterface::class), $container->get(AccommodationServicePeriodRepositoryInterface::class), $container->get(ExternalBlockReaderInterface::class), $container->get(StayUnitAvailabilityInterface::class), $container->get(BookingAssignmentPolicy::class));
        });
    }
    /**
     * Register the dedicated booking edit preview/commit workflow.
     *
     * @param Container $container Dependency container.
     */
    private static function register_booking_edit_services(Container $container): void
    {
        $container->addShared(BookingRoomAssignmentAuditService::class, function () use ($container): BookingRoomAssignmentAuditService {
            return new BookingRoomAssignmentAuditService($container->get(BookingAuditLogRepositoryInterface::class), $container->get(AccommodationRepositoryInterface::class));
        });
        $container->addShared(BookingEditPolicy::class, static fn(): BookingEditPolicy => new BookingEditPolicy());
        $container->addShared(BookingEditPlanner::class, function () use ($container): BookingEditPlanner {
            return new BookingEditPlanner($container->get(BookingEditPolicy::class), $container->get(PropertyRepositoryInterface::class), $container->get(AccommodationTypeRepositoryInterface::class));
        });
        $container->addShared(BookingEditPricingService::class, function () use ($container): BookingEditPricingService {
            return new BookingEditPricingService($container->get(AvailabilityEngineInterface::class), $container->get(BookingChargePricingService::class), $container->get(AccommodationPricingService::class), $container->get(StayExtrasInterface::class));
        });
        $container->addShared(BookingEditAuditService::class, function () use ($container): BookingEditAuditService {
            return new BookingEditAuditService($container->get(BookingAuditLogRepositoryInterface::class), $container->get(BookingRoomAssignmentAuditService::class));
        });
        $container->addShared(BookingEditService::class, function () use ($container): BookingEditService {
            return new BookingEditService($container->get(BookingRepositoryInterface::class), $container->get(BookingEditPlanner::class), $container->get(BookingEditPricingService::class), $container->get(BookingCalendarTargetValidator::class), $container->get(BookingPolicySnapshotService::class), $container->get(BookingEditAuditService::class), $container->get(PaymentRepositoryInterface::class), $container->get(BookingWorkflowPorts::class));
        });
    }
    /**
     * Register physical-room assignment workflow.
     *
     * @param Container $container League container.
     */
    private static function register_booking_assignment_service(Container $container): void
    {
        $container->addShared(ConfirmationRoomAutoAssigner::class, fn(): ConfirmationRoomAutoAssigner => new ConfirmationRoomAutoAssigner($container->get(PropertyRepositoryInterface::class), $container->get(BookingAutoAssignmentReadRepositoryInterface::class), $container->get(BookingAutoAssignmentCandidateEvaluator::class), new ConfirmationRoomSelector(), $container->get(AccommodationServicePeriodRepositoryInterface::class), $container->get(BookingRepositoryInterface::class), $container->get(BookingRoomAssignmentAuditService::class), $container->get(ClockProviderInterface::class)));
        $container->addShared(BookingAssignmentExecutor::class, function () use ($container): BookingAssignmentExecutor {
            return new BookingAssignmentExecutor($container->get(BookingRepositoryInterface::class), $container->get(AccommodationRepositoryInterface::class), $container->get(AccommodationServicePeriodRepositoryInterface::class), $container->get(BookingRoomAssignmentAuditService::class), $container->get(BookingAssignmentPolicy::class), $container->get(ExternalBlockReaderInterface::class));
        });
        $container->addShared(BookingAssignmentService::class, function () use ($container): BookingAssignmentService {
            return new BookingAssignmentService($container->get(TransactionManagerInterface::class), $container->get(BookingAssignmentExecutor::class));
        });
        $container->addShared(BookingAutoAssignmentPlanner::class, function () use ($container): BookingAutoAssignmentPlanner {
            return new BookingAutoAssignmentPlanner($container->get(BookingAutoAssignmentReadRepositoryInterface::class), $container->get(BookingAutoAssignmentCandidateEvaluator::class));
        });
        $container->addShared(BookingAutoAssignmentService::class, function () use ($container): BookingAutoAssignmentService {
            return new BookingAutoAssignmentService($container->get(TransactionManagerInterface::class), $container->get(BookingAssignmentExecutor::class), $container->get(LoggerInterface::class));
        });
    }
    /**
     * Booking charge and coupon pricing services.
     *
     * @param Container $container League container.
     */
    private static function register_booking_pricing_services(Container $container): void
    {
        $container->addShared(AccommodationPricingService::class)->addArguments(array(StayDiscountInterface::class, CouponQuoteInterface::class));
        $container->addShared(PricePreviewBuilder::class)->addArguments(array(BookingChargePricingService::class, AccommodationPricingService::class, BookingPolicySnapshotService::class));
        $container->addShared(BookingChargePricingService::class, function () use ($container): BookingChargePricingService {
            return new BookingChargePricingService($container->get(BookingChargeLockPorts::class), $container->get(ChargeCalculationResultSerializerInterface::class));
        });
        $container->addShared(BookingPricingPorts::class, function () use ($container): BookingPricingPorts {
            return new BookingPricingPorts($container->get(BookingChargePricingService::class), $container->get(BookingCurrencyResolver::class), $container->get(AccommodationPricingService::class), $container->get(\AmeliaStay\Application\Payment\Service\PaymentGatewayRegistry::class), $container->get(StayExtrasInterface::class));
        });
    }
    /**
     * Booking status transition and no-show services.
     *
     * @param Container $container League container.
     */
    private static function register_booking_status_services(Container $container): void
    {
        $container->addShared(CalendarBookingPaymentSummaryService::class, function () use ($container): CalendarBookingPaymentSummaryService {
            return new CalendarBookingPaymentSummaryService($container->get(PaymentRepositoryInterface::class), $container->get(BookingObligationRepositoryInterface::class), $container->get(PropertyRepositoryInterface::class));
        });
        $container->addShared(CalendarBookingConflictService::class, function () use ($container): CalendarBookingConflictService {
            return new CalendarBookingConflictService($container->get(BookingRepositoryInterface::class), $container->get(AccommodationServicePeriodRepositoryInterface::class), $container->get(GuestRepositoryInterface::class));
        });
        $container->addShared(CalendarBookingDetailsService::class, function () use ($container): CalendarBookingDetailsService {
            return new CalendarBookingDetailsService($container->get(BookingTransitionCapabilitiesService::class), $container->get(CalendarBookingPaymentSummaryService::class), $container->get(CalendarBookingConflictService::class), $container->get(GuestRepositoryInterface::class), $container->get(PropertyRepositoryInterface::class), $container->get(BookingObligationRepositoryInterface::class), $container->get(\AmeliaStay\Application\Payment\Service\BookingBalanceAdjustmentPolicy::class), $container->get(GuestIdDocumentService::class), $container->get(BookingExtraRepositoryInterface::class));
        });
        $container->addShared(BookingTransitionCapabilitiesService::class, function () use ($container): BookingTransitionCapabilitiesService {
            return new BookingTransitionCapabilitiesService($container->get(AccommodationRepositoryInterface::class), $container->get(AccommodationServicePeriodRepositoryInterface::class), $container->get(PaymentRepositoryInterface::class), $container->get(PropertyRepositoryInterface::class), $container->get(ClockProviderInterface::class));
        });
        $container->addShared(BookingNoShowService::class, function () use ($container): BookingNoShowService {
            return new BookingNoShowService($container->get(BookingRepositoryInterface::class), $container->get(BookingAuditLogRepositoryInterface::class), $container->get(BookingWorkflowPorts::class), $container->get(BookingSettlementCalculator::class), $container->get(BookingFeeRecorder::class));
        });
        $container->addShared(BookingStatusTransitionService::class, function () use ($container): BookingStatusTransitionService {
            return new BookingStatusTransitionService($container->get(BookingRepositoryInterface::class), $container->get(BookingAuditLogRepositoryInterface::class), $container->get(TransactionManagerInterface::class), $container->get(EventDispatcherInterface::class), $container->get(AvailabilityEngineInterface::class), $container->get(ClockProviderInterface::class), $container->get(BookingTransitionCapabilitiesService::class), $container->get(ConfirmationRoomAutoAssigner::class), $container->get(\AmeliaStay\Application\Payment\Service\CaptureInventoryGate::class));
        });
    }
    /**
     * Booking REST controllers.
     *
     * @param Container $container League container.
     */
    private static function register_booking_controllers(Container $container): void
    {
        \AmeliaStay\Infrastructure\Container\Binding\Rest\BookingConfirmationBindings::register($container);
        $container->addShared(PublicBookingConfirmation::class)->addArguments(array(BookingCreationService::class, ConfirmKeyRepositoryInterface::class, BookingRepositoryInterface::class, ClockProviderInterface::class, \AmeliaStayVendor\Psr\Log\LoggerInterface::class));
        $container->add(BookingController::class, function () use ($container): BookingController {
            return new BookingController($container->get(BookingInitiationService::class), $container->get(PublicBookingConfirmation::class), $container->get(\AmeliaStay\Application\Booking\Service\BookingConfirmationReader::class), $container->get(\AmeliaStay\Infrastructure\WP\Frontend\BookingReturnUrl::class), $container->get(\AmeliaStay\Application\Payment\Service\BankTransferInstructionsService::class), $container->get(RateLimiter::class), null, new PublicGuestIdDocumentInput($container->get(PropertyRepositoryInterface::class)));
        });
        $container->add(BookingAdminController::class, function () use ($container): BookingAdminController {
            $controller = new BookingAdminController($container->get(BookingRepositoryInterface::class), $container->get(AdminBookingCreationService::class), new \AmeliaStay\Infrastructure\WP\Rest\Booking\Admin\AdminBookingPricingInputs($container->get(AvailabilityEngineInterface::class), $container->get(PricePreviewBuilder::class)), $container->get(PropertyRepositoryInterface::class), $container->get(RatePlanRepositoryInterface::class), $container->get(CalendarBookingDetailsService::class));
            $controller->set_edit_service($container->get(BookingEditService::class));
            return $controller;
        });
        $container->add(BookingLifecycleController::class, function () use ($container): BookingLifecycleController {
            $controller = new BookingLifecycleController($container->get(BookingRepositoryInterface::class), $container->get(BookingModificationService::class), $container->get(BookingCancellationService::class), $container->get(BookingNoShowService::class), $container->get(BookingStatusTransitionService::class), $container->get(BookingAssignmentService::class), $container->get(BookingAuditLogRepositoryInterface::class));
            $controller->set_id_documents($container->get(GuestIdDocumentService::class));
            return $controller;
        });
        $container->add(BookingSettlementPreviewController::class, function () use ($container): BookingSettlementPreviewController {
            return new BookingSettlementPreviewController($container->get(BookingSettlementPreviewService::class));
        });
        $container->add(BookingAssignmentReadController::class, function () use ($container): BookingAssignmentReadController {
            return new BookingAssignmentReadController($container->get(BookingRepositoryInterface::class), $container->get(BookingAssignmentReadQuery::class), $container->get(BookingAssignmentPolicy::class));
        });
        $container->add(BookingAutoAssignmentController::class, function () use ($container): BookingAutoAssignmentController {
            return new BookingAutoAssignmentController($container->get(BookingAutoAssignmentPlanner::class), $container->get(BookingAutoAssignmentService::class), new BookingAutoAssignmentRequestHydrator());
        });
    }
}
