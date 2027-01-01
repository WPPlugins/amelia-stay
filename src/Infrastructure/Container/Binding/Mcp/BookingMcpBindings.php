<?php

/**
 * Booking lifecycle MCP ability bindings.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Container\Binding\Mcp;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Booking\Service\AdminBookingCreationService;
use AmeliaStay\Application\Booking\Service\BookingAssignmentService;
use AmeliaStay\Application\Booking\Service\BookingCancellationService;
use AmeliaStay\Infrastructure\WP\Rest\Booking\Preview\PricePreviewBuilder;
use AmeliaStay\Application\Booking\Service\BookingNoShowService;
use AmeliaStay\Application\Booking\Service\BookingSettlementPreviewService;
use AmeliaStay\Application\Booking\Service\BookingStatusTransitionService;
use AmeliaStay\Application\Booking\Service\CalendarBookingDetailsService;
use AmeliaStay\Application\Mcp\Service\DefaultPropertyResolver;
use AmeliaStay\Domain\Availability\Port\ClockProviderInterface;
use AmeliaStay\Domain\Availability\Service\AvailabilityEngineInterface;
use AmeliaStay\Domain\Booking\Repository\BookingRepositoryInterface;
use AmeliaStay\Domain\Guest\Repository\GuestRepositoryInterface;
use AmeliaStay\Infrastructure\Persistence\Booking\BookingListReader;
use AmeliaStay\Infrastructure\WP\Abilities\Booking\AssignBookingRoomAbility;
use AmeliaStay\Infrastructure\WP\Abilities\Booking\CancelBookingAbility;
use AmeliaStay\Infrastructure\WP\Abilities\Booking\CheckInBookingAbility;
use AmeliaStay\Infrastructure\WP\Abilities\Booking\CheckOutBookingAbility;
use AmeliaStay\Infrastructure\WP\Abilities\Booking\CreateBookingAbility;
use AmeliaStay\Infrastructure\WP\Abilities\Booking\GetBookingAbility;
use AmeliaStay\Infrastructure\WP\Abilities\Booking\ListBookingsAbility;
use AmeliaStay\Infrastructure\WP\Abilities\Booking\MarkBookingNoShowAbility;
use AmeliaStay\Infrastructure\WP\Abilities\Booking\PreviewBookingQuoteAbility;
use AmeliaStay\Infrastructure\WP\Abilities\Booking\PreviewBookingSettlementAbility;
use AmeliaStay\Infrastructure\WP\Abilities\Contract\AbilityDefinitionInterface;
use AmeliaStayVendor\League\Container\Container;
use AmeliaStayVendor\Psr\Log\LoggerInterface;
/**
 * Instantiates the 10 Booking & Front-Desk abilities.
 */
final class BookingMcpBindings
{
    /**
     * Build booking ability definitions.
     *
     * @param Container            $container League container.
     * @param LoggerInterface|null $logger    Optional logger.
     *
     * @return array<int, AbilityDefinitionInterface>
     */
    public static function definitions(Container $container, ?LoggerInterface $logger): array
    {
        $resolver = $container->get(DefaultPropertyResolver::class);
        $bookings = $container->get(BookingRepositoryInterface::class);
        $details = $container->get(CalendarBookingDetailsService::class);
        $transitions = $container->get(BookingStatusTransitionService::class);
        $creation = $container->get(AdminBookingCreationService::class);
        return array(new ListBookingsAbility($resolver, $container->get(BookingListReader::class), $container->get(ClockProviderInterface::class), $logger), new GetBookingAbility($bookings, $details, $logger), new PreviewBookingQuoteAbility($resolver, $container->get(AvailabilityEngineInterface::class), $container->get(PricePreviewBuilder::class), $creation, $logger), new CreateBookingAbility($resolver, $creation, $container->get(GuestRepositoryInterface::class), $details, $logger), new PreviewBookingSettlementAbility($bookings, $container->get(BookingSettlementPreviewService::class), $logger), new CancelBookingAbility($bookings, $container->get(BookingCancellationService::class), $logger), new MarkBookingNoShowAbility($bookings, $container->get(BookingNoShowService::class), $logger), new CheckInBookingAbility($bookings, $transitions, $logger), new CheckOutBookingAbility($bookings, $transitions, $logger), new AssignBookingRoomAbility($bookings, $container->get(BookingAssignmentService::class), $logger));
    }
}
