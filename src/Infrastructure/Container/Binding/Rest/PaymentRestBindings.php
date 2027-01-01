<?php

/**
 * League container registrations for payment REST stack.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Container\Binding\Rest;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Payment\Service\AdjustBalanceService;
use AmeliaStay\Application\Payment\Service\BankTransferService;
use AmeliaStay\Application\Payment\Service\BookingBalanceAdjustmentPolicy;
use AmeliaStay\Application\Payment\Service\BookingPaymentService;
use AmeliaStay\Application\Payment\Service\BookingPaymentAuditService;
use AmeliaStay\Application\Payment\Service\CaptureInventoryGate;
use AmeliaStay\Application\Payment\Service\PaymentService;
use AmeliaStay\Application\Payment\Service\PaymentGatewayRegistry;
use AmeliaStay\Application\Payment\Service\RecordPaymentService;
use AmeliaStay\Application\Payment\Service\RecordRefundService;
use AmeliaStay\Application\Payment\Service\VoidPaymentService;
use AmeliaStay\Infrastructure\WP\Rest\Payment\AdjustBalanceController;
use AmeliaStay\Infrastructure\WP\Rest\Payment\RecordPaymentController;
use AmeliaStay\Infrastructure\WP\Rest\Payment\RecordRefundController;
use AmeliaStay\Domain\Booking\Repository\BookingAuditLogRepositoryInterface;
use AmeliaStay\Domain\Booking\Repository\BookingRepositoryInterface;
use AmeliaStay\Domain\Finance\Repository\CancellationPolicyRepositoryInterface;
use AmeliaStay\Domain\Payment\Repository\BookingObligationRepositoryInterface;
use AmeliaStay\Domain\Payment\Repository\PaymentRepositoryInterface;
use AmeliaStay\Domain\Property\Repository\PropertyRepositoryInterface;
use AmeliaStay\Domain\Shared\Port\TransactionManagerInterface;
use AmeliaStay\Infrastructure\Payment\Square\ApplePay\ApplePayDomains;
use AmeliaStay\Infrastructure\Persistence\Payment\WpdbBookingObligationRepository;
use AmeliaStay\Infrastructure\Persistence\Payment\WpdbPaymentFailureWriter;
use AmeliaStay\Infrastructure\Persistence\Payment\WpdbPaymentRepository;
use AmeliaStay\Infrastructure\Scheduler\Tasks\PendingBookingPaymentCleanupTask;
use AmeliaStay\Infrastructure\WP\Rest\Payment\PaymentAtBookingReader;
use AmeliaStay\Infrastructure\WP\Rest\Payment\PaymentAdminController;
use AmeliaStay\Infrastructure\WP\Rest\Payment\PaymentRefundAdminHandler;
use AmeliaStay\Infrastructure\Payment\Settings\GatewaySettingsService;
use AmeliaStay\Infrastructure\Payment\Square\Connect\SquareConnectService;
use AmeliaStay\Infrastructure\WP\Rest\Middleware\RateLimiter;
use AmeliaStayVendor\League\Container\Container;
/**
 * Registers payment gateways, handlers, tasks, and REST controllers.
 */
