<?php

/**
 * Payment infrastructure service provider.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Container\Provider;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Payment\Service\BookingPaymentService;
use AmeliaStay\Application\Payment\Service\BookingPaymentAuditService;
use AmeliaStay\Application\Payment\Service\PaymentService;
use AmeliaStay\Domain\Payment\Repository\PaymentRepositoryInterface;
use AmeliaStay\Infrastructure\Container\Binding\Rest\PaymentRestBindings;
use AmeliaStay\Infrastructure\Scheduler\Tasks\PendingBookingPaymentCleanupTask;
use AmeliaStay\Infrastructure\WP\Rest\Payment\PaymentConfigController;
use AmeliaStay\Infrastructure\WP\Rest\Payment\RecordPaymentController;
use AmeliaStay\Infrastructure\WP\Rest\Payment\PaymentAtBookingController;
use AmeliaStay\Infrastructure\WP\Rest\Payment\PaymentAdminController;
use AmeliaStayVendor\League\Container\Container;
/**
 * Registers payment gateways, payment services, tasks, and payment REST controllers.
 */
final class PaymentServiceProvider extends \AmeliaStay\Infrastructure\Container\Provider\ListedServiceProvider
{
    /**
     * Services provided by this provider.
     *
     * @var array<int, string>
     */
    protected $provides = array();
    /**
     * Build the service list at runtime for the PHP 7.4 build.
     */
    public function __construct()
    {
        $this->provides = array_merge([BookingPaymentAuditService::class, BookingPaymentService::class, \AmeliaStay\Application\Payment\Service\CaptureInventoryGate::class, \AmeliaStay\Domain\Availability\Service\StayUnitAvailabilityInterface::class, \AmeliaStay\Infrastructure\WP\Rest\Payment\BankTransferSettingsController::class, RecordPaymentController::class, PaymentAdminController::class, PaymentConfigController::class, PaymentAtBookingController::class, \AmeliaStay\Infrastructure\Payment\PublicPaymentConfig::class, PaymentRepositoryInterface::class, \AmeliaStay\Domain\Payment\Repository\BookingObligationRepositoryInterface::class, PaymentService::class, \AmeliaStay\Application\Payment\Service\RecordPaymentService::class, PendingBookingPaymentCleanupTask::class], \AmeliaStay\Infrastructure\Container\Binding\Rest\RefundBindings::PROVIDES, [\AmeliaStay\Application\Payment\Service\VoidPaymentService::class, \AmeliaStay\Application\Payment\Service\BankTransferService::class, \AmeliaStay\Application\Payment\Service\BankTransferTerms::class, \AmeliaStay\Application\Payment\Service\BankTransferInstructionsService::class, \AmeliaStay\Application\Payment\Service\TransactionActionPolicy::class, \AmeliaStay\Infrastructure\Persistence\Payment\TransactionLedgerQuery::class, \AmeliaStay\Infrastructure\Persistence\Payment\TransactionActionLock::class, \AmeliaStay\Infrastructure\Persistence\Payment\TransactionReader::class, \AmeliaStay\Infrastructure\Persistence\Payment\TransactionDetailReader::class, \AmeliaStay\Infrastructure\WP\Rest\Finance\TransactionScope::class, \AmeliaStay\Infrastructure\WP\Rest\Finance\TransactionController::class, \AmeliaStay\Infrastructure\WP\Rest\Finance\TransactionBookingLookupController::class]);
    }
    /**
     * {@inheritDoc}
     */
    public function register(): void
    {
        $container = $this->resolve_container();
        PaymentRestBindings::register($container);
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
