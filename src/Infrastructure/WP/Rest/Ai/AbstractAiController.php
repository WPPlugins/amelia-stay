<?php

/**
 * Shared helpers for the AI setup REST controllers.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Rest\Ai;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\AiSetup\ValueObject\AiPlatformResponse;
use AmeliaStay\Infrastructure\WP\Rest\AbstractController;
use stdClass;
use WP_REST_Request;
use WP_REST_Response;
/**
 * Maps platform responses to the plugin's `{success, data, errors}` envelope and reads the raw
 * request pieces the AI setup forwards (JSON body as objects, idempotency key). The manual setup
 * endpoint (/admin/setup) shares the envelope mapping.
 */
abstract class AbstractAiController extends AbstractController
{
    /** REST resource base: the AI routes live under /admin/ai or /public/ai. */
    protected const REST_BASE = 'ai';
    /** Logger channel. */
    protected const LOG_CHANNEL = 'ai';
    /** Session id route segment (the service validates the exact pattern). */
    protected const SESSION_ROUTE = 'sessions/(?P<id>sess_[A-Za-z0-9_-]+)';
    /**
     * Platform success → its body as data; platform error → the error envelope with the platform's
     * code, message and details under a status that is an error ({@see self::error_status()}).
     *
     * @param AiPlatformResponse $response Platform or plugin-side response.
     */
    protected function platform_response(AiPlatformResponse $response): WP_REST_Response
    {
        if ($response->is_success()) {
            return $this->success($response->body(), $response->status());
        }
        return $this->error((string) $response->error_code(), $response->error_message(), self::error_status($response->status()), array(), $response->error_details());
    }
    /**
     * HTTP status of the error envelope: a transport failure (status 0) is a 503; an error under a
     * success or redirect status (a 301 without Location, an HTML 200 that was not JSON) is a 502,
     * never passed through as if the request had worked; every other status is the platform's.
     *
     * @param int $status Status of the error response.
     */
    protected static function error_status(int $status): int
    {
        if (0 === $status) {
            return 503;
        }
        return $status < 400 ? 502 : $status;
    }
    /**
     * The JSON body decoded as objects, so `{}` and `[]` reach the platform unchanged; null when the
     * body is empty, invalid or not a JSON object.
     *
     * @param WP_REST_Request $request Request.
     */
    protected static function json_object(WP_REST_Request $request): ?stdClass
    {
        $raw = trim((string) $request->get_body());
        if ('' === $raw) {
            return null;
        }
        $decoded = json_decode($raw, \false);
        return $decoded instanceof stdClass ? $decoded : null;
    }
    /**
     * The `Idempotency-Key` header, else `idempotency_key` from the body; the service validates it.
     *
     * @param WP_REST_Request $request Request.
     * @param stdClass|null   $payload Decoded body.
     */
    protected static function idempotency_key(WP_REST_Request $request, ?stdClass $payload): ?string
    {
        $header = (string) $request->get_header('Idempotency-Key');
        if ('' !== $header) {
            return $header;
        }
        $body_key = null !== $payload && property_exists($payload, 'idempotency_key') ? $payload->idempotency_key : null;
        return \is_string($body_key) ? $body_key : null;
    }
}
