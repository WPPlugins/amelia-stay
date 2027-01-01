<?php

/**
 * Serves Square's Apple Pay domain association file.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Bootstrap;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\Container\ContainerFactory;
use AmeliaStay\Infrastructure\Payment\Settings\GatewaySettingsRepository;
use AmeliaStay\Infrastructure\Payment\Square\ApplePay\ApplePayDomains;
use AmeliaStay\Infrastructure\Payment\Square\ApplePay\DomainAssociationFile;
use WP;
/**
 * Answers `/.well-known/apple-developer-merchantid-domain-association` with Square's file,
 * so the owner never uploads it.
 *
 * Only when WordPress handles that path: a real file on disk, or web-server rules for
 * `/.well-known/`, win before WordPress runs. Only on sites that can take Apple Pay
 * (HTTPS, WordPress at the root of the domain) and have a Square seller connected, so
 * another payment plugin's file is not answered for nothing.
 */
final class ApplePayDomainBootstrap
{
    /**
     * Register the request hook.
     */
    public static function register_hooks(): void
    {
        \add_action('parse_request', array(self::class, 'handle'), 0);
    }
    /**
     * Send the file when the request is for it.
     *
     * @param WP $wp Current request.
     */
    public static function handle(WP $wp): void
    {
        $contents = self::contents_for((string) $wp->request);
        if (null === $contents) {
            return;
        }
        \status_header(200);
        \header('Content-Type: text/plain; charset=utf-8');
        \header('Cache-Control: public, max-age=3600');
        // Validated as hex only (DomainAssociationFile::valid), so escaping leaves it unchanged.
        echo \esc_html($contents);
        exit;
    }
    /**
     * File contents for a request path, or null when this request is not for it.
     *
     * @param string $path Request path relative to the site root.
     */
    public static function contents_for(string $path): ?string
    {
        if (DomainAssociationFile::PATH !== \trim($path, '/') || null === ApplePayDomains::domain()) {
            return null;
        }
        $container = ContainerFactory::get_container();
        if (!$container->get(GatewaySettingsRepository::class)->any_square_seller()) {
            return null;
        }
        return $container->get(DomainAssociationFile::class)->contents();
    }
}
