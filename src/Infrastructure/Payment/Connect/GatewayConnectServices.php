<?php

/**
 * Lazy connection administration from registered gateway metadata.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Payment\Connect;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Payment\Service\PaymentGatewayRegistry;
use AmeliaStayVendor\Psr\Container\ContainerInterface;
/** Resolves only the connection flow or webhook receiver the current request asks for. */
final class GatewayConnectServices
{
    /**
     * @var PaymentGatewayRegistry
     */
    private PaymentGatewayRegistry $registry;
    /**
     * @var ContainerInterface
     */
    private ContainerInterface $container;
    /**
     * Constructor.
     *
     * @param PaymentGatewayRegistry $registry  Registered gateways.
     * @param ContainerInterface     $container Current blog container.
     */
    public function __construct(PaymentGatewayRegistry $registry, ContainerInterface $container)
    {
        $this->registry = $registry;
        $this->container = $container;
    }
    /**
     * Accept a previous-minor explicit collaborator or the current lazy resolver.
     *
     * @param ConnectAdministration|self|null $source  Explicit connection or registry resolver.
     * @param string                          $gateway Persisted gateway ID.
     */
    public static function resolve($source, string $gateway): ?\AmeliaStay\Infrastructure\Payment\Connect\ConnectAdministration
    {
        return $source instanceof self ? $source->for_gateway($gateway) : $source;
    }
    /**
     * Connection administration for one registered gateway, when contributed.
     *
     * @param string $gateway Persisted gateway ID.
     */
    public function for_gateway(string $gateway): ?\AmeliaStay\Infrastructure\Payment\Connect\ConnectAdministration
    {
        $service = (($nullsafeVariable1 = $this->registry->get($gateway)) ? $nullsafeVariable1->metadata->connect : null)['flow'] ?? null;
        if (null === $service) {
            return null;
        }
        $flow = $this->container->get($service);
        return $flow instanceof \AmeliaStay\Infrastructure\Payment\Connect\ConnectAdministration ? $flow : null;
    }
    /**
     * Receiver of the events the middleware forwards on a call, when a registered gateway contributes one.
     *
     * @param string $call Middleware call.
     */
    public function webhook_receiver(string $call): ?\AmeliaStay\Infrastructure\Payment\Connect\ForwardedWebhookReceiver
    {
        foreach ($this->registry->all() as $descriptor) {
            $webhook = $descriptor->metadata->forwarded_webhook;
            if (null === $webhook || $webhook['call'] !== $call) {
                continue;
            }
            $receiver = $this->container->get($webhook['receiver']);
            return $receiver instanceof \AmeliaStay\Infrastructure\Payment\Connect\ForwardedWebhookReceiver ? $receiver : null;
        }
        return null;
    }
}
