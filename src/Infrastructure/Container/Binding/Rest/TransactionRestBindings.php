<?php

/**
 * Finance → Transactions DI bindings.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Container\Binding\Rest;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Booking\Service\CalendarBookingPaymentSummaryService;
use AmeliaStay\Application\Payment\Service\AdjustBalanceService;
use AmeliaStay\Application\Payment\Service\BankTransferService;
use AmeliaStay\Application\Payment\Service\BookingBalanceAdjustmentPolicy;
use AmeliaStay\Application\Payment\Service\RecordRefundService;
use AmeliaStay\Application\Payment\Service\TransactionActionPolicy;
use AmeliaStay\Application\Payment\Service\VoidPaymentService;
use AmeliaStay\Application\Payment\Service\PaymentGatewayRegistry;
use AmeliaStay\Domain\Booking\Repository\BookingAuditLogRepositoryInterface;
use AmeliaStay\Domain\Booking\Repository\BookingRepositoryInterface;
use AmeliaStay\Domain\Payment\Repository\PaymentRepositoryInterface;
use AmeliaStay\Domain\Property\Repository\PropertyRepositoryInterface;
use AmeliaStay\Infrastructure\Persistence\Booking\BookingListReader;
use AmeliaStay\Infrastructure\Persistence\Guest\GuestMapper;
use AmeliaStay\Infrastructure\Persistence\Payment\TransactionActionLock;
use AmeliaStay\Infrastructure\Persistence\Payment\TransactionDetailReader;
use AmeliaStay\Infrastructure\Persistence\Payment\TransactionLedgerQuery;
use AmeliaStay\Infrastructure\Persistence\Payment\TransactionReader;
use AmeliaStay\Infrastructure\WP\Rest\Finance\TransactionController;
use AmeliaStay\Infrastructure\WP\Rest\Finance\TransactionBookingLookupController;
use AmeliaStay\Infrastructure\WP\Rest\Finance\TransactionScope;
use AmeliaStay\Infrastructure\WP\Rest\Payment\PaymentRefundAdminHandler;
use AmeliaStayVendor\League\Container\Container;
/**
 * Registers the Transactions readers and controllers.
 */
final class TransactionRestBindings
{
    /**
     * Register services.
     *
     * @param Container $container League container.
     */
    public static function register(Container $container): void
    {
        $container->addShared(TransactionLedgerQuery::class, static function () use ($container): TransactionLedgerQuery {
            global $wpdb;
            return new TransactionLedgerQuery($wpdb, $container->get(PaymentGatewayRegistry::class));
        });
        $container->addShared(TransactionActionLock::class, static function (): TransactionActionLock {
            global $wpdb;
            return new TransactionActionLock($wpdb);
        });
        $container->addShared(TransactionActionPolicy::class);
        $container->addShared(TransactionScope::class)->addArgument(PropertyRepositoryInterface::class);
        $container->addShared(TransactionReader::class)->addArguments(array(TransactionLedgerQuery::class, GuestMapper::class, TransactionActionPolicy::class, PaymentGatewayRegistry::class));
        $container->addShared(TransactionDetailReader::class)->addArguments(array(TransactionLedgerQuery::class, GuestMapper::class, PaymentRepositoryInterface::class, BookingRepositoryInterface::class, CalendarBookingPaymentSummaryService::class, BookingAuditLogRepositoryInterface::class, TransactionActionPolicy::class, BookingBalanceAdjustmentPolicy::class, PaymentGatewayRegistry::class));
        $container->add(TransactionController::class)->addArguments(array(TransactionReader::class, TransactionDetailReader::class, TransactionScope::class, BankTransferService::class, VoidPaymentService::class, PaymentRefundAdminHandler::class, TransactionActionLock::class, RecordRefundService::class, AdjustBalanceService::class));
        $container->add(TransactionBookingLookupController::class)->addArguments(array(TransactionScope::class, BookingListReader::class));
    }
}
