<?php

/**
 * Signed, short-lived booking edit preview tokens.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Rest;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Booking\DTO\BookingEditTarget;
/**
 * Binds a booking/property/version to hashes of the target and reviewed result.
 */
final class BookingEditToken
{
    private const LIFETIME = 300;
    /**
     * Issue a signed token without embedding target values.
     *
     * @param int               $booking_id          Booking identifier.
     * @param int               $property_id         Property identifier.
     * @param BookingEditTarget $target              Normalized target.
     * @param string            $booking_version     Booking version.
     * @param string            $preview_fingerprint Reviewed-result fingerprint.
     */
    public static function issue(int $booking_id, int $property_id, BookingEditTarget $target, string $booking_version, string $preview_fingerprint): string
    {
        $claims = array('booking_id' => $booking_id, 'property_id' => $property_id, 'target_hash' => self::target_hash($target), 'booking_version' => $booking_version, 'preview_fingerprint' => $preview_fingerprint, 'expires' => \time() + self::LIFETIME);
        $encoded = \bin2hex((string) \wp_json_encode($claims));
        return $encoded . '.' . \hash_hmac('sha256', $encoded, \wp_salt('nonce'));
    }
    /**
     * Verify and return commit comparison claims.
     *
     * @param string            $token       Signed token.
     * @param int               $booking_id  Booking identifier.
     * @param int               $property_id Property identifier.
     * @param BookingEditTarget $target      Normalized target.
     *
     * @return array{booking_version:string,preview_fingerprint:string}|null
     */
    public static function verify(string $token, int $booking_id, int $property_id, BookingEditTarget $target): ?array
    {
        $parts = \explode('.', $token, 2);
        if (!self::has_valid_signature($parts)) {
            return null;
        }
        $claims = self::decode_claims($parts[0]);
        if (null === $claims || !self::claims_match($claims, $booking_id, $property_id, $target)) {
            return null;
        }
        $version = $claims['booking_version'] ?? null;
        $fingerprint = $claims['preview_fingerprint'] ?? null;
        return \is_string($version) && '' !== $version && \is_string($fingerprint) && '' !== $fingerprint ? array('booking_version' => $version, 'preview_fingerprint' => $fingerprint) : null;
    }
    /**
     * Verify the token signature.
     *
     * @param array<int,string> $parts Token parts.
     */
    private static function has_valid_signature(array $parts): bool
    {
        return 2 === \count($parts) && \hash_equals(\hash_hmac('sha256', $parts[0], \wp_salt('nonce')), $parts[1]);
    }
    /**
     * Decode token claims.
     *
     * @param string $encoded Encoded claims.
     *
     * @return array<string,mixed>|null
     */
    private static function decode_claims(string $encoded): ?array
    {
        $raw = \hex2bin($encoded);
        $claims = \false !== $raw ? \json_decode($raw, \true) : null;
        return \is_array($claims) ? $claims : null;
    }
    /**
     * Verify scope, target, and expiry claims.
     *
     * @param array<string,mixed> $claims      Token claims.
     * @param int                 $booking_id  Booking identifier.
     * @param int                 $property_id Property identifier.
     * @param BookingEditTarget   $target      Normalized target.
     */
    private static function claims_match(array $claims, int $booking_id, int $property_id, BookingEditTarget $target): bool
    {
        return (int) ($claims['booking_id'] ?? 0) === $booking_id && (int) ($claims['property_id'] ?? 0) === $property_id && (string) ($claims['target_hash'] ?? '') === self::target_hash($target) && (int) ($claims['expires'] ?? 0) >= \time();
    }
    /**
     * Hash the stable normalized target, including but not exposing note values.
     *
     * @param BookingEditTarget $target Normalized target.
     */
    private static function target_hash(BookingEditTarget $target): string
    {
        return \hash('sha256', (string) \wp_json_encode($target->to_array()));
    }
}
