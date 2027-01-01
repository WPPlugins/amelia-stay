<?php

/**
 * Melograno AI Platform client over the WordPress HTTP API.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\AiSetup;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\AiSetup\Port\AiPlatformGatewayInterface;
use AmeliaStay\Domain\AiSetup\ValueObject\AiCredential;
use AmeliaStay\Domain\AiSetup\ValueObject\AiPlatformResponse;
use AmeliaStay\Infrastructure\Logger\ChannelLoggerInterface;
use Throwable;
/**
 * Server-to-server calls to the Melograno AI Platform.
 *
 * Request headers and bodies are never logged: the headers carry the installation token and the
 * bodies carry what the admin typed. Only method, path, status, error code and request id are.
 */
final class WpAiPlatformClient implements AiPlatformGatewayInterface
{
    /**
     * @var ChannelLoggerInterface|null
     * @readonly
     */
    private ?ChannelLoggerInterface $logger = null;
    /** The production platform; override with AMELIA_STAY_AI_PLATFORM_URL or the filter. */
    public const DEFAULT_BASE_URL = 'https://ai.melograno.io';
    private const LOG_CHANNEL = 'ai';
    /**
     * Platform base URL without a trailing slash.
     *
     * @var string
     */
    private string $base_url;
    /**
     * Constructor.
     *
     * @param string                      $base_url Platform base URL.
     * @param ChannelLoggerInterface|null $logger   Logger.
     */
    public function __construct(string $base_url, ?ChannelLoggerInterface $logger = null)
    {
        $this->logger = $logger;
        $this->base_url = rtrim($base_url, '/');
    }
    /**
     * AMELIA_STAY_AI_PLATFORM_URL (wp-config.php or amelia-stay.php), then the
     * `ameliastay_ai_platform_url` filter. Anything that is not an http(s) URL falls back to the default.
     */
    public static function resolve_base_url(): string
    {
        $configured = \defined('AMELIA_STAY_AI_PLATFORM_URL') ? (string) \constant('AMELIA_STAY_AI_PLATFORM_URL') : '';
        $base_url = '' !== $configured ? $configured : self::DEFAULT_BASE_URL;
        /**
         * Filter the Melograno AI Platform base URL.
         *
         * @param string $base_url Base URL, e.g. https://ai.melograno.io.
         */
        $base_url = (string) \apply_filters('ameliastay_ai_platform_url', $base_url);
        return 1 === preg_match('#^https?://#i', $base_url) ? rtrim($base_url, '/') : self::DEFAULT_BASE_URL;
    }
    /**
     * {@inheritDoc}
     */
    public function base_url(): string
    {
        return $this->base_url;
    }
    /**
     * {@inheritDoc}
     *
     * @param string                          $method          GET or POST.
     * @param string                          $path            Path under the platform base URL.
     * @param array<string,mixed>|object|null $body            JSON body.
     * @param AiCredential|null               $credential      Bearer credential.
     * @param string|null                     $idempotency_key Idempotency key.
     * @param int                             $timeout         Seconds.
     */
    public function request(string $method, string $path, $body = null, ?AiCredential $credential = null, ?string $idempotency_key = null, int $timeout = 15): AiPlatformResponse
    {
        $response = \wp_remote_request($this->base_url . $path, self::request_args($method, $body, $credential, $idempotency_key, $timeout));
        if (\is_wp_error($response)) {
            $this->log('AI platform request failed', $method, $path, array('error_code' => $response->get_error_code()));
            return AiPlatformResponse::unreachable();
        }
        return $this->to_platform_response((int) \wp_remote_retrieve_response_code($response), (string) \wp_remote_retrieve_body($response), $method, $path);
    }
    /**
     * Arguments for wp_remote_request(). Redirects are not followed: the token must not leave the platform.
     *
     * @param string                          $method          HTTP method.
     * @param array<string,mixed>|object|null $body            JSON body.
     * @param AiCredential|null               $credential      Bearer credential.
     * @param string|null                     $idempotency_key Idempotency key.
     * @param int                             $timeout         Seconds.
     *
     * @return array<string,mixed>
     */
    private static function request_args(string $method, $body, ?AiCredential $credential, ?string $idempotency_key, int $timeout): array
    {
        $headers = array('Accept' => 'application/json', 'User-Agent' => 'AmeliaStay/' . (\defined('AMELIA_STAY_VERSION') ? (string) \constant('AMELIA_STAY_VERSION') : 'unknown'));
        $args = array('method' => strtoupper($method), 'timeout' => $timeout, 'redirection' => 0);
        if (null !== $body) {
            $headers['Content-Type'] = 'application/json';
            $args['body'] = (string) \wp_json_encode($body);
        }
        if (null !== $credential) {
            $headers['Authorization'] = 'Bearer ' . $credential->token();
        }
        if (null !== $idempotency_key) {
            $headers['Idempotency-Key'] = $idempotency_key;
        }
        $args['headers'] = $headers;
        return $args;
    }
    /**
     * Decode the platform's answer into its own error shape when it is not usable JSON.
     *
     * @param int    $status HTTP status.
     * @param string $raw    Raw body.
     * @param string $method HTTP method (for the log).
     * @param string $path   Path (for the log).
     */
    private function to_platform_response(int $status, string $raw, string $method, string $path): AiPlatformResponse
    {
        $decoded = self::to_array(json_decode($raw, \false));
        if (!\is_array($decoded)) {
            $this->log('AI platform returned a non-JSON response', $method, $path, array('status' => $status));
            return AiPlatformResponse::error($status, AiPlatformResponse::ERROR_UNREACHABLE, \__('The AI service returned an invalid response.', 'amelia-stay'));
        }
        // A malformed envelope (`"error": {}` stays an object, or a string) reads as no error given.
        $error = \is_array($decoded['error'] ?? null) ? $decoded['error'] : null;
        if ($status >= 500) {
            $this->log('AI platform returned an error', $method, $path, array('status' => $status, 'code' => $error['code'] ?? null, 'request_id' => $decoded['request_id'] ?? null));
        }
        if ($status >= 400 && null === $error) {
            return AiPlatformResponse::error($status, 'INTERNAL', \__('The AI service returned an error.', 'amelia-stay'));
        }
        return new AiPlatformResponse($status, $decoded);
    }
    /**
     * Log a warning without the query string, headers or bodies.
     *
     * @param string              $message Message.
     * @param string              $method  HTTP method.
     * @param string              $path    Path.
     * @param array<string,mixed> $context Extra context (status, code, request_id).
     */
    private function log(string $message, string $method, string $path, array $context): void
    {
        if (null === $this->logger) {
            return;
        }
        try {
            $this->logger->channel(self::LOG_CHANNEL)->warning($message, array_merge(array('method' => strtoupper($method), 'path' => (string) strtok($path, '?')), $context));
        } catch (Throwable $exception) {
            // Logging must never break the request.
            unset($exception);
        }
    }
    /**
     * Decoded JSON as arrays, except empty objects: those stay objects, so a body forwarded to the
     * browser keeps `{}` (an empty draft `status`) instead of turning into `[]`.
     *
     * @param mixed $value json_decode() result with objects.
     * @return mixed
     */
    private static function to_array($value)
    {
        if ($value instanceof \stdClass) {
            $fields = get_object_vars($value);
            return array() === $fields ? $value : array_map(array(self::class, 'to_array'), $fields);
        }
        return \is_array($value) ? array_map(array(self::class, 'to_array'), $value) : $value;
    }
}
