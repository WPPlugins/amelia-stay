<?php

/**
 * Square gateway of the plugin.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Payment\Square;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Payment\DTO\PaymentGatewayDescriptor;
use AmeliaStay\Application\Payment\Service\BookingPaymentService;
use AmeliaStay\Domain\Payment\Entity\Payment;
use AmeliaStay\Domain\Payment\Repository\PaymentRepositoryInterface;
use AmeliaStay\Domain\Payment\Service\SquareAmountPolicy;
use AmeliaStay\Domain\Payment\ValueObject\PaymentStatus;
use AmeliaStay\Infrastructure\Payment\Square\Connect\SquareConnection;
use AmeliaStay\Infrastructure\Payment\Square\Connect\SquareConnectService;
use AmeliaStay\Infrastructure\Payment\Settings\SquareGatewaySettings;
use AmeliaStay\Infrastructure\Payment\GatewayPublicConfigContext;
use AmeliaStayVendor\Psr\Container\ContainerInterface;
use AmeliaStayVendor\Psr\Log\LoggerInterface;
/** Square needs no optional gateway class to register or resolve its contribution. */
final class SquarePaymentGateway
{
    /**
     * Square contributions.
     *
     * @param ContainerInterface $container Current blog container.
     */
    public static function descriptor(ContainerInterface $container): PaymentGatewayDescriptor
    {
        $descriptor = new PaymentGatewayDescriptor(static fn() => $container->get(\AmeliaStay\Infrastructure\Payment\Square\SquareAdapter::class), 'Square', 'square');
        $descriptor->refund_reconciler_factory = static fn() => $container->get(\AmeliaStay\Infrastructure\Payment\Square\SquareAdapter::class);
        $descriptor->checkout->initiate = static fn(\AmeliaStay\Application\Payment\DTO\BookingPaymentContext $context): \AmeliaStay\Domain\Payment\ValueObject\PaymentIntentResult => \AmeliaStay\Application\Booking\Service\SquarePaymentInitiator::initiate($context);
        $descriptor->metadata->card_order = 1;
        $descriptor->metadata->request_order = 2;
        $descriptor->amount_policy_factory = static fn(string $currency) => SquareAmountPolicy::for_currency($currency);
        $descriptor->checkout->property_columns = \AmeliaStay\Infrastructure\Payment\Square\SquarePaymentConfiguration::PROPERTY_COLUMNS;
        $descriptor->checkout->options = static fn(array $row) => \AmeliaStay\Infrastructure\Payment\Square\SquarePaymentConfiguration::options($row);
        $descriptor->checkout->credentials = static fn(array $row): string => SquareConnection::credentials_from_row($row);
        $descriptor->metadata->settings_service = SquareGatewaySettings::class;
        $descriptor->metadata->settings_fields = array('enabled', 'location_id');
        $descriptor->metadata->connect = array('call' => SquareConnectService::CALL, 'provider' => SquareConnectService::PROVIDER, 'flow' => SquareConnectService::class);
        $descriptor->processing_rule = static fn(Payment $payment): bool => PaymentStatus::Pending() === $payment->status;
        $descriptor->checkout->public_config = static fn(GatewayPublicConfigContext $context): array => \AmeliaStay\Infrastructure\Payment\Square\SquarePaymentConfiguration::public_config($context->options, $context->policy, $context->apple_pay instanceof \Closure ? ($context->apple_pay)() : $context->apple_pay);
        $descriptor->cleanup_handler = static fn(Payment $payment): bool => (new \AmeliaStay\Infrastructure\Payment\Square\SquarePaymentReconciler($container->get(\AmeliaStay\Infrastructure\Payment\Square\SquareAdapter::class), $container->get(PaymentRepositoryInterface::class), $container->get(BookingPaymentService::class), $container->get(LoggerInterface::class)))->can_expire($payment);
        return $descriptor;
    }
}
