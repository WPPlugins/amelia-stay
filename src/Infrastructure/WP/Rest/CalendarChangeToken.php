<?php

/**
 * Signed, short-lived calendar change preview tokens.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Rest;

defined( 'ABSPATH' ) || exit;

/**
 * Issues and verifies resource-, version-, and target-bound tokens.
 */
final class CalendarChangeToken
{
    /** Token lifetime in seconds. */
    private const LIFETIME = 300;
    /**
     * Issue a signed preview token.
     *
     * @param string              $resource_type Resource family.
     * @param int                 $id Resource identifier.
     * @param array<string,mixed> $target Complete requested target.
     * @param string              $version Persisted entity version.
     */
    public static function issue(string $resource_type, int $id, array $target, string $version): string
    {
        $encoded = bin2hex((string) \wp_json_encode(array('resource' => $resource_type, 'id' => $id, 'target' => $target, 'version' => $version, 'expires' => time() + self::LIFETIME)));
        return $encoded . '.' . hash_hmac('sha256', $encoded, \wp_salt('nonce'));
    }
    /**
     * Verify a token and return its persisted entity version.
     *
     * @param string              $token Signed token.
     * @param string              $resource_type Expected resource family.
     * @param int                 $id Expected resource identifier.
     * @param array<string,mixed> $target Expected complete target.
     */
    public static function verify(string $token, string $resource_type, int $id, array $target): ?string
    {
        $parts = explode('.', $token, 2);
        if (2 !== count($parts)) {
            return null;
        }
        $expected_signature = hash_hmac('sha256', $parts[0], \wp_salt('nonce'));
        if (!hash_equals($expected_signature, $parts[1])) {
            return null;
        }
        $decoded = json_decode((string) hex2bin($parts[0]), \true);
        if (!is_array($decoded) || !self::matches_request($decoded, $resource_type, $id, $target)) {
            return null;
        }
        $version = $decoded['version'] ?? null;
        return is_string($version) && '' !== $version ? $version : null;
    }
    /**
     * Match decoded claims to the requested change.
     *
     * @param array<string,mixed> $claims Decoded token claims.
     * @param string              $resource_type Expected resource family.
     * @param int                 $id Expected resource identifier.
     * @param array<string,mixed> $target Expected complete target.
     */
    private static function matches_request(array $claims, string $resource_type, int $id, array $target): bool
    {
        return (string) ($claims['resource'] ?? '') === $resource_type && (int) ($claims['id'] ?? 0) === $id && (int) ($claims['expires'] ?? 0) >= time() && ($claims['target'] ?? null) === $target;
    }
}
