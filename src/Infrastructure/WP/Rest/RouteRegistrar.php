<?php

/**
 * REST route registrar.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\WP\Rest;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\WP\Rest\Calendar\AvailabilityBlockController;
use AmeliaStay\Infrastructure\Container\ContainerFactory;
use AmeliaStay\Infrastructure\WP\Rest\Ai\AiApplyController;
use AmeliaStay\Infrastructure\WP\Rest\Ai\AiSessionController;
use AmeliaStay\Infrastructure\WP\Rest\Ai\AiSetupController;
use AmeliaStay\Infrastructure\WP\Rest\Ai\AiVerificationController;
use AmeliaStay\Infrastructure\WP\Rest\Ai\ManualSetupController;
use AmeliaStay\Infrastructure\WP\Rest\Setup\DemoDataController;
use AmeliaStay\Infrastructure\WP\Rest\Amenity\AmenityController;
use AmeliaStay\Infrastructure\WP\Rest\Availability\AvailabilityController;
use AmeliaStay\Infrastructure\WP\Rest\Booking\Admin\BookingAdminController;
use AmeliaStay\Infrastructure\WP\Rest\Booking\BookingAssignmentReadController;
use AmeliaStay\Infrastructure\WP\Rest\Booking\BookingAutoAssignmentController;
use AmeliaStay\Infrastructure\WP\Rest\Booking\BookingController;
use AmeliaStay\Infrastructure\WP\Rest\Booking\BookingLifecycleController;
use AmeliaStay\Infrastructure\WP\Rest\Booking\BookingSettlementPreviewController;
use AmeliaStay\Infrastructure\WP\Rest\Calendar\CalendarPreferencesController;
use AmeliaStay\Infrastructure\WP\Rest\RatePlan\RateCalendarPreferencesController;
use AmeliaStay\Infrastructure\WP\Rest\Calendar\CalendarTimelineController;
use AmeliaStay\Infrastructure\WP\Rest\Finance\BookingPolicy\BookingPolicyController;
use AmeliaStay\Infrastructure\WP\Rest\Finance\ChargeRule\ChargeRuleController;
use AmeliaStay\Infrastructure\WP\Rest\Guest\GuestController;
use AmeliaStay\Infrastructure\WP\Rest\Payment\PaymentAdminController;
use AmeliaStay\Infrastructure\WP\Rest\Payment\RecordPaymentController;
use AmeliaStay\Infrastructure\WP\Rest\Payment\PaymentConfigController;
use AmeliaStay\Infrastructure\WP\Rest\Payment\PaymentAtBookingController;
use AmeliaStay\Infrastructure\WP\Rest\Property\PropertyController;
use AmeliaStay\Infrastructure\WP\Rest\RatePlan\NightlyRateController;
use AmeliaStay\Infrastructure\WP\Rest\RatePlan\RatePlanController;
use AmeliaStay\Infrastructure\WP\Rest\RatePlan\RatePlanSetupController;
use AmeliaStay\Infrastructure\WP\Rest\RatePlan\PricingEditorController;
use AmeliaStay\Infrastructure\WP\Rest\Restriction\RestrictionController;
use AmeliaStay\Infrastructure\WP\Rest\Accommodation\AccommodationController;
use AmeliaStay\Infrastructure\WP\Rest\Accommodation\AccommodationServicePeriodController;
use AmeliaStay\Infrastructure\WP\Rest\AccommodationType\AccommodationTypeController;
use AmeliaStay\Infrastructure\WP\Rest\Settings\PluginSettingsController;
use AmeliaStay\Infrastructure\Logger\ChannelLoggerInterface;
use AmeliaStayVendor\Psr\Container\ContainerInterface;
use RuntimeException;
/**
 * Registers every route without resolving controllers from the DI container.
 * Adding a new controller is a single-line change to the
 * {@see CONTROLLERS} array.
 */
