<?php

/**
 * Lazy property and checkout contributions.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Payment\DTO;

defined( 'ABSPATH' ) || exit;

use Closure;
/** Callbacks are invoked only for the corresponding property or checkout. */
final class PaymentGatewayCheckout
{
    /**
     * Property columns the callbacks below read; only these are selected for the gateway.
     *
     * @var list<string>
     */
    public array $property_columns = array();
    /**
     * Options of a new booking, or null when the property cannot take this gateway's payments.
     *
     * @var Closure(array<string,mixed>):?object|null
     */
    public ?Closure $options = null;
    /**
     * Public configuration.
     *
     * @var Closure|null
     */
    public ?Closure $public_config = null;
    /**
     * Encrypted credentials.
     *
     * @var Closure(array<string,mixed>):string|null
     */
    public ?Closure $credentials = null;
    /**
     * Starts payment using the existing gateway flow.
     *
     * @var Closure|null
     */
    public ?Closure $initiate = null;
    /**
     * Whether credentials apply only to refunds for this gateway.
     *
     * @var bool
     */
    public bool $refund_credentials_only = \false;
    /**
     * Existing gateway exclusions from automatic settlement.
     *
     * @var Closure(array<string,string>,array<object>,\Psr\Log\LoggerInterface):array<int>|null
     */
    public ?Closure $excluded_refunds = null;
}
