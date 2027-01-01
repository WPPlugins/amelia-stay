<?php

/**
 * Setup pages REST container registrations.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Container\Binding\Rest;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Setup\Service\BookingPageService;
use AmeliaStay\Domain\Property\Repository\PropertyRepositoryInterface;
use AmeliaStay\Domain\Setup\Port\BookingPageRepositoryInterface;
use AmeliaStay\Infrastructure\WP\Rest\Setup\BookingPageController;
use AmeliaStay\Infrastructure\WP\Setup\WpBookingPageRepository;
use AmeliaStayVendor\League\Container\Container;
/**
 * Registers the booking page the setup creates: its repository, service and endpoint.
 */
final class SetupPagesRestBindings
{
    /**
     * Register setup page dependencies.
     *
     * @param Container $container League container.
     */
    public static function register(Container $container): void
    {
        $container->addShared(BookingPageRepositoryInterface::class, WpBookingPageRepository::class);
        $container->addShared(BookingPageService::class)->addArgument(BookingPageRepositoryInterface::class);
        $container->add(BookingPageController::class)->addArgument(BookingPageService::class)->addArgument(PropertyRepositoryInterface::class);
    }
}
