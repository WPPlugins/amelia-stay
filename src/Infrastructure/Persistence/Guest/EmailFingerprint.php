<?php

/**
 * Deterministic email fingerprint for deduplication when PII is encrypted.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\Persistence\Guest;

defined( 'ABSPATH' ) || exit;

/**
 * HMAC-SHA256 hex, 64 chars.
 */
final class EmailFingerprint
{
    /**
     * Fingerprint for normalized email.
     *
     * @param string $email       Normalized lowercase email.
     * @param string $secret      Binary or string secret (32+ bytes recommended).
     */
    public static function compute(string $email, string $secret): string
    {
        $email = \trim(\strtolower($email));
        return \hash_hmac('sha256', $email, $secret);
    }
}
