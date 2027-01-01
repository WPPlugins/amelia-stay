<?php

/**
 * Guest booking frontend services.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Container\Provider;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\Payment\PublicPaymentConfig;
use AmeliaStay\Application\Booking\Port\BookingPageUrlInterface;
use AmeliaStay\Infrastructure\WP\Block\Accommodation\AccommodationBlock;
use AmeliaStay\Infrastructure\WP\Block\Booking\BookingBlock;
use AmeliaStay\Infrastructure\WP\Block\Booking\BookingBlockAssets;
use AmeliaStay\Infrastructure\WP\Divi\Accommodation\AccommodationDiviModule;
use AmeliaStay\Infrastructure\WP\Divi\Booking\BookingDiviAssets;
use AmeliaStay\Infrastructure\WP\Divi\Booking\BookingDiviModule;
use AmeliaStay\Infrastructure\WP\Elementor\Accommodation\AccommodationElementorRenderer;
use AmeliaStay\Infrastructure\WP\Elementor\Booking\BookingElementorAssets;
use AmeliaStay\Infrastructure\WP\Elementor\Booking\BookingElementorRenderer;
use AmeliaStay\Infrastructure\WP\Frontend\BookingPage;
use AmeliaStay\Infrastructure\WP\Frontend\BookingReturnUrl;
use AmeliaStay\Infrastructure\WP\Frontend\BookingShortcode;
use AmeliaStay\Infrastructure\WP\Frontend\BookingFormState;
use AmeliaStay\Application\Catalog\Service\PublicCatalogService;
use AmeliaStay\Infrastructure\WP\Rest\Block\BookingBlockOptionsController;
use AmeliaStay\Infrastructure\WP\Rest\Catalog\PublicCatalogPayloadBuilder;
use AmeliaStay\Infrastructure\WP\Frontend\BookingFormTargetResolver;
use AmeliaStay\Infrastructure\WP\Frontend\BookingFormNotices;
use AmeliaStay\Domain\Property\Repository\PropertyRepositoryInterface;
use AmeliaStay\Domain\AccommodationType\Repository\AccommodationTypeRepositoryInterface;
use AmeliaStay\Domain\Availability\Service\PublicStayScope;
use AmeliaStay\Infrastructure\WP\Frontend\FrontendAssets;
use AmeliaStay\Infrastructure\WP\Frontend\PaymentSection;
use AmeliaStay\Infrastructure\WP\Frontend\ViewRenderer;
use AmeliaStayVendor\League\Container\Container;
/**
 * Registers the `[ameliastay_booking]` shortcode and its sections.
 *
 * PublicPaymentConfig is provided by PaymentServiceProvider.
 */
final class FrontendServiceProvider extends \AmeliaStay\Infrastructure\Container\Provider\ListedServiceProvider
{
    /**
     * Services provided by this provider.
     *
     * @var array<int, string>
     */
    protected $provides = array(AccommodationBlock::class, BookingBlock::class, BookingBlockAssets::class, BookingBlockOptionsController::class, AccommodationElementorRenderer::class, BookingElementorAssets::class, BookingElementorRenderer::class, AccommodationDiviModule::class, BookingDiviModule::class, BookingDiviAssets::class, BookingShortcode::class, BookingFormState::class, BookingPage::class, BookingReturnUrl::class, BookingPageUrlInterface::class, BookingFormTargetResolver::class, BookingFormNotices::class, FrontendAssets::class, PaymentSection::class, ViewRenderer::class);
    /**
     * Register frontend services.
     *
     * @throws \RuntimeException When container is not League implementation.
     */
    public function register(): void
    {
        $container = $this->getContainer();
        if (!$container instanceof Container) {
            throw new \RuntimeException('Expected League container instance.');
        }
        $container->addShared(BookingPage::class);
        $container->addShared(BookingReturnUrl::class)->addArguments(array(BookingPage::class, \AmeliaStayVendor\Psr\Log\LoggerInterface::class));
        $container->addShared(BookingPageUrlInterface::class, BookingPage::class);
        $container->addShared(FrontendAssets::class);
        $container->addShared(PaymentSection::class);
        $container->addShared(ViewRenderer::class);
        $container->addShared(BookingFormNotices::class);
        $container->addShared(BookingFormTargetResolver::class)->addArguments(array(PropertyRepositoryInterface::class, AccommodationTypeRepositoryInterface::class, PublicStayScope::class));
        $container->addShared(BookingFormState::class)->addArguments(array(PublicCatalogService::class, PublicCatalogPayloadBuilder::class));
        $container->addShared(BookingShortcode::class)->addArgument(PublicPaymentConfig::class)->addArgument(PaymentSection::class)->addArgument(FrontendAssets::class)->addArgument(ViewRenderer::class)->addArgument(BookingFormTargetResolver::class)->addArgument(BookingFormNotices::class)->addArgument(BookingFormState::class);
        $container->addShared(BookingBlockAssets::class)->addArgument(FrontendAssets::class);
        $container->addShared(BookingBlock::class)->addArgument(BookingShortcode::class);
        $container->addShared(AccommodationBlock::class)->addArgument(BookingShortcode::class);
        $container->addShared(BookingElementorAssets::class)->addArgument(FrontendAssets::class);
        $container->addShared(BookingElementorRenderer::class)->addArgument(BookingShortcode::class)->addArgument(PropertyRepositoryInterface::class)->addArgument(AccommodationTypeRepositoryInterface::class);
        $container->addShared(AccommodationElementorRenderer::class)->addArgument(BookingShortcode::class)->addArgument(PropertyRepositoryInterface::class)->addArgument(AccommodationTypeRepositoryInterface::class);
        $container->addShared(BookingDiviAssets::class)->addArgument(FrontendAssets::class);
        $container->addShared(BookingDiviModule::class)->addArgument(BookingShortcode::class);
        $container->addShared(AccommodationDiviModule::class)->addArgument(BookingShortcode::class);
        $container->add(BookingBlockOptionsController::class)->addArgument(PropertyRepositoryInterface::class)->addArgument(AccommodationTypeRepositoryInterface::class);
    }
}
