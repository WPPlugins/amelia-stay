<?php

/**
 * This site's identity at the Amelia middleware.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Payment\Connect;

defined( 'ABSPATH' ) || exit;

use AmeliaStayVendor\Psr\Log\LoggerInterface;
/**
 * Derives the site ID and secret the middleware knows this site by, and registers them.
 *
 * Both are derived from one install secret per site (per blog on multisite), so every
 * request computes the same pair and a concurrent first call cannot leave the site with
 * two identities. The middleware serves decrypt and revoke calls only to the site a
 * connected account was handed to.
 */
final class MiddlewareSite
{
    /**
     * @var string
     */
    private string $middleware_url;
    /**
     * @var LoggerInterface
     */
    private LoggerInterface $logger;
    /**
     * Option holding the install secret the credentials are derived from.
     */
    public const SECRET_OPTION = 'ameliastay_middleware_secret';
    /**
     * Transient caching a successful registration.
     */
    private const SITE_TRANSIENT = 'ameliastay_middleware_site_';
    /**
     * Transient that holds back a new registration after a failed one.
     */
    private const RETRY_TRANSIENT = 'ameliastay_middleware_site_retry_';
    /**
     * Seconds a registration is cached (a week).
     */
    private const SITE_TTL = 604800;
    /**
     * Seconds before asking a middleware without site registration again (an hour).
     */
    private const RETRY_MISSING_TTL = 3600;
    /**
     * Seconds before retrying after any other failure (a minute).
     */
    private const RETRY_TTL = 60;
    /**
     * Constructor.
     *
     * @param string          $middleware_url Middleware base URL, ending with a slash.
     * @param LoggerInterface $logger         Logger; never receives the site secret.
     */
    public function __construct(string $middleware_url, LoggerInterface $logger)
    {
        $this->middleware_url = $middleware_url;
        $this->logger = $logger;
    }
    /**
     * Middleware base URL, ending with a slash.
     */
    public function url(): string
    {
        return \trailingslashit($this->middleware_url);
    }
    /**
     * Credentials of this site, registered with the middleware.
     *
     * @param bool $register Register even when a registration is cached or a retry is pending.
     * @return array{id: string, secret: string}|null Null when the middleware did not accept them.
     */
    public function credentials(bool $register = \false): ?array
    {
        $secret = $this->install_secret();
        // An empty key would give every site in this state the same identity.
        if (null === $secret) {
            return null;
        }
        $site = array('id' => \substr(\hash_hmac('sha256', 'site-id:' . $this->url(), $secret), 0, 32), 'secret' => \hash_hmac('sha256', 'site-secret:' . $this->url(), $secret));
        $key = \md5($this->url());
        if (!$register && \get_transient(self::SITE_TRANSIENT . $key) === $site['id']) {
            return $site;
        }
        if (!$register && \get_transient(self::RETRY_TRANSIENT . $key)) {
            return null;
        }
        return $this->register($site, $key) ? $site : null;
    }
    /**
     * Header value that identifies this site on decrypt and revoke calls.
     *
     * @param array{id: string, secret: string} $site Site credentials.
     */
    public static function header(array $site): string
    {
        return $site['id'] . '.' . $site['secret'];
    }
    /**
     * Drop the cached registration after the middleware answered 401, so the next call registers again.
     */
    public function forget(): void
    {
        $key = \md5($this->url());
        \delete_transient(self::SITE_TRANSIENT . $key);
        \delete_transient(self::RETRY_TRANSIENT . $key);
    }
    /**
     * Register the credentials; the middleware accepts the same pair again.
     *
     * @param array{id: string, secret: string} $site Site credentials.
     * @param string                            $key  Cache key of this middleware.
     */
    private function register(array $site, string $key): bool
    {
        $response = \wp_remote_post($this->url() . 'sites', array('timeout' => 10, 'redirection' => 0, 'body' => array('site_id' => $site['id'], 'site_secret' => $site['secret'])));
        $status = (int) \wp_remote_retrieve_response_code($response);
        if (200 === $status) {
            \set_transient(self::SITE_TRANSIENT . $key, $site['id'], self::SITE_TTL);
            return \true;
        }
        $this->logger->warning('MiddlewareSite: site registration failed.', array('middleware_url' => $this->url(), 'http_code' => $status, 'error' => \is_wp_error($response) ? $response->get_error_message() : null));
        // A middleware without site registration (404) is asked again in an hour, anything else soon.
        \set_transient(self::RETRY_TRANSIENT . $key, 1, 404 === $status ? self::RETRY_MISSING_TTL : self::RETRY_TTL);
        return \false;
    }
    /**
     * Install secret of this site, created on first use.
     *
     * WordPress's add_option() upserts, so two first requests could each write their own secret and leave
     * a connection bound to an identity the site no longer sends. INSERT IGNORE keeps the first
     * row; every request then reads that winner past its own option cache.
     *
     * @return string|null Null when no secret could be stored.
     */
    private function install_secret(): ?string
    {
        $secret = \get_option(self::SECRET_OPTION);
        if (self::is_secret($secret)) {
            return $secret;
        }
        global $wpdb;
        $wpdb->query($wpdb->prepare('INSERT IGNORE INTO %i (option_name, option_value, autoload) VALUES (%s, %s, %s)', $wpdb->options, self::SECRET_OPTION, \bin2hex(\random_bytes(32)), 'no'));
        \wp_cache_delete(self::SECRET_OPTION, 'options');
        \wp_cache_delete('notoptions', 'options');
        $secret = \get_option(self::SECRET_OPTION);
        if (!self::is_secret($secret)) {
            // The insert did not take; fall back to the regular API.
            \add_option(self::SECRET_OPTION, \bin2hex(\random_bytes(32)), '', \false);
            $secret = \get_option(self::SECRET_OPTION);
        }
        if (!self::is_secret($secret)) {
            $this->logger->error('MiddlewareSite: the install secret could not be stored.');
            return null;
        }
        return $secret;
    }
    /**
     * Whether a stored value is an install secret.
     *
     * @param mixed $value Stored option value.
     * @phpstan-assert-if-true string $value
     */
    private static function is_secret($value): bool
    {
        return \is_string($value) && 64 === \strlen($value);
    }
}
