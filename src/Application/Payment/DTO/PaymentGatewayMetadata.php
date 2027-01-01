<?php

/**
 * Presentation order and service identifiers for a gateway.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Payment\DTO;

defined( 'ABSPATH' ) || exit;

/** Service identifiers remain opaque to Application; Infrastructure resolves them lazily. */
final class PaymentGatewayMetadata
{
    /**
     * Rendered payment card priority.
     *
     * @var int
     */
    public int $card_order = 99;
    /**
     * Whether the payment card shows the credit card icon.
     *
     * @var bool
     */
    public bool $card_icon = \true;
    /**
     * REST validation method priority.
     *
     * @var int
     */
    public int $request_order = 99;
    /**
     * Settings contributor service.
     *
     * @var class-string|null
     */
    public ?string $settings_service = null;
    /**
     * Settings input field names.
     *
     * @var list<string>
     */
    public array $settings_fields = array();
    /**
     * Existing Connect routing.
     *
     * @var array{call:string,provider:string,flow:class-string}|null
     */
    public ?array $connect = null;
    /**
     * Call on which the middleware forwards the provider's events, and the service that receives them.
     *
     * @var array{call:string,receiver:class-string}|null
     */
    public ?array $forwarded_webhook = null;
    /**
     * Transaction dashboard link.
     *
     * @var \Closure(array<string,mixed>,int,object):?string|null
     */
    public ?\Closure $transaction_url = null;
    /**
     * Whether repository lookup uses only the transaction ID.
     *
     * @var bool
     */
    public bool $lookup_transaction_only = \false;
}
