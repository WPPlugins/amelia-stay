<?php

/**
 * Client IP resolver for REST rate limiting.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\WP\Rest\Middleware;

defined( 'ABSPATH' ) || exit;

/**
 * Resolves real client IP with trusted proxy support.
 */
final class ClientIpResolver
{
    /**
     * @var array<string, mixed>|null
     * @readonly
     */
    private ?array $server_override = null;
    /**
     * Immediate peer addresses allowed to forward client-IP headers.
     *
     * @var string[]
     */
    private const TRUSTED_PROXIES = array('127.0.0.1', '::1');
    /**
     * Constructor.
     *
     * @param array<string, mixed>|null $server_override When non-null (e.g. in unit tests), use this instead of $_SERVER.
     */
    public function __construct(?array $server_override = null)
    {
        $this->server_override = $server_override;
    }
    /**
     * Resolve best-effort client IP.
     *
     * @return string
     */
    public function get_client_ip(): string
    {
        $server = $this->server_source();
        $remote_ip = self::extract_ip_from_server_value(isset($server['REMOTE_ADDR']) ? \sanitize_text_field(\wp_unslash((string) $server['REMOTE_ADDR'])) : '');
        if (null === $remote_ip) {
            return '0.0.0.0';
        }
        if (!\in_array($remote_ip, $this->get_trusted_proxies(), \true)) {
            return $remote_ip;
        }
        $headers = array('HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_X_REAL_IP');
        foreach ($headers as $header) {
            $forwarded_ip = self::extract_ip_from_server_value(isset($server[$header]) ? \sanitize_text_field(\wp_unslash((string) $server[$header])) : '');
            if (null !== $forwarded_ip) {
                return $forwarded_ip;
            }
        }
        return $remote_ip;
    }
    /**
     * Server superglobal or injected override for tests.
     *
     * @return array<string, mixed>
     */
    private function server_source(): array
    {
        return $this->server_override ?? $_SERVER;
    }
    /**
     * Return trusted proxy peers.
     *
     * @return string[]
     */
    public function get_trusted_proxies(): array
    {
        /**
         * Filter proxy peers trusted for forwarded-client-IP headers.
         *
         * @param string[] $trusted_proxies Trusted proxy IP addresses.
         */
        $trusted_proxies = \apply_filters('ameliastay_trusted_proxies', self::TRUSTED_PROXIES);
        if (!\is_array($trusted_proxies)) {
            return self::TRUSTED_PROXIES;
        }
        $trusted_proxies = array_values(array_filter($trusted_proxies, static function ($ip): bool {
            return \is_string($ip) && '' !== $ip;
        }));
        if (array() === $trusted_proxies) {
            return self::TRUSTED_PROXIES;
        }
        return $trusted_proxies;
    }
    /**
     * Parse and validate first IP from a server value.
     *
     * @param mixed $value Server value.
     *
     * @return string|null
     */
    private static function extract_ip_from_server_value($value): ?string
    {
        if (!\is_scalar($value)) {
            return null;
        }
        $ip = \strtok((string) $value, ',');
        if (\false === $ip) {
            return null;
        }
        $ip = \trim($ip);
        if ('' === $ip) {
            return null;
        }
        if (\false === \filter_var($ip, \FILTER_VALIDATE_IP)) {
            return null;
        }
        return $ip;
    }
}