final class RouteRegistrar
{
    /**
     * Controller class names to register, in declaration order.
     *
     * @var list<class-string<AbstractController>>
     */
    private const CONTROLLERS = array(PropertyController::class, AmenityController::class, AccommodationTypeController::class, AccommodationController::class, AccommodationServicePeriodController::class, RatePlanController::class, RatePlanSetupController::class, PricingEditorController::class, BookingPolicyController::class, ChargeRuleController::class, NightlyRateController::class, RestrictionController::class, AvailabilityController::class, GuestController::class, PluginSettingsController::class, BookingController::class, BookingAdminController::class, \AmeliaStay\Infrastructure\WP\Rest\Booking\Admin\BookingListController::class, BookingLifecycleController::class, BookingSettlementPreviewController::class, BookingAssignmentReadController::class, BookingAutoAssignmentController::class, CalendarPreferencesController::class, RateCalendarPreferencesController::class, CalendarTimelineController::class, AvailabilityBlockController::class, PaymentConfigController::class, PaymentAtBookingController::class, PaymentAdminController::class, \AmeliaStay\Infrastructure\WP\Rest\Payment\BankTransferSettingsController::class, RecordPaymentController::class, \AmeliaStay\Infrastructure\WP\Rest\Payment\RecordRefundController::class, \AmeliaStay\Infrastructure\WP\Rest\Payment\AdjustBalanceController::class, \AmeliaStay\Infrastructure\WP\Rest\Finance\TransactionController::class, \AmeliaStay\Infrastructure\WP\Rest\Finance\TransactionBookingLookupController::class, AiSetupController::class, AiSessionController::class, AiApplyController::class, AiVerificationController::class, ManualSetupController::class, DemoDataController::class, \AmeliaStay\Infrastructure\WP\Rest\Setup\BookingPageController::class, \AmeliaStay\Infrastructure\WP\Rest\Notice\DismissNoticeController::class, \AmeliaStay\Infrastructure\WP\Rest\Catalog\PublicCatalogController::class, \AmeliaStay\Infrastructure\WP\Rest\Search\SearchResultsController::class, \AmeliaStay\Infrastructure\WP\Rest\Availability\AvailabilityCalendarController::class, \AmeliaStay\Infrastructure\WP\Rest\Block\BookingBlockOptionsController::class);
    /**
     * DI container.
     *
     * @var ContainerInterface
     */
    private ContainerInterface $container;
    /**
     * Constructor.
     *
     * @param ContainerInterface $container DI container.
     */
    public function __construct(ContainerInterface $container)
    {
        $this->container = $container;
    }
    /**
     * Register all REST routes for Amelia Stay.
     *
     * Registers lightweight definitions for every controller. Callbacks resolve
     * the relevant controller only when WordPress invokes them.
     *
     * @return void
     */
    public function register_routes(): void
    {
        \AmeliaStay\Infrastructure\WP\Rest\RouteParameters::register_hooks();
        $controllers = self::CONTROLLERS;
        foreach (ContainerFactory::get_module_registry()->all() as $module) {
            $controllers = \array_merge($controllers, $module->rest_controllers());
        }
        foreach ($controllers as $controller_class) {
            $controller_class::register_route_definitions(new \AmeliaStay\Infrastructure\WP\Rest\RouteDefinition($controller_class::route_base(), fn(): \AmeliaStay\Infrastructure\WP\Rest\AbstractController => $this->resolve($controller_class)));
        }
    }
    /**
     * Resolve a requested controller through the existing DI bindings.
     *
     * @param string $controller_class Controller class.
     * @throws RuntimeException When the container returns an invalid controller.
     */
    private function resolve(string $controller_class): \AmeliaStay\Infrastructure\WP\Rest\AbstractController
    {
        $controller = $this->container->get($controller_class);
        if (!$controller instanceof $controller_class) {
            throw new RuntimeException(\sprintf('Failed resolving REST controller "%s": got %s.', \esc_html($controller_class), \esc_html(\get_debug_type($controller))));
        }
        if ($this->container->has(ChannelLoggerInterface::class)) {
            $controller->ensure_logger(fn(): ChannelLoggerInterface => $this->container->get(ChannelLoggerInterface::class));
        }
        return $controller;
    }
}