final class PaymentRestBindings
{
    /**
     * Register payment gateways, handlers, tasks, and REST controllers.
     *
     * @param Container $container League container.
     */
    public static function register(Container $container): void
    {
        \AmeliaStay\Infrastructure\Container\Binding\Rest\PaymentHoldBindings::register_capture_gate($container);
        \AmeliaStay\Infrastructure\Container\Binding\Rest\RefundBindings::register($container);
        self::register_payment_core_services($container);
        $container->addShared(RecordPaymentService::class)->addArguments(array(BookingRepositoryInterface::class, PaymentRepositoryInterface::class, BookingAuditLogRepositoryInterface::class, TransactionManagerInterface::class, \AmeliaStay\Application\Booking\Service\CalendarBookingPaymentSummaryService::class));
        $container->add(RecordPaymentController::class)->addArgument(RecordPaymentService::class);
        $container->addShared(BookingBalanceAdjustmentPolicy::class)->addArgument(PropertyRepositoryInterface::class);
        $container->addShared(AdjustBalanceService::class)->addArguments(array(BookingRepositoryInterface::class, PaymentRepositoryInterface::class, BookingObligationRepositoryInterface::class, BookingAuditLogRepositoryInterface::class, TransactionManagerInterface::class, \AmeliaStay\Application\Booking\Service\CalendarBookingPaymentSummaryService::class, BookingBalanceAdjustmentPolicy::class, \AmeliaStayVendor\Psr\Log\LoggerInterface::class));
        $container->add(AdjustBalanceController::class)->addArgument(AdjustBalanceService::class);
        $container->addShared(RecordRefundService::class)->addArguments(array(BookingRepositoryInterface::class, PaymentRepositoryInterface::class, BookingPaymentAuditService::class, TransactionManagerInterface::class, \AmeliaStay\Application\Booking\Service\CalendarBookingPaymentSummaryService::class, AdjustBalanceService::class));
        $container->add(RecordRefundController::class)->addArgument(RecordRefundService::class);
        $container->addShared(VoidPaymentService::class)->addArguments(array(PaymentRepositoryInterface::class, BookingAuditLogRepositoryInterface::class, TransactionManagerInterface::class, BookingRepositoryInterface::class));
        $container->addShared(\AmeliaStay\Application\Payment\Service\BankTransferTerms::class)->addArgument(PropertyRepositoryInterface::class);
        $container->addShared(\AmeliaStay\Application\Payment\Service\BankTransferInstructionsService::class)->addArguments(array(PaymentRepositoryInterface::class, \AmeliaStay\Application\Payment\Service\BankTransferTerms::class, \AmeliaStay\Infrastructure\WP\Options\PluginSettingsPriceFormatProvider::class));
        $container->addShared(BankTransferService::class)->addArguments(array(PaymentRepositoryInterface::class, BookingAuditLogRepositoryInterface::class, TransactionManagerInterface::class, BookingRepositoryInterface::class, \AmeliaStay\Application\Booking\Service\CalendarBookingPaymentSummaryService::class, \AmeliaStay\Application\Payment\Service\BankTransferTerms::class));
        $container->add(\AmeliaStay\Infrastructure\WP\Rest\Payment\BankTransferSettingsController::class)->addArguments(array(PropertyRepositoryInterface::class, \AmeliaStay\Infrastructure\WP\Rest\Payment\BankTransferSettingsValidator::class));
        self::register_payment_handlers_and_tasks($container);
        self::register_payment_controllers($container);
        \AmeliaStay\Infrastructure\Container\Binding\Rest\TransactionRestBindings::register($container);
    }
    /**
     * Register payment encryptors, gateways, repository, and app services.
     *
     * @param Container $container League container.
     */
    private static function register_payment_core_services(Container $container): void
    {
        $container->addShared(PaymentRepositoryInterface::class, static function () use ($container): PaymentRepositoryInterface {
            global $wpdb;
            return new WpdbPaymentRepository($wpdb, $container->get(PaymentGatewayRegistry::class));
        });
        $container->addShared(BookingObligationRepositoryInterface::class, static function (): BookingObligationRepositoryInterface {
            global $wpdb;
            return new WpdbBookingObligationRepository($wpdb);
        });
        $container->addShared(BookingPaymentAuditService::class, function () use ($container): BookingPaymentAuditService {
            return new BookingPaymentAuditService($container->get(BookingAuditLogRepositoryInterface::class));
        });
        $container->addShared(PaymentService::class, function () use ($container): PaymentService {
            return new PaymentService($container->get(PaymentGatewayRegistry::class), $container->get(PaymentRepositoryInterface::class), $container->get(BookingPaymentAuditService::class), $container->get(TransactionManagerInterface::class));
        });
        $container->addShared(BookingPaymentService::class, function () use ($container): BookingPaymentService {
            global $wpdb;
            return new BookingPaymentService($container->get(PaymentRepositoryInterface::class), $container->get(BookingRepositoryInterface::class), $container->get(\AmeliaStayVendor\Psr\Log\LoggerInterface::class), $container->get(TransactionManagerInterface::class), $container->get(BookingPaymentAuditService::class), $container->get(CaptureInventoryGate::class), $container->get(PaymentGatewayRegistry::class), new WpdbPaymentFailureWriter($wpdb), $container->get(\AmeliaStay\Application\Booking\Service\ConfirmationRoomAutoAssigner::class));
        });
    }
    /**
     * Register webhook/return handlers and scheduler task dependencies.
     *
     * @param Container $container League container.
     */
    private static function register_payment_handlers_and_tasks(Container $container): void
    {
        $container->addShared(PendingBookingPaymentCleanupTask::class, function () use ($container): PendingBookingPaymentCleanupTask {
            return new PendingBookingPaymentCleanupTask($container->get(PaymentRepositoryInterface::class), $container->get(PaymentGatewayRegistry::class), $container->get(BookingPaymentService::class), $container->get(\AmeliaStayVendor\Psr\Log\LoggerInterface::class));
        });
    }
    /**
     * Register payment REST controllers.
     *
     * @param Container $container League container.
     */
    private static function register_payment_controllers(Container $container): void
    {
        $container->addShared(\AmeliaStay\Infrastructure\Payment\PublicPaymentConfig::class, static fn(): \AmeliaStay\Infrastructure\Payment\PublicPaymentConfig => new \AmeliaStay\Infrastructure\Payment\PublicPaymentConfig(static fn() => $container->get(ApplePayDomains::class), $container->get(PaymentGatewayRegistry::class)));
        $container->add(\AmeliaStay\Infrastructure\WP\Rest\Payment\PaymentConfigController::class)->addArgument(\AmeliaStay\Infrastructure\Payment\PublicPaymentConfig::class)->addArgument(RateLimiter::class);
        $container->add(\AmeliaStay\Infrastructure\WP\Rest\Payment\PaymentAtBookingController::class, static fn() => new \AmeliaStay\Infrastructure\WP\Rest\Payment\PaymentAtBookingController(new PaymentAtBookingReader($container->get(CancellationPolicyRepositoryInterface::class), $container->get(PaymentGatewayRegistry::class))));
        $container->add(PaymentAdminController::class, function () use ($container): PaymentAdminController {
            return new PaymentAdminController($container->get(PaymentRefundAdminHandler::class), $container->get(GatewaySettingsService::class), new PaymentAtBookingReader($container->get(CancellationPolicyRepositoryInterface::class), $container->get(PaymentGatewayRegistry::class)), $container->get(RateLimiter::class), null, $container->get(SquareConnectService::class), $container->get(ApplePayDomains::class));
        });
    }
}
