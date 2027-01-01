<?php

/**
 * Square's Apple Pay domain association file.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Payment\Square\ApplePay;

defined( 'ABSPATH' ) || exit;

/**
 * The file Apple reads at `/.well-known/apple-developer-merchantid-domain-association`
 * before it lets a domain take Apple Pay through Square.
 *
 * It names Square as the payment processor and is the same for every domain, seller and
 * environment. Square publishes the current version and says it can change, so it is
 * fetched from Square, cached for a day, and the last good copy is kept for when Square
 * cannot be reached.
 */
class DomainAssociationFile
{
    /**
     * Where Square publishes the current file.
     */
    public const SOURCE_URL = 'https://app.squareup.com/digital-wallets/apple-pay/apple-developer-merchantid-domain-association';
    /**
     * Path the file is served at, relative to the site root.
     */
    public const PATH = '.well-known/apple-developer-merchantid-domain-association';
    /**
     * Transient holding the fetched file.
     */
    private const CACHE = 'ameliastay_square_apple_pay_file';
    /**
     * Option holding the last good copy.
     */
    private const BACKUP = 'ameliastay_square_apple_pay_file_backup';
    /**
     * Seconds the fetched file is cached (a day).
     */
    private const CACHE_TTL = 86400;
    /**
     * Current file contents.
     *
     * @return string|null Null when Square cannot be reached and no copy was kept.
     */
    public function contents(): ?string
    {
        $cached = \get_transient(self::CACHE);
        if (\is_string($cached) && self::valid($cached)) {
            return $cached;
        }
        $response = \wp_remote_get(self::SOURCE_URL, array('timeout' => 10, 'redirection' => 2));
        $body = \trim((string) \wp_remote_retrieve_body($response));
        if (200 === (int) \wp_remote_retrieve_response_code($response) && self::valid($body)) {
            \set_transient(self::CACHE, $body, self::CACHE_TTL);
            \update_option(self::BACKUP, $body, \false);
            return $body;
        }
        $backup = \get_option(self::BACKUP);
        return \is_string($backup) && self::valid($backup) ? $backup : null;
    }
    /**
     * Whether the contents look like the file: hex-encoded JSON, nothing else.
     *
     * @param string $contents Contents.
     */
    public static function valid(string $contents): bool
    {
        return \strlen($contents) >= 64 && 1 === \preg_match('/^[0-9A-Fa-f]+$/', $contents);
    }
}
