<?php

/**
 * Core gateway refund ledger handlers and reconciliation.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Container\Binding\Rest;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Payment\Service\AdjustBalanceService;
use AmeliaStay\Application\Payment\Service\BookingPaymentAuditService;
use AmeliaStay\Application\Payment\Service\PaymentGatewayRegistry;
use AmeliaStay\Application\Payment\Service\PaymentService;
use AmeliaStay\Application\Payment\Service\RefundReconciliationService;
use AmeliaStay\Domain\Payment\Repository\PaymentRepositoryInterface;
use AmeliaStay\Domain\Shared\Port\TransactionManagerInterface;
use AmeliaStay\Infrastructure\Scheduler\Tasks\PendingRefundReconciliationTask;
use AmeliaStay\Infrastructure\WP\Rest\Payment\PaymentRefundAdminHandler;
use AmeliaStayVendor\League\Container\Container;
use AmeliaStayVendor\Psr\Log\LoggerInterface;
/** Refund orchestration remains available independently of optional integrations. */
final class RefundBindings
{
    /** Service identifiers owned by core. */
    public const PROVIDES = array(RefundReconciliationService::class, PendingRefundReconciliationTask::class, PaymentRefundAdminHandler::class);
    /**
     * Register without resolving a gateway adapter.
     *
     * @param Container $container Current blog container.
     */
    public static function register(Container $container): void
    {
        $container->addShared(PaymentRefundAdminHandler::class, static fn(): PaymentRefundAdminHandler => new PaymentRefundAdminHandler($container->get(PaymentService::class)));
        $container->addShared(RefundReconciliationService::class, static fn(): RefundReconciliationService => new RefundReconciliationService($container->get(PaymentGatewayRegistry::class), $container->get(PaymentRepositoryInterface::class), $container->get(BookingPaymentAuditService::class), $container->get(TransactionManagerInterface::class), $container->get(AdjustBalanceService::class)));
        $container->addShared(PendingRefundReconciliationTask::class, static function () use ($container): PendingRefundReconciliationTask {
            global $wpdb;
            return new PendingRefundReconciliationTask($container->get(PaymentRepositoryInterface::class), $container->get(RefundReconciliationService::class), $wpdb, $container->get(LoggerInterface::class), $container->get(PaymentGatewayRegistry::class));
        });
    }
}
