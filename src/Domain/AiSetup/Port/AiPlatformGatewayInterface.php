<?php

/**
 * Melograno AI Platform gateway port.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\AiSetup\Port;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\AiSetup\ValueObject\AiCredential;
use AmeliaStay\Domain\AiSetup\ValueObject\AiPlatformResponse;
/**
 * Server-to-server calls to the Melograno AI Platform.
 */
interface AiPlatformGatewayInterface
{
    /**
     * Send one request to the platform.
     *
     * @param string                          $method          GET or POST.
     * @param string                          $path            Path under the platform base URL, e.g. /v1/sessions.
     * @param array<string,mixed>|object|null $body            JSON body; objects keep `{}` vs `[]` intact.
     * @param AiCredential|null               $credential      Sent as the bearer token when present.
     * @param string|null                     $idempotency_key Sent as the Idempotency-Key header when present.
     * @param int                             $timeout         Seconds.
     */
    public function request(string $method, string $path, $body = null, ?AiCredential $credential = null, ?string $idempotency_key = null, int $timeout = 15): AiPlatformResponse;
    /**
     * Base URL of the platform this site talks to (for eligibility checks, never for the browser).
     */
    public function base_url(): string;
}
