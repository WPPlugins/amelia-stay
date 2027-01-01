<?php

/**
 * WordPress site environment facts for the AI setup.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\AiSetup;

defined( 'ABSPATH' ) || exit;

/**
 * Where and how this WordPress site runs: origin, REST root, environment, locale, timezone, title.
 * The product facts live in {@see WpAiSiteInfo}.
 *
 * Filters: `ameliastay_ai_site_origin` (e.g. a tunnel origin while testing) and
 * `ameliastay_ai_installation_environment` (production, staging or local).
 */
abstract class WpAiSiteEnvironment
{
    private const ENVIRONMENTS = array('production' => 'production', 'staging' => 'staging', 'development' => 'local', 'local' => 'local');
    /**
     * Public origin (scheme://host[:port], lower case) the platform uses to reach this site.
     */
    public function site_origin(): string
    {
        $origin = self::origin_of(\rest_url());
        if ('' === $origin) {
            $origin = self::origin_of(\home_url('/'));
        }
        /**
         * Filter the origin the AI platform uses to reach this site (e.g. a tunnel while testing).
         *
         * @param string $origin scheme://host[:port].
         */
        return rtrim((string) \apply_filters('ameliastay_ai_site_origin', $origin), '/');
    }
    /**
     * Front page URL.
     */
    public function home_url(): string
    {
        return \home_url('/');
    }
    /**
     * Installation environment for the platform: production, staging or local.
     */
    public function environment(): string
    {
        $environment = self::ENVIRONMENTS[\wp_get_environment_type()] ?? 'production';
        /**
         * Filter the installation environment reported to the AI platform.
         *
         * @param string $environment production, staging or local.
         */
        return (string) \apply_filters('ameliastay_ai_installation_environment', $environment);
    }
    /**
     * Admin locale as WordPress reports it.
     */
    public function locale(): string
    {
        return (string) \get_user_locale();
    }
    /**
     * Site timezone name or offset.
     */
    public function timezone(): string
    {
        $timezone = \wp_timezone_string();
        // A zero offset is UTC; any other manual offset has no IANA zone and is left for the user.
        return in_array($timezone, array('+00:00', '-00:00'), \true) ? 'UTC' : $timezone;
    }
    /**
     * Site title.
     */
    public function site_name(): string
    {
        return \wp_specialchars_decode((string) \get_bloginfo('name'), \ENT_QUOTES);
    }
    /**
     * Scheme, host and port of a URL, lower case; empty when the URL has no scheme or host.
     *
     * @param string $url URL.
     */
    private static function origin_of(string $url): string
    {
        $parts = \wp_parse_url($url);
        if (!\is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) {
            return '';
        }
        $port = empty($parts['port']) ? '' : ':' . (int) $parts['port'];
        return strtolower($parts['scheme']) . '://' . strtolower($parts['host']) . $port;
    }
}
