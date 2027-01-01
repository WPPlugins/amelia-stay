<?php

/**
 * Lazy default implementations of the ports.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Container\Provider;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Extras\Port\StayExtrasInterface;
use AmeliaStay\Application\Extras\Service\StoredStayExtras;
use AmeliaStay\Application\Booking\Port\CouponQuoteInterface;
use AmeliaStay\Application\Property\Port\PropertySettingsFieldsInterface;
use AmeliaStay\Application\Property\Service\NoPropertySettingsFields;
use AmeliaStay\Application\Payment\Service\PaymentGatewayRegistry;
use AmeliaStay\Application\Pricing\Port\StayDiscountFieldsInterface;
use AmeliaStay\Application\Pricing\Port\StayDiscountInterface;
use AmeliaStay\Application\Pricing\Service\StoredStayDiscount;
use AmeliaStay\Application\Pricing\Service\NoStayDiscountFields;
use AmeliaStay\Application\RatePlan\Service\NoPricingChangeRecorder;
use AmeliaStay\Domain\Availability\Port\ExternalBlockReaderInterface;
use AmeliaStay\Domain\Availability\Port\ExternalCalendarConnectionsInterface;
use AmeliaStay\Domain\Extras\Repository\BookingExtraRepositoryInterface;
use AmeliaStay\Domain\RatePlan\Port\PricingChangeRecorderInterface;
use AmeliaStay\Infrastructure\Booking\NoCouponQuote;
use AmeliaStay\Infrastructure\Persistence\Availability\StoredBlockReader;
use AmeliaStay\Infrastructure\Persistence\Availability\StoredExternalCalendarConnections;
use AmeliaStayVendor\League\Container\Container;
/** What core does at each extension point when no module replaces it. */
final class CoreModulePortsServiceProvider extends \AmeliaStay\Infrastructure\Container\Provider\ListedServiceProvider
{
    /**
     * Extension points a module may bind before core.
     *
     * @var list<string>
     */
    protected $provides = array(PaymentGatewayRegistry::class, StayExtrasInterface::class, CouponQuoteInterface::class, StayDiscountInterface::class, StayDiscountFieldsInterface::class, PropertySettingsFieldsInterface::class, ExternalBlockReaderInterface::class, ExternalCalendarConnectionsInterface::class, PricingChangeRecorderInterface::class);
    /**
     * Register the core defaults lazily.
     *
     * @throws \RuntimeException When the container is not the League implementation.
     */
    public function register(): void
    {
        $container = $this->getContainer();
        if (!$container instanceof Container) {
            throw new \RuntimeException('Expected League container instance.');
        }
        $container->addShared(PaymentGatewayRegistry::class, static fn(): PaymentGatewayRegistry => \AmeliaStay\Infrastructure\Payment\CorePaymentGateways::create($container));
        $container->addShared(StayExtrasInterface::class, StoredStayExtras::class)->addArgument(BookingExtraRepositoryInterface::class);
        $container->addShared(CouponQuoteInterface::class, static fn(): CouponQuoteInterface => new NoCouponQuote());
        $container->addShared(StayDiscountInterface::class, static fn(): StayDiscountInterface => new StoredStayDiscount());
        $container->addShared(StayDiscountFieldsInterface::class, static fn(): StayDiscountFieldsInterface => new NoStayDiscountFields());
        $container->addShared(PropertySettingsFieldsInterface::class, static fn(): PropertySettingsFieldsInterface => new NoPropertySettingsFields());
        $container->addShared(ExternalBlockReaderInterface::class, static fn(): ExternalBlockReaderInterface => new StoredBlockReader($GLOBALS['wpdb']));
        $container->addShared(ExternalCalendarConnectionsInterface::class, static fn(): ExternalCalendarConnectionsInterface => new StoredExternalCalendarConnections($GLOBALS['wpdb']));
        $container->addShared(PricingChangeRecorderInterface::class, NoPricingChangeRecorder::class);
    }
}
