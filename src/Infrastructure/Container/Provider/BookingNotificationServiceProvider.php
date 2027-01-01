<?php

/**
 * Registers booking notification services.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Container\Provider;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Booking\Listener\BookingNotificationListener;
use AmeliaStay\Application\Booking\Port\BookingNotificationServiceInterface;
use AmeliaStay\Application\Booking\Port\ScheduledGuestEmailsInterface;
use AmeliaStay\Application\Booking\Service\BookingMergeFieldsBuilder;
use AmeliaStay\Application\Booking\Service\BookingPolicyText;
use AmeliaStay\Application\Payment\Service\PaymentGatewayRegistry;
use AmeliaStay\Domain\Availability\Port\ClockProviderInterface;
use AmeliaStay\Domain\Booking\Repository\BookingRepositoryInterface;
use AmeliaStay\Domain\Guest\Repository\GuestRepositoryInterface;
use AmeliaStay\Domain\Property\Repository\PropertyRepositoryInterface;
use AmeliaStay\Domain\AccommodationType\Repository\AccommodationTypeRepositoryInterface;
use AmeliaStay\Infrastructure\Email\EmailBookingNotificationService;
use AmeliaStay\Infrastructure\Email\EmailService;
use AmeliaStay\Infrastructure\Email\Port\EmailQueueRepositoryInterface;
use AmeliaStay\Infrastructure\WP\Options\PluginSettingsPriceFormatProvider;
use AmeliaStayVendor\League\Container\Container;
use AmeliaStayVendor\Psr\Log\LoggerInterface;
/**
 * Wires BookingMergeFieldsBuilder, the notification port, and BookingNotificationListener.
 */
final class BookingNotificationServiceProvider extends \AmeliaStay\Infrastructure\Container\Provider\ListedServiceProvider
{
    /**
     * Services provided by this provider.
     *
     * @var array<int, string>
     */
    protected $provides = array(BookingMergeFieldsBuilder::class, \AmeliaStay\Infrastructure\Email\LatePaymentStaffEmail::class, BookingPolicyText::class, \AmeliaStay\Application\Booking\Service\FrozenBookingPolicySummary::class, BookingNotificationListener::class, BookingNotificationServiceInterface::class);
    /**
     * {@inheritDoc}
     */
    public function register(): void
    {
        $container = $this->resolve_container();
        $container->addShared(\AmeliaStay\Infrastructure\Email\LatePaymentStaffEmail::class)->addArgument(\AmeliaStay\Infrastructure\Email\EmailRenderer::class);
        $container->addShared(BookingPolicyText::class)->addArgument(\AmeliaStay\Application\Booking\Service\FrozenBookingPolicySummary::class);
        $container->addShared(BookingMergeFieldsBuilder::class)->addArgument(PropertyRepositoryInterface::class)->addArgument(AccommodationTypeRepositoryInterface::class)->addArgument(PluginSettingsPriceFormatProvider::class)->addArgument(\AmeliaStay\Application\Payment\Service\BankTransferInstructionsService::class)->addArgument(\AmeliaStay\Application\Booking\Service\CalendarBookingPaymentSummaryService::class)->addArgument(BookingPolicyText::class)->addArgument(PaymentGatewayRegistry::class)->addArgument(\AmeliaStay\Domain\Extras\Repository\BookingExtraRepositoryInterface::class);
        $container->addShared(\AmeliaStay\Application\Booking\Service\FrozenBookingPolicySummary::class)->addArgument(\AmeliaStay\Domain\Finance\Port\CancellationPolicySnapshotSerializerInterface::class)->addArgument(\AmeliaStay\Application\Finance\Service\BookingPolicySummaryService::class)->addArgument(new \AmeliaStay\Application\Booking\Service\BookingPolicySummaryBuilder(new \AmeliaStay\Infrastructure\WP\Translations\Guest\BookingPolicySummaryText()))->addArgument(PluginSettingsPriceFormatProvider::class);
        // Scheduled guest emails come only from a module bound to the port; core binds none.
        $container->addShared(BookingNotificationServiceInterface::class, static fn(): EmailBookingNotificationService => new EmailBookingNotificationService($container->get(EmailService::class), $container->get(EmailQueueRepositoryInterface::class), $container->get(LoggerInterface::class), $container->has(ScheduledGuestEmailsInterface::class) ? $container->get(ScheduledGuestEmailsInterface::class) : null, $container->get(ClockProviderInterface::class), $container->get(\AmeliaStay\Infrastructure\Email\LatePaymentStaffEmail::class)));
        $container->addShared(BookingNotificationListener::class)->addArgument(BookingNotificationServiceInterface::class)->addArgument(BookingMergeFieldsBuilder::class)->addArgument(GuestRepositoryInterface::class)->addArgument(LoggerInterface::class)->addArgument(BookingRepositoryInterface::class);
    }
    /**
     * Resolve the League container instance from the service provider.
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
