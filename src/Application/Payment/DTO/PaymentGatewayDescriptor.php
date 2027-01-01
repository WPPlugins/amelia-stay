<?php

/**
 * Lazy contributions of one registered online payment gateway.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Payment\DTO;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Payment\Port\PendingPaymentCheckInterface;
use AmeliaStay\Domain\Payment\Entity\Payment;
use AmeliaStay\Domain\Payment\Port\PaymentGatewayInterface;
use AmeliaStay\Domain\Payment\ValueObject\GatewayAmountPolicy;
use AmeliaStay\Domain\Payment\ValueObject\GatewayPaymentProgress;
use Closure;
/** Identity is available without constructing an adapter or any gateway services. */
final class PaymentGatewayDescriptor
{
    /**
     * @var PaymentGatewayInterface|Closure():PaymentGatewayInterface
     */
    private $adapter;
    /**
     * @var string
     */
    public string $display_name;
    /**
     * @var string|null
     */
    private ?string $gateway_id = null;
    /**
     * Lazy pending check.
     *
     * @var Closure():PendingPaymentCheckInterface|null
     */
    public ?Closure $pending_check_factory = null;
    /**
     * Lazy refund status reader. Null means this gateway does not poll pending refunds.
     *
     * @var Closure():PaymentGatewayInterface|null
     */
    public ?Closure $refund_reconciler_factory = null;
    /**
     * Stale payment handler.
     *
     * @var Closure(Payment):bool|null
     */
    public ?Closure $cleanup_handler = null;
    /**
     * After-batch cleanup.
     *
     * @var Closure():void|null
     */
    public ?Closure $cleanup_after_handler = null;
    /**
     * Currency amount policy.
     *
     * @var Closure(string):GatewayAmountPolicy|null
     */
    public ?Closure $amount_policy_factory = null;
    /**
     * Whether refunds use the transaction rather than capture identity.
     *
     * @var bool
     */
    public bool $refund_by_transaction_id = \false;
    /**
     * Whether an unfinished payment may still be collected without the guest. Null means it may not.
     *
     * @var Closure(Payment,?GatewayPaymentProgress):bool|null
     */
    public ?Closure $processing_rule = null;
    /**
     * Checkout contributions.
     *
     * @var PaymentGatewayCheckout
     */
    public \AmeliaStay\Application\Payment\DTO\PaymentGatewayCheckout $checkout;
    /**
     * Infrastructure-neutral presentation and adapter service metadata.
     *
     * @var PaymentGatewayMetadata
     */
    public \AmeliaStay\Application\Payment\DTO\PaymentGatewayMetadata $metadata;
    /**
     * Constructor.
     *
     * @param PaymentGatewayInterface|Closure():PaymentGatewayInterface $adapter Lazy adapter or an existing adapter.
     * @param string                                                    $display_name Gateway display name.
     * @param string|null                                               $gateway_id Persisted identity, required for a lazy adapter.
     * @throws \InvalidArgumentException When a lazy adapter has no identity.
     */
    public function __construct($adapter, string $display_name, ?string $gateway_id = null)
    {
        $this->adapter = $adapter;
        $this->display_name = $display_name;
        $this->gateway_id = $gateway_id;
        if (null === $gateway_id && $adapter instanceof Closure) {
            throw new \InvalidArgumentException('A lazy gateway requires an explicit ID.');
        }
        $this->checkout = new \AmeliaStay\Application\Payment\DTO\PaymentGatewayCheckout();
        $this->metadata = new \AmeliaStay\Application\Payment\DTO\PaymentGatewayMetadata();
    }
    /** Stable gateway ID shared with stored payments. */
    public function id(): string
    {
        return $this->gateway_id ?? $this->adapter()->get_gateway_name();
    }
    /** Resolve the adapter on first use only. */
    public function adapter(): PaymentGatewayInterface
    {
        if ($this->adapter instanceof Closure) {
            $this->adapter = ($this->adapter)();
        }
        return $this->adapter;
    }
    /**
     * Whether an unfinished payment is still being processed, so the guest only has to wait.
     *
     * @param Payment                     $payment  Newest online payment of a pending booking.
     * @param GatewayPaymentProgress|null $progress Answer of the pending check, when there is one.
     */
    public function is_processing(Payment $payment, ?GatewayPaymentProgress $progress): bool
    {
        return null !== $this->processing_rule && ($this->processing_rule)($payment, $progress);
    }
    /** Resolve only the requested pending check. */
    public function pending_check(): ?PendingPaymentCheckInterface
    {
        return null === $this->pending_check_factory ? null : ($this->pending_check_factory)();
    }
    /** Resolve only this gateway's refund status reader. */
    public function refund_reconciler(): ?PaymentGatewayInterface
    {
        return null === $this->refund_reconciler_factory ? null : ($this->refund_reconciler_factory)();
    }
    /**
     * Handle a stale payment; true allows the existing common expiration path.
     *
     * @param Payment $payment Stored payment.
     */
    public function cleanup(Payment $payment): bool
    {
        return null === $this->cleanup_handler || ($this->cleanup_handler)($payment);
    }
    /** Run the existing after-batch work, when present. */
    public function cleanup_after(): void
    {
        if (null !== $this->cleanup_after_handler) {
            ($this->cleanup_after_handler)();
        }
    }
    /**
     * Amount units and minimum for a currency.
     *
     * @param string $currency Currency code.
     */
    public function amount_policy(string $currency): GatewayAmountPolicy
    {
        return null === $this->amount_policy_factory ? new GatewayAmountPolicy() : ($this->amount_policy_factory)($currency);
    }
}
