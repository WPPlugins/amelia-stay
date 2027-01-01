<?php

/**
 * Bindings for the payment hold and the inventory gate of payment captures.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Container\Binding\Rest;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Booking\Service\BookingPaymentHold;
use AmeliaStay\Application\Booking\Service\CheckoutSessionHold;
use AmeliaStay\Application\Payment\Service\CaptureInventoryGate;
use AmeliaStay\Domain\AccommodationType\Repository\AccommodationTypeRepositoryInterface;
use AmeliaStay\Domain\Availability\Port\ClockProviderInterface;
use AmeliaStay\Domain\Availability\Repository\AvailabilityRepositoryInterface;
use AmeliaStay\Domain\Availability\Service\AccommodationTypeBufferLookup;
use AmeliaStay\Domain\Availability\Service\StayUnitAvailability;
use AmeliaStay\Domain\Availability\Service\StayUnitAvailabilityInterface;
use AmeliaStay\Domain\Booking\Repository\BookingLockRepositoryInterface;
use AmeliaStay\Domain\Booking\Repository\BookingRepositoryInterface;
use AmeliaStay\Domain\Booking\ValueObject\PaymentHoldWindow;
use AmeliaStay\Domain\Payment\Repository\PaymentRepositoryInterface;
use AmeliaStay\Domain\Shared\Port\TransactionManagerInterface;
use AmeliaStayVendor\League\Container\Container;
use AmeliaStay\Domain\Booking\Repository\ConfirmKeyRepositoryInterface;
use AmeliaStay\Domain\Booking\Repository\BookingConfirmationTokenRepositoryInterface;
use AmeliaStay\Infrastructure\Persistence\Booking\WpdbConfirmKeyRepository;
/**
 * Registers what keeps a unit taken while a guest pays online and what decides a capture.
 */
final class PaymentHoldBindings
{
    /**
     * Filter for the length of a payment hold in minutes (kept between 1 and 120).
     */
    public const MINUTES_FILTER = 'ameliastay_payment_hold_minutes';
    /**
     * Register the two holds of a checkout used when a booking is created.
     *
     * @param Container $container League container.
     */
    public static function register_hold(Container $container): void
    {
        $container->addShared(ConfirmKeyRepositoryInterface::class, WpdbConfirmKeyRepository::class);
        $container->addShared(BookingConfirmationTokenRepositoryInterface::class, \AmeliaStay\Infrastructure\Persistence\Booking\WpdbBookingConfirmationTokenRepository::class);
        $container->addShared(CheckoutSessionHold::class)->addArguments(array(BookingLockRepositoryInterface::class, StayUnitAvailabilityInterface::class, ConfirmKeyRepositoryInterface::class, BookingConfirmationTokenRepositoryInterface::class));
        $container->addShared(BookingPaymentHold::class, static function () use ($container): BookingPaymentHold {
            return new BookingPaymentHold($container->get(BookingLockRepositoryInterface::class), $container->get(ClockProviderInterface::class), static fn(): int => (int) \apply_filters(self::MINUTES_FILTER, PaymentHoldWindow::DEFAULT_MINUTES));
        });
    }
    /**
     * Register the inventory gate of payment captures.
     *
     * @param Container $container League container.
     */
    public static function register_capture_gate(Container $container): void
    {
        $container->addShared(StayUnitAvailabilityInterface::class, static function () use ($container): StayUnitAvailabilityInterface {
            return new StayUnitAvailability($container->get(AvailabilityRepositoryInterface::class), $container->get(ClockProviderInterface::class), new AccommodationTypeBufferLookup($container->get(AccommodationTypeRepositoryInterface::class)));
        });
        $container->addShared(CaptureInventoryGate::class)->addArguments(array(StayUnitAvailabilityInterface::class, BookingLockRepositoryInterface::class, ClockProviderInterface::class));
    }
}
