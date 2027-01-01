<?php

/**
 * Signed, short-lived auto-assignment preview tokens.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Rest;

defined( 'ABSPATH' ) || exit;

/**
 * Binds a property, ranking strategy, and exact ordered proposal list.
 */
final class AutoAssignmentPreviewToken
{
    /** Token lifetime in seconds. */
    private const LIFETIME = 300;
    /**
     * Issue a signed preview token.
     *
     * @param int                            $property_id Property scope.
     * @param string                         $strategy    Ranking strategy identifier.
     * @param array<int,array<string,mixed>> $proposals  Ordered preview proposals.
     */
    public static function issue(int $property_id, string $strategy, array $proposals): string
    {
        $claims = array('property_id' => $property_id, 'strategy' => $strategy, 'proposal_hash' => self::proposal_hash($proposals), 'expires' => \time() + self::LIFETIME);
        $encoded = \bin2hex((string) \wp_json_encode($claims));
        return $encoded . '.' . \hash_hmac('sha256', $encoded, \wp_salt('nonce'));
    }
    /**
     * Verify scope, strategy, proposal identity, signature, and expiry.
     *
     * @param string                         $token       Signed token.
     * @param int                            $property_id Property scope.
     * @param string                         $strategy    Ranking strategy identifier.
     * @param array<int,array<string,mixed>> $proposals  Ordered commit proposals.
     */
    public static function verify(string $token, int $property_id, string $strategy, array $proposals): bool
    {
        $parts = \explode('.', $token, 2);
        if (2 !== \count($parts)) {
            return \false;
        }
        $signature = \hash_hmac('sha256', $parts[0], \wp_salt('nonce'));
        if (!\hash_equals($signature, $parts[1])) {
            return \false;
        }
        $raw = \hex2bin($parts[0]);
        $claims = \false !== $raw ? \json_decode($raw, \true) : null;
        return \is_array($claims) && (int) ($claims['property_id'] ?? 0) === $property_id && (string) ($claims['strategy'] ?? '') === $strategy && (string) ($claims['proposal_hash'] ?? '') === self::proposal_hash($proposals) && (int) ($claims['expires'] ?? 0) >= \time();
    }
    /**
     * Hash only fields accepted by commit, preserving proposal order.
     *
     * @param array<int,array<string,mixed>> $proposals Preview or commit proposals.
     */
    private static function proposal_hash(array $proposals): string
    {
        $canonical = \array_map(static fn(array $proposal): array => array('booking_id' => (int) ($proposal['booking_id'] ?? 0), 'accommodation_id' => (int) ($proposal['accommodation_id'] ?? 0), 'expected_version' => (string) ($proposal['expected_version'] ?? '')), $proposals);
        return \hash('sha256', (string) \wp_json_encode($canonical));
    }
}
