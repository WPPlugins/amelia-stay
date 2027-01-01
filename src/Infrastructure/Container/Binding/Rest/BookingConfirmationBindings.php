<?php

/**
 * Public confirmation read model bindings.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Container\Binding\Rest;

defined( 'ABSPATH' ) || exit;

use AmeliaStayVendor\League\Container\Container;
/** Keeps confirmation assembly separate from booking mutation wiring. */
final class BookingConfirmationBindings
{
    /**
     * Register confirmation collaborators and the pending payment check of the registered gateways.
     *
     * @param Container $container League container.
     */
    public static function register(Container $container): void
    {
        $container->addShared(\AmeliaStay\Application\Booking\Service\GuestPaymentStatusResolver::class)->addArgument(\AmeliaStay\Application\Payment\Service\PaymentGatewayRegistry::class);
        $container->addShared(\AmeliaStay\Domain\Booking\Service\ConfirmationTokenLifetime::class);
        $container->addShared(\AmeliaStay\Application\Booking\Service\BookingConfirmationAssembler::class)->addArguments(array(\AmeliaStay\Domain\Property\Repository\PropertyRepositoryInterface::class, \AmeliaStay\Domain\AccommodationType\Repository\AccommodationTypeRepositoryInterface::class, \AmeliaStay\Domain\RatePlan\Repository\RatePlanRepositoryInterface::class, \AmeliaStay\Domain\Guest\Repository\GuestRepositoryInterface::class, \AmeliaStay\Application\Booking\Service\CalendarBookingPaymentSummaryService::class, \AmeliaStay\Application\Booking\Service\BookingPolicyText::class, \AmeliaStay\Application\Payment\Service\BankTransferInstructionsService::class, \AmeliaStay\Domain\Payment\Repository\PaymentRepositoryInterface::class, \AmeliaStay\Application\Booking\Service\GuestPaymentStatusResolver::class));
        $container->addShared(\AmeliaStay\Application\Booking\Service\BookingConfirmationReader::class)->addArguments(array(\AmeliaStay\Domain\Booking\Repository\BookingConfirmationTokenRepositoryInterface::class, \AmeliaStay\Domain\Booking\Repository\BookingRepositoryInterface::class, \AmeliaStay\Domain\Booking\Service\ConfirmationTokenLifetime::class, \AmeliaStay\Application\Booking\Service\PropertyDayCounter::class, \AmeliaStay\Application\Payment\Port\PendingPaymentCheckInterface::class, \AmeliaStay\Domain\Booking\Repository\BookingLockRepositoryInterface::class, \AmeliaStay\Domain\Availability\Port\ClockProviderInterface::class, \AmeliaStay\Application\Booking\Service\BookingConfirmationAssembler::class, \AmeliaStay\Domain\Extras\Repository\BookingExtraRepositoryInterface::class));
        $container->addShared(\AmeliaStay\Application\Payment\Port\PendingPaymentCheckInterface::class, static fn(): \AmeliaStay\Application\Payment\Port\PendingPaymentCheckInterface => new \AmeliaStay\Application\Payment\Service\CompositePendingPaymentCheck($container->get(\AmeliaStay\Domain\Payment\Repository\PaymentRepositoryInterface::class), $container->get(\AmeliaStay\Application\Payment\Service\PaymentGatewayRegistry::class), $container->get(\AmeliaStayVendor\Psr\Log\LoggerInterface::class)));
    }
}
