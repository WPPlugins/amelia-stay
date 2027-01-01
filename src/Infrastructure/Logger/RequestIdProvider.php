<?php

/**
 * Request ID provider for log correlation.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\Logger;

defined( 'ABSPATH' ) || exit;

/**
 * Resolves a request-scoped unique identifier.
 */
final class RequestIdProvider
{
    /**
     * Request ID cache for the current PHP request lifecycle.
     *
     * @var string|null
     */
    private static ?string $request_id = null;
    /**
     * Return a request-level unique ID.
     */
    public function get_request_id(): string
    {
        if (null !== self::$request_id) {
            return self::$request_id;
        }
        $header_value = isset($_SERVER['HTTP_X_REQUEST_ID']) ? \sanitize_text_field(\wp_unslash((string) $_SERVER['HTTP_X_REQUEST_ID'])) : '';
        if ('' !== $header_value && \strlen($header_value) <= 64 && 1 === \preg_match('/^[A-Za-z0-9.\-_]+$/', $header_value)) {
            self::$request_id = $header_value;
            return self::$request_id;
        }
        try {
            self::$request_id = \bin2hex(\random_bytes(16));
        } catch (\Throwable $exception) {
            unset($exception);
            self::$request_id = \uniqid('amst_', \true);
        }
        return self::$request_id;
    }
    /**
     * Reset cached request ID (for tests only).
     *
     * @internal For testing only.
     */
    public static function reset(): void
    {
        self::$request_id = null;
    }
}
