<?php

/**
 * A provider connected through the Amelia middleware.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Payment\Connect;

defined( 'ABSPATH' ) || exit;

/**
 * Finishes a connect flow when the middleware delivers to this site's admin-ajax action.
 */
interface ConnectFlow
{
    /**
     * Finish a flow from the middleware's signed POST.
     *
     * @param string $token     Delivered token JSON, exactly as signed.
     * @param string $handoff   Handoff ID.
     * @param string $signature Base64 signature.
     */
    public function complete(string $token, string $handoff, string $signature): \AmeliaStay\Infrastructure\Payment\Connect\ConnectOutcome;
    /**
     * End a flow the middleware reported as denied or failed. That redirect is unsigned,
     * so it only clears the handoff.
     *
     * @param string $handoff Handoff ID.
     * @param string $error   Error code sent by the middleware.
     */
    public function cancel(string $handoff, string $error): \AmeliaStay\Infrastructure\Payment\Connect\ConnectOutcome;
}
