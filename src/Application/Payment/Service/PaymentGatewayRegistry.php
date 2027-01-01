<?php

/**
 * Registered gateway descriptors.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Payment\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Payment\DTO\PaymentGatewayDescriptor;
/** Ordered gateway contributions; an explicitly empty registry is supported. */
final class PaymentGatewayRegistry
{
    /**
     * Persisted core names remain available after an integration is removed.
     *
     * @var array<string,string>
     */
    private const HISTORICAL_NAMES = array('stripe' => 'Stripe', 'paypal' => 'PayPal', 'square' => 'Square', 'woocommerce' => 'WooCommerce');
    /**
     * Descriptors in registration order, keyed by their persisted gateway ID.
     *
     * @var array<string,PaymentGatewayDescriptor>
     */
    private array $descriptors = array();
    /**
     * Constructor.
     *
     * @param PaymentGatewayDescriptor[] $descriptors Initial descriptors.
     */
    public function __construct(array $descriptors = array())
    {
        foreach ($descriptors as $descriptor) {
            $this->register($descriptor);
        }
    }
    /**
     * Register a gateway without replacing an earlier descriptor for the same ID.
     *
     * @param PaymentGatewayDescriptor $descriptor Gateway identity and adapter.
     * @throws \InvalidArgumentException When a gateway ID is empty or already registered.
     */
    public function register(PaymentGatewayDescriptor $descriptor): void
    {
        $gateway_id = $descriptor->id();
        if ('' === $gateway_id || isset($this->descriptors[$gateway_id])) {
            throw new \InvalidArgumentException('Gateway ID must be non-empty and unique.');
        }
        $this->descriptors[$gateway_id] = $descriptor;
    }
    /**
     * Resolve a registered gateway without assuming a default gateway.
     *
     * @param string $gateway_id Persisted gateway ID.
     */
    public function get(string $gateway_id): ?PaymentGatewayDescriptor
    {
        return $this->descriptors[$gateway_id] ?? null;
    }
    /**
     * Return descriptors in registration order.
     *
     * @return list<PaymentGatewayDescriptor>
     */
    public function all(): array
    {
        return \array_values($this->descriptors);
    }
    /** Registered persisted IDs in registration order.
     *
     * @return list<string>
     */
    public function ids(): array
    {
        return \array_keys($this->descriptors);
    }
    /**
     * Property columns the registered gateways read.
     *
     * @return list<string>
     */
    public function property_columns(): array
    {
        $columns = array();
        foreach ($this->descriptors as $descriptor) {
            $columns = \array_merge($columns, $descriptor->checkout->property_columns);
        }
        return \array_values(\array_unique($columns));
    }
    /**
     * Whether a gateway is registered.
     *
     * @param string $gateway_id Persisted identity.
     */
    public function has(string $gateway_id): bool
    {
        return isset($this->descriptors[$gateway_id]);
    }
    /**
     * Historical gateway names remain readable without an active integration.
     * Descriptors add names; the four persisted core names outlive their modules.
     *
     * @param string $gateway_id Persisted identity.
     */
    public function display_name(string $gateway_id): string
    {
        return $this->get($gateway_id)->display_name ?? self::HISTORICAL_NAMES[$gateway_id] ?? \ucfirst($gateway_id);
    }
    /**
     * Whether core or a registered contributor supplies the gateway identity.
     *
     * @param string $gateway_id Stored identity.
     */
    public function has_display_name(string $gateway_id): bool
    {
        return isset(self::HISTORICAL_NAMES[$gateway_id]) || $this->has($gateway_id);
    }
    /**
     * Currency rules; unknown gateways retain plugin hundredths.
     *
     * @param string $gateway_id Persisted identity.
     * @param string $currency Currency code.
     */
    public function amount_policy(string $gateway_id, string $currency): \AmeliaStay\Domain\Payment\ValueObject\GatewayAmountPolicy
    {
        return (($nullsafeVariable1 = $this->get($gateway_id)) ? $nullsafeVariable1->amount_policy($currency) : null) ?? new \AmeliaStay\Domain\Payment\ValueObject\GatewayAmountPolicy();
    }
}
