<?php

/**
 * A provider whose events the Amelia middleware forwards to this site.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Payment\Connect;

defined( 'ABSPATH' ) || exit;

/**
 * Receives one event the middleware forwarded to this site's admin-ajax action.
 *
 * A gateway names its receiver and the call it listens on in its metadata
 * (PaymentGatewayMetadata::$forwarded_webhook), so the action reaches a module's receiver
 * without knowing the module. A site without that gateway has no receiver for the call.
 */
interface ForwardedWebhookReceiver
{
    /**
     * Verify and process one forwarded event.
     *
     * @param string $body      Raw request body, exactly as signed.
     * @param string $timestamp X-Amelia-Timestamp header.
     * @param string $signature X-Amelia-Signature header.
     * @return int HTTP status to answer the middleware with.
     */
    public function receive(string $body, string $timestamp, string $signature): int;
}
