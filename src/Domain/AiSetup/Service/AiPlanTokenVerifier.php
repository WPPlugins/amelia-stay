<?php

/**
 * Apply plan token verifier.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\AiSetup\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\AiSetup\Exception\InvalidAiPlanTokenException;
/**
 * Verifies an apply plan token issued by the Melograno AI Platform on confirm:
 * `v1.<base64url(plan JSON)>.<base64url(HMAC-SHA256)>`, the MAC over the ASCII string
 * `v1.<payload>` keyed with the installation's plan signing secret.
 *
 * The MAC covers the token bytes as received, so nothing is re-serialised: verify first, then
 * decode, and only the decoded plan may be executed. Mirrors `apps/api/src/auth/plan-token.ts`.
 */
final class AiPlanTokenVerifier
{
    /** Fields of a plan this site uses. */
    private const PLAN_FIELDS = array('plan_id', 'session_id', 'plan', 'snapshot_hash', 'expires_at', 'operations');
    /**
     * Verify and decode a plan token.
     *
     * @param string $token      Plan token as received from the platform.
     * @param string $secret     The installation's plan signing secret.
     * @param string $session_id The session the plan must belong to.
     * @param int    $now        Unix time, for the expiry check.
     *
     * @return array<string,mixed> The decoded apply plan.
     *
     * @throws InvalidAiPlanTokenException When the token does not verify or does not fit.
     */
    public static function verify(string $token, string $secret, string $session_id, int $now): array
    {
        $plan = self::decode(self::signed_payload($token, $secret));
        self::assert_fits($plan, $session_id, $now);
        return $plan;
    }
    /**
     * Verify and decode a plan token for display only: the signature and the session are checked,
     * the expiry is not, so a confirmed setup can still be shown (and confirmed again) after its
     * plan expired. Never use the result to apply: apply decodes with {@see self::verify()}.
     *
     * @param string $token      Plan token as received from the platform.
     * @param string $secret     The installation's plan signing secret.
     * @param string $session_id The session the plan must belong to.
     *
     * @return array<string,mixed> The decoded apply plan.
     *
     * @throws InvalidAiPlanTokenException When the token does not verify or belongs to another session.
     */
    public static function preview(string $token, string $secret, string $session_id): array
    {
        $plan = self::decode(self::signed_payload($token, $secret));
        self::assert_session($plan, $session_id);
        return $plan;
    }
    /**
     * The payload part of a well-formed token whose MAC verifies with `$secret`.
     *
     * @param string $token  Plan token.
     * @param string $secret Plan signing secret.
     *
     * @throws InvalidAiPlanTokenException When there is no secret, the token is malformed or the MAC does not verify.
     */
    private static function signed_payload(string $token, string $secret): string
    {
        if ('' === $secret) {
            throw new InvalidAiPlanTokenException('No plan signing secret');
        }
        $parts = explode('.', $token);
        if (3 !== count($parts) || 'v1' !== $parts[0] || '' === $parts[1] || '' === $parts[2]) {
            throw new InvalidAiPlanTokenException('Malformed plan token');
        }
        $expected = self::base64url_encode(hash_hmac('sha256', 'v1.' . $parts[1], $secret, \true));
        if (!hash_equals($expected, $parts[2])) {
            throw new InvalidAiPlanTokenException('Plan signature does not verify');
        }
        return $parts[1];
    }
    /**
     * The decoded plan must belong to this session and must not have expired.
     *
     * @param array<string,mixed> $plan       Decoded plan.
     * @param string              $session_id The session the plan must belong to.
     * @param int                 $now        Unix time.
     *
     * @throws InvalidAiPlanTokenException When the plan does not fit.
     */
    private static function assert_fits(array $plan, string $session_id, int $now): void
    {
        self::assert_session($plan, $session_id);
        $expires_at = isset($plan['expires_at']) ? strtotime((string) $plan['expires_at']) : \false;
        if (\false === $expires_at || $expires_at <= $now) {
            throw new InvalidAiPlanTokenException('Plan expired; confirm again');
        }
    }
    /**
     * The decoded plan must belong to this session.
     *
     * @param array<string,mixed> $plan       Decoded plan.
     * @param string              $session_id The session the plan must belong to.
     *
     * @throws InvalidAiPlanTokenException When it belongs to another one.
     */
    private static function assert_session(array $plan, string $session_id): void
    {
        if (($plan['session_id'] ?? null) !== $session_id) {
            throw new InvalidAiPlanTokenException('Plan belongs to another session');
        }
    }
    /**
     * Decode the payload part, with the fields this site uses.
     *
     * @param string $payload base64url JSON.
     *
     * @return array<string,mixed>
     *
     * @throws InvalidAiPlanTokenException When the payload is not a plan.
     */
    private static function decode(string $payload): array
    {
        try {
            $json = sodium_base642bin($payload, \SODIUM_BASE64_VARIANT_URLSAFE_NO_PADDING);
        } catch (\SodiumException $exception) {
            $invalid = new InvalidAiPlanTokenException('Plan payload is not base64url', 0, $exception);
            throw $invalid;
        }
        $plan = json_decode($json, \true);
        if (!is_array($plan) || empty($plan['plan_id']) || !isset($plan['operations']) || !is_array($plan['operations'])) {
            throw new InvalidAiPlanTokenException('Plan payload is not a plan');
        }
        return array_intersect_key($plan, array_flip(self::PLAN_FIELDS));
    }
    /**
     * Base64url without padding.
     *
     * @param string $bytes Raw bytes.
     */
    private static function base64url_encode(string $bytes): string
    {
        return sodium_bin2base64($bytes, \SODIUM_BASE64_VARIANT_URLSAFE_NO_PADDING);
    }
}
